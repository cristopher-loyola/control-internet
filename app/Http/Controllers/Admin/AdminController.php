<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Cobrador;
use App\Models\Factura;
use App\Models\HistorialUsuario;
use App\Models\Instalacion;
use App\Models\NumeroApartado;
use App\Models\Usuario;
use App\Services\MegasAssigner;
use App\Services\FacturaService;
use App\Services\MorosidadService;
use App\Services\PrepayDashboardService;
use App\Services\WhatsAppNotifierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    private const USER_ROLES = [
        'admin',
        'tecnico',
        'pagos',
        'contrataciones',
        'rosalito',
        'pozo_hondo',
        'mesas',
        'matancillas',
        'chivato',
    ];

    public function index()
    {
        return view('admin.index');
    }

    public function pagosPagoAnterior(Request $request)
    {
        $numero = (string) $request->query('numero');
        $excludeId = $request->query('exclude_id');

        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }

        $f = \App\Models\Factura::where('numero_servicio', $numero)
            ->when($excludeId, function ($q) use ($excludeId) {
                $q->where('id', '!=', $excludeId);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if (! $f) {
            return response()->json(['ok' => false, 'message' => 'Sin pagos anteriores'], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'monto' => (float) $f->total,
                'fecha' => $f->created_at->toIso8601String(),
                'created_at' => $f->created_at->toIso8601String(),
                'reference_number' => $f->reference_number,
                'periodo' => $f->periodo,
            ],
        ]);
    }

    public function pagosDeuda(Request $request, MorosidadService $service)
    {
        $numero = (string) $request->query('numero');
        $month = $request->query('month');
        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }
        if ($month !== null && ! preg_match('/^\d{4}\-\d{2}$/', (string) $month)) {
            $month = null;
        }
        $res = array_merge($service->calcularAdeudoUsuario($numero, $month), app(\App\Services\BajaTemporalService::class)->informacionReanudacion($numero));
        if (! ($res['ok'] ?? false)) {
            return response()->json($res, 404);
        }

        return response()->json($res);
    }

    public function pagos()
    {
        return view('admin.pagos', [
            'cobradores' => Cobrador::where('activo', true)->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function pagosLayoutStore(Request $request)
    {
        $layout = $request->input('layout');
        if (! is_array($layout)) {
            return response()->json(['ok' => false, 'message' => 'Layout inválido'], 422);
        }

        AppSetting::updateOrCreate(
            ['key' => 'receipt_layout'],
            ['value' => $layout]
        );

        return response()->json(['ok' => true]);
    }

    public function whatsappIndex(WhatsAppNotifierService $whatsapp)
    {
        return view('admin.whatsapp', [
            'estado' => $whatsapp->estado(),
            'destinatario' => $whatsapp->destinatario(),
        ]);
    }

    public function whatsappStatus(WhatsAppNotifierService $whatsapp)
    {
        return response()->json($whatsapp->estado());
    }

    public function whatsappQr(WhatsAppNotifierService $whatsapp)
    {
        $png = $whatsapp->qrImage();
        if (! $png) {
            return response()->json(['ok' => false, 'message' => 'QR no disponible'], 404);
        }

        return response($png, 200)->header('Content-Type', 'image/png');
    }

    public function whatsappRelink(WhatsAppNotifierService $whatsapp)
    {
        return response()->json($whatsapp->relink());
    }

    public function whatsappDestinatarioStore(Request $request, WhatsAppNotifierService $whatsapp)
    {
        $validated = $request->validate([
            'numero' => ['required', 'string', 'regex:/^\d{10,15}$/'],
        ]);

        $whatsapp->guardarDestinatario($validated['numero']);

        return response()->json(['ok' => true]);
    }

    public function pagosLayoutGet()
    {
        $setting = AppSetting::find('receipt_layout');

        return response()->json([
            'ok' => true,
            'layout' => $setting ? $setting->value : null,
        ]);
    }

    public function pagosPrepayStatus(\Illuminate\Http\Request $request)
    {
        $numero = (string) $request->query('numero');
        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }
        $row = \App\Models\Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numero)
            ->where(function ($q) {
                $q->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            })
            ->orderByDesc('id')
            ->first(['id', 'numero_servicio', 'total', 'payload', 'created_at']);
        if (! $row) {
            return response()->json(['ok' => true, 'data' => ['activo' => false]]);
        }
        $p = is_array($row->payload) ? $row->payload : (is_string($row->payload) ? @json_decode($row->payload, true) : []);
        $months = (int) (($p['prepay_months'] ?? 0) ?: 0);
        $from = $row->created_at ? \Illuminate\Support\Carbon::parse($row->created_at) : null;
        $venceAt = PrepayDashboardService::venceAt($from, $months, ($p['prepay_next_month'] ?? false) === true);
        $estado = PrepayDashboardService::estadoPorVencimiento($venceAt, now());
        $label = $venceAt ? $venceAt->locale('es')->translatedFormat('F Y') : null;

        return response()->json([
            'ok' => true,
            'data' => [
                'activo' => ! $estado['vencido'] && $venceAt !== null,
                'hasta_label' => $label,
                'hasta_periodo' => $venceAt ? $venceAt->format('Y-m') : null,
                'meses' => $months,
            ],
        ]);
    }

    public function pagosFacturaStore(\Illuminate\Http\Request $request, FacturaService $facturaService)
    {
        $request->validate([
            'numero_servicio' => ['required', 'string', 'exists:usuarios,numero_servicio'],
            'usuario_id' => ['nullable', 'integer'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'payload' => ['nullable', 'array'],
        ], [
            'numero_servicio.required' => 'Ingresa un número de servicio registrado para imprimir.',
            'numero_servicio.exists' => 'El número de servicio no existe. No se puede imprimir el recibo.',
        ]);

        $resultado = $facturaService->crearFactura($request);

        // Si el resultado tiene código de error, convertir a response
        if (isset($resultado['code'])) {
            return response()->json($resultado, $resultado['code']);
        }

        return response()->json($resultado);
    }

    public function pagosFacturasIndex(\Illuminate\Http\Request $request)
    {
        $limit = (int) $request->query('limit', 50);
        $rows = \App\Models\Factura::orderByDesc('id')->limit($limit)->get([
            'id', 'reference_number', 'numero_servicio', 'total', 'created_at',
        ]);

        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function pagosFacturaShow(int $id)
    {
        $f = \App\Models\Factura::findOrFail($id);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $f->id,
                'reference_number' => $f->reference_number,
                'numero_servicio' => $f->numero_servicio,
                'total' => $f->total,
                'payload' => $f->payload,
                'created_at' => $f->created_at,
            ],
        ]);
    }

    public function pagosFacturaByFolio(int $ref)
    {
        $f = \App\Models\Factura::where('reference_number', $ref)->first();
        if (! $f) {
            return response()->json(['ok' => false, 'message' => 'Folio no encontrado'], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $f->id,
                'reference_number' => $f->reference_number,
                'numero_servicio' => $f->numero_servicio,
                'total' => $f->total,
                'payload' => $f->payload,
                'created_at' => $f->created_at,
            ],
        ]);
    }

    public function pagosHistorial(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $cliente = trim((string) $request->query('cliente', ''));
        $perPage = 50;
        $query = \App\Models\Factura::withTrashed()
            ->orderByDesc('id');
        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($cliente !== '') {
            $query->where(function ($q) use ($cliente) {
                if (ctype_digit($cliente)) {
                    $q->where('numero_servicio', $cliente);
                } else {
                    $q->orWhereRaw("JSON_EXTRACT(payload, '$.nombre') LIKE ?", ['%'.$cliente.'%']);
                }
            });
        }
        $paginator = $query->paginate($perPage)->appends($request->query());
        $ids = $paginator->getCollection()->pluck('created_by')->filter()->unique()->all();
        $users = \App\Models\User::whereIn('id', $ids)->get(['id', 'name'])->keyBy('id');

        // Obtener los motivos de cancelación
        $reasonsRaw = \Illuminate\Support\Facades\DB::table('payment_attempts')
            ->select('numero_servicio', 'periodo', 'reason')
            ->where('status', 'canceled')
            ->whereIn('numero_servicio', $paginator->getCollection()->pluck('numero_servicio')->filter()->unique()->all())
            ->get();
        $reasons = [];
        foreach ($reasonsRaw as $r) {
            $reasons[$r->numero_servicio.'|'.$r->periodo] = $r->reason;
        }

        $rows = $paginator->getCollection()->map(function ($f) use ($users, $reasons) {
            $nombre = null;
            $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            if (is_array($payload) && array_key_exists('nombre', $payload)) {
                $nombre = $payload['nombre'];
            }

            $totalModificado = !empty($payload['manual_total_enabled']);

            return (object) [
                'id' => $f->id,
                'reference_number' => $f->reference_number,
                'numero_servicio' => $f->numero_servicio,
                'total' => $f->total,
                'cliente' => $nombre,
                'created_at' => $f->created_at,
                'deleted_at' => $f->deleted_at,
                'status' => $f->deleted_at ? 'Cancelado' : 'Vigente',
                'user_name' => optional($users->get($f->created_by))->name,
                'motivo_cancelacion' => $reasons[($f->numero_servicio ?? '').'|'.($f->periodo ?? '')] ?? null,
                'descuento' => $payload['descuento'] ?? 0,
                'cobro' => $payload['cobro'] ?? null,
                'metodo' => $payload['metodo'] ?? 'Efectivo',
                'adeudo_modificado' => $totalModificado,
                'motivo_modificacion' => $totalModificado ? ($payload['manual_total_reason'] ?? null) : null,
            ];
        });

        return view('admin.pagos_historial', [
            'rows' => $rows,
            'paginator' => $paginator,
            'from' => $from,
            'to' => $to,
            'cliente' => $cliente,
        ]);
    }

    public function pagosHistorialExport(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        $from = $request->query('from');
        $to = $request->query('to');
        $cliente = trim((string) $request->query('cliente', ''));
        $query = \App\Models\Factura::withTrashed()->orderByDesc('id');
        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }
        if ($cliente !== '') {
            $query->where(function ($q) use ($cliente) {
                if (ctype_digit($cliente)) {
                    $q->where('numero_servicio', $cliente);
                } else {
                    $q->orWhereRaw("JSON_EXTRACT(payload, '$.nombre') LIKE ?", ['%'.$cliente.'%']);
                }
            });
        }
        $items = $query->get();
        $totalRecaudado = $items->filter(fn ($f) => $f->deleted_at === null)->sum('total');
        // Prefetch motivos de cancelación por (numero_servicio|periodo)
        $reasonsRaw = \Illuminate\Support\Facades\DB::table('payment_attempts')
            ->select('numero_servicio', 'periodo', 'reason', 'status')
            ->where('status', 'canceled')
            ->whereIn('numero_servicio', $items->pluck('numero_servicio')->filter()->unique()->all())
            ->get();
        $reasons = [];
        foreach ($reasonsRaw as $r) {
            $reasons[$r->numero_servicio.'|'.$r->periodo] = (string) $r->reason;
        }
        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="historial_recibos.csv"',
            ];
            $callback = function () use ($items, $reasons, $totalRecaudado) {
                echo "\xEF\xBB\xBF"; // BOM UTF-8
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Folio', 'Fecha', 'Monto', 'Cliente', 'Número', 'Estado', 'Motivo', 'Usuario']);
                $userNames = \App\Models\User::whereIn('id', $items->pluck('created_by')->filter()->unique())->pluck('name', 'id');
                foreach ($items as $f) {
                    $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                    $cliente = is_array($payload) ? ($payload['nombre'] ?? '') : '';
                    $motivo = $reasons[($f->numero_servicio ?? '').'|'.($f->periodo ?? '')] ?? '';
                    fputcsv($out, [
                        str_pad((string) $f->reference_number, 8, '0', STR_PAD_LEFT),
                        optional($f->created_at)->format('d/m/Y H:i'),
                        number_format((float) $f->total, 2, '.', ''),
                        $cliente,
                        $f->numero_servicio,
                        $f->deleted_at ? 'Cancelado' : 'Vigente',
                        $motivo,
                        $userNames[$f->created_by] ?? '',
                    ]);
                }
                // Fila de total (solo recaudado)
                fputcsv($out, ['', '', number_format((float) $totalRecaudado, 2, '.', ''), 'TOTAL', '', '', '', '']);
                fclose($out);
            };

            return response()->stream($callback, 200, $headers);
        } elseif (in_array($format, ['excel', 'xls', 'xlsx'], true)) {
            $headers = [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="historial_recibos.xls"',
                'Cache-Control' => 'max-age=0',
            ];
            $callback = function () use ($items, $reasons, $totalRecaudado) {
                $userNames = \App\Models\User::whereIn('id', $items->pluck('created_by')->filter()->unique())->pluck('name', 'id');
                echo "\xEF\xBB\xBF";
                echo '<html><head><meta charset="utf-8">';
                echo '<style>
                table{ border-collapse:collapse; }
                th,td{ border:1px solid #888; padding:6px 8px; font-family:Arial, Helvetica, sans-serif; font-size:11pt; }
                thead th{ background:#2e7d32; color:#fff; }
                .text{ mso-number-format:"\@"; }
                .date{ mso-number-format:"dd/mm/yyyy\\ hh:mm"; }
                .money{ mso-number-format:"\\$#,##0.00"; text-align:right; }
                .total-row td{ background:#1e3a8a; color:#fff; font-weight:700; }
                                </style></head><body>';
                echo '<table>';
                echo '<colgroup>
                <col style="width:90px"><col style="width:160px"><col style="width:110px"><col style="width:260px"><col style="width:110px"><col style="width:140px"><col style="width:150px">
                </colgroup>';
                echo '<thead><tr>
                <th>Folio</th><th>Fecha</th><th>Monto</th><th>Cliente</th><th>Número</th><th>Estado</th><th>Motivo</th><th>Usuario</th>
                </tr></thead><tbody>';
                foreach ($items as $f) {
                    $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                    $cliente = is_array($payload) ? ($payload['nombre'] ?? '') : '';
                    $folio = str_pad((string) $f->reference_number, 8, '0', STR_PAD_LEFT);
                    $fecha = optional($f->created_at)->format('d/m/Y H:i');
                    $monto = number_format((float) $f->total, 2, '.', '');
                    $numero = $f->numero_servicio;
                    $estado = $f->deleted_at ? 'Cancelado' : 'Vigente';
                    $motivo = $reasons[($f->numero_servicio ?? '').'|'.($f->periodo ?? '')] ?? '';
                    $rowStyle = $f->deleted_at ? ' style="background:#fee2e2"' : '';
                    $usuario = $userNames[$f->created_by] ?? '';
                    echo '<tr'.$rowStyle.'>';
                    echo '<td class="text">'.htmlspecialchars($folio).'</td>';
                    echo '<td class="date">'.htmlspecialchars($fecha).'</td>';
                    echo '<td class="money">'.htmlspecialchars($monto).'</td>';
                    echo '<td>'.htmlspecialchars($cliente).'</td>';
                    echo '<td class="text">'.htmlspecialchars((string) $numero).'</td>';
                    echo '<td>'.htmlspecialchars($estado).'</td>';
                    echo '<td>'.htmlspecialchars($motivo).'</td>';
                    echo '<td>'.htmlspecialchars($usuario).'</td>';
                    echo '</tr>';
                }
                echo '</tbody>';
                // Fila de total (solo recaudado)
                echo '<tfoot><tr class="total-row">';
                echo '<td class="text"></td><td class="text">TOTAL</td>';
                echo '<td class="money">'.htmlspecialchars(number_format((float) $totalRecaudado, 2, '.', '')).'</td>';
                echo '<td colspan="5"></td>';
                echo '</tr></tfoot>';
                echo '</table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('admin.pagos_historial_pdf', [
            'items' => $items,
            'from' => $from,
            'to' => $to,
            'cliente' => $cliente,
            'reasons' => $reasons,
            'total' => $totalRecaudado,
        ]);
    }

    public function pagosFacturaCancel(Request $request, int $id, MorosidadService $morosidadService)
    {
        $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        if ($request->user()?->role !== 'admin') {
            abort(403);
        }
        $f = \App\Models\Factura::withTrashed()->findOrFail($id);
        if ($f->deleted_at) {
            if ($request->expectsJson()) return response()->json(['ok' => false, 'message' => 'La factura ya estaba cancelada.']);
            return back()->with('status', 'La factura ya estaba cancelada.');
        }
        if ($f->fingerprint) {
            $f->fingerprint = substr($f->fingerprint, 0, 40).'_can_'.now()->timestamp;
            $f->save();
        }
        $f->delete();
        \Illuminate\Support\Facades\DB::table('payment_attempts')->insert([
            'usuario_id' => $f->usuario_id,
            'numero_servicio' => $f->numero_servicio,
            'periodo' => $f->periodo,
            'status' => 'canceled',
            'reason' => $request->input('motivo'),
            'created_by' => optional($request->user())->id,
            'payload' => json_encode($f->payload),
            'attempted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Restaurar adeudo_monto si fue limpiado al registrar este recibo
        $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
        $updateUsuario = [];
        if (!empty($payload['adeudo_monto_previo']) && (float)$payload['adeudo_monto_previo'] > 0) {
            $updateUsuario['adeudo_monto']        = (float)$payload['adeudo_monto_previo'];
            $updateUsuario['adeudo_descripcion']  = $payload['adeudo_descripcion_previa'] ?? null;
        }
        if (is_array($payload) && array_key_exists('proximo_pago_previo', $payload)) {
            $updateUsuario['proximo_pago'] = $payload['proximo_pago_previo'];
        }
        if (is_array($payload) && array_key_exists('proximo_pago_monto_previo', $payload)) {
            $updateUsuario['proximo_pago_monto'] = $payload['proximo_pago_monto_previo'];
        }
        if (is_array($payload) && array_key_exists('proximo_pago_factura_id_previo', $payload)) {
            $updateUsuario['proximo_pago_factura_id'] = $payload['proximo_pago_factura_id_previo'];
        }

        // Recalcular estatus del usuario tras cancelación
        if ($f->numero_servicio) {
            // Un ajuste posterior ya reemplazó este recibo y sus saldos.
            $limiteAjuste = (int) Usuario::where('numero_servicio', $f->numero_servicio)
                ->value('proximo_pago_factura_id');
            if ($updateUsuario && $f->id > $limiteAjuste) {
                Usuario::where('numero_servicio', $f->numero_servicio)->update($updateUsuario);
            }
            $adeudo = $morosidadService->calcularAdeudoUsuario($f->numero_servicio, null);
            $tienePendiente = ($adeudo['pendiente'] ?? 0) > 0.01;
            $estatusPagadoId = \App\Models\EstatusServicio::whereRaw('LOWER(nombre) = ?', ['pagado'])->value('id') ?? 1;
            $estatusPendienteId = \App\Models\EstatusServicio::whereRaw('LOWER(nombre) = ?', ['pendiente de pago'])->value('id') ?? 4;
            $restaurarBaja = ! empty($payload['reanuda_baja_temporal'])
                && $f->id > $limiteAjuste
                && ($payload['proximo_pago_previo'] ?? '') > now()->format('Y-m')
                && ! Factura::where('numero_servicio', $f->numero_servicio)->where('id', '>', $f->id)->exists();
            Usuario::where('numero_servicio', $f->numero_servicio)
                ->update(['estatus_servicio_id' => $restaurarBaja
                    ? $payload['estatus_servicio_previo']
                    : ($tienePendiente ? $estatusPendienteId : $estatusPagadoId)]);
        }

        if ($request->expectsJson()) return response()->json(['ok' => true, 'message' => 'Recibo cancelado correctamente.']);
        return back()->with('status', 'Recibo cancelado correctamente.');
    }

    public function pagosFacturaUpdateMetodo(\Illuminate\Http\Request $request, int $id)
    {
        $request->validate([
            'metodo' => ['required', 'string', 'in:Efectivo,Tarjeta de Crédito,Depósito,Cheque'],
        ]);

        $f = \App\Models\Factura::findOrFail($id);
        $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
        $metodoAnterior = $payload['metodo'] ?? 'Efectivo';
        $nuevoMetodo = $request->input('metodo');
        $payload['metodo'] = $nuevoMetodo;

        if ($f->fingerprint) {
            $fingerprintData = [
                'numero_servicio' => $f->numero_servicio,
                'periodo' => $f->periodo,
                'total' => (float) $f->total,
                'nombre' => $payload['nombre'] ?? null,
                'mensualidad' => $payload['mensualidad'] ?? null,
                'recargo' => $payload['recargo'] ?? null,
                'pago_anterior' => $payload['pago_anterior'] ?? null,
                'metodo' => $nuevoMetodo,
            ];
            $f->fingerprint = hash('sha256', json_encode($fingerprintData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $f->payload = $payload;
        $f->save();

        \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
            'actor_user_id' => optional($request->user())->id,
            'actor_role' => optional($request->user())->role,
            'actor_name' => optional($request->user())->name,
            'action' => 'factura_metodo_pago_update',
            'table_name' => 'facturas',
            'entity_type' => \App\Models\Factura::class,
            'entity_id' => (string) $f->id,
            'prev_values' => json_encode(['metodo' => $metodoAnterior]),
            'new_values' => json_encode(['metodo' => $nuevoMetodo]),
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Método de pago actualizado a "' . $nuevoMetodo . '" correctamente.');
    }

    public function transferenciasIndex()
    {
        return view('admin.transferencias');
    }

    public function transferenciasHistorial(Request $request)
    {
        $page    = max(1, (int) $request->query('page', 1));
        $perPage = 20;
        $numero  = trim((string) $request->query('numero', ''));

        $query = \App\Models\Factura::whereNull('deleted_at')
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.metodo_pago')) = 'Deposito a cuenta'")
            ->when($numero !== '', fn ($q) => $q->where('numero_servicio', $numero))
            ->orderByDesc('id');

        $total  = $query->count();
        $rows   = $query->offset(($page - 1) * $perPage)->limit($perPage)
            ->get(['id', 'reference_number', 'numero_servicio', 'periodo', 'total', 'payload', 'created_at', 'fecha_contable']);

        $data = $rows->map(function ($f) {
            $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $u = \App\Models\Usuario::where('numero_servicio', $f->numero_servicio)
                ->value('nombre_cliente');

            // Corte en el que entró: la fecha contable si se fijó a mano,
            // si no la de captura (que es lo que usan los reportes).
            $fechaReporte = $f->fecha_contable ?: $f->created_at;

            return [
                'id'               => $f->id,
                'folio'            => $f->reference_number,
                'numero_servicio'  => $f->numero_servicio,
                'nombre_cliente'   => $u ?? '—',
                'periodo'          => $f->periodo,
                'total'            => (float) $f->total,
                'nota'             => $p['label'] ?? '',
                'created_at'       => $f->created_at?->format('d/m/Y H:i'),
                'corte'            => $fechaReporte?->locale('es')->isoFormat('MMMM YYYY'),
                'corte_ajustado'   => (bool) $f->fecha_contable,
            ];
        });

        return response()->json([
            'ok'        => true,
            'data'      => $data,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => (int) ceil($total / $perPage),
        ]);
    }

    public function transferenciasBuscar(Request $request, MorosidadService $morosidadService)
    {
        $q = trim($request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['ok' => true, 'data' => []]);
        }

        $clientes = Usuario::where(function ($query) use ($q) {
            if (ctype_digit($q)) {
                $query->where('numero_servicio', $q);
            } else {
                $query->where('nombre_cliente', 'LIKE', "%{$q}%");
            }
        })
        ->where(fn($q) => $q->whereNotIn('estatus_servicio_id', [3])->orWhereNull('estatus_servicio_id'))
        ->orderBy('nombre_cliente')
        ->limit(10)
        ->get(['numero_servicio', 'nombre_cliente', 'tarifa', 'adeudo_monto', 'adeudo_descripcion']);

        $data = $clientes->map(function ($c) use ($morosidadService) {
            $deuda = $morosidadService->calcularAdeudoUsuario($c->numero_servicio, null);
            return [
                'numero_servicio'   => $c->numero_servicio,
                'nombre_cliente'    => $c->nombre_cliente,
                'tarifa'            => $c->tarifa,
                'adeudo_monto'      => $c->adeudo_monto,
                'adeudo_descripcion'=> $c->adeudo_descripcion,
                'pendiente'         => $deuda['pendiente'] ?? 0,
            ];
        });

        return response()->json(['ok' => true, 'data' => $data]);
    }

    public function transferenciasRegistrar(Request $request, FacturaService $facturaService)
    {
        $pagos = $request->input('pagos', []);
        $resultados = [];

        // Mes contable: en qué resumen/corte entra el dinero. Las transferencias
        // del mes se capturan los primeros días del mes siguiente (cuando sale
        // el estado de cuenta), pero pertenecen al mes anterior.
        // Se puede fijar para todo el lote y sobrescribir pago por pago.
        $mesActual = now()->format('Y-m');
        $aFechaContable = function ($mes) use ($mesActual) {
            $mes = trim((string) $mes);
            if ($mes === '' || ! preg_match('/^\d{4}-\d{2}$/', $mes)) {
                return null;
            }
            // Si es el mes en curso se deja null: manda la fecha real de captura.
            if ($mes === $mesActual) {
                return null;
            }

            return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $mes.'-01')
                ->endOfMonth()->format('Y-m-d H:i:s');
        };

        $mesContableLote = $request->input('mes_contable', '');

        foreach ($pagos as $pago) {
            $numero  = trim($pago['numero_servicio'] ?? '');
            $monto   = (float) ($pago['monto'] ?? 0);
            $periodo = trim($pago['periodo'] ?? '');
            $nota    = trim($pago['nota'] ?? '');

            if (!$numero || $monto <= 0) {
                continue;
            }

            // El pago puede traer su propio mes contable; si no, el del lote.
            $fechaContable = $aFechaContable($pago['mes_contable'] ?? $mesContableLote);

            $payload = [
                'label'       => $nota ?: 'Deposito a cuenta',
                'metodo_pago' => 'Deposito a cuenta',
                'metodo'      => 'Deposito a cuenta',
            ];
            if ($fechaContable) {
                $payload['fecha_contable'] = $fechaContable;
            }

            $esPeriodoValido = $periodo && preg_match('/^\d{4}-\d{2}$/', $periodo);

            if ($esPeriodoValido && $periodo > $mesActual) {
                // Periodo futuro: es un pago adelantado. Se registra como tal
                // para que cubra TODOS los meses de aquí hasta ese mes (no solo
                // ese mes suelto, que dejaría huecos cobrándose en medio) y para
                // que el cliente aparezca en la lista de pagos por adelantado.
                $inicio = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $mesActual.'-01');
                $fin    = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $periodo.'-01');
                $meses  = (int) $inicio->diffInMonths($fin);

                $payload['periodo_override'] = $mesActual;
                $payload['prepay']           = 'si';
                $payload['prepay_months']    = $meses;
                $payload['prepay_next_month'] = true;
                $payload['prepay_total']     = $monto;
                $payload['label']            = ($nota ?: 'Deposito a cuenta')
                    . ' (adelanto hasta ' . $fin->locale('es')->translatedFormat('F Y') . ')';
            } elseif ($esPeriodoValido) {
                $payload['periodo_override'] = $periodo;
            }

            try {
                $fakeRequest = \Illuminate\Http\Request::create('/admin/pagos/facturas', 'POST', [
                    'numero_servicio' => $numero,
                    'total'           => $monto,
                    'payload'         => $payload,
                ]);

                $resultado = $facturaService->crearFactura($fakeRequest);

                // Asignar created_by al usuario autenticado para que aparezca en el dashboard
                if (!empty($resultado['ok']) && !empty($resultado['id'])) {
                    \App\Models\Factura::where('id', $resultado['id'])
                        ->update(['created_by' => auth()->id()]);
                }

                $resultados[] = [
                    'numero_servicio' => $numero,
                    'ok'      => !empty($resultado['ok']),
                    'folio'   => $resultado['referencia'] ?? null,
                    'mensaje' => $resultado['message'] ?? (!empty($resultado['ok']) ? 'Registrado' : 'Error'),
                ];
            } catch (\Throwable $e) {
                $resultados[] = [
                    'numero_servicio' => $numero,
                    'ok'      => false,
                    'mensaje' => $e->getMessage(),
                ];
            }
        }

        return response()->json(['ok' => true, 'resultados' => $resultados]);
    }

    public function pagosLookup(Request $request)
    {
        $numero = (string) $request->query('numero');
        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }
        $u = \App\Models\Usuario::with(['estado', 'estatusServicio'])->where('numero_servicio', $numero)->first();
        if (! $u) {
            return response()->json(['ok' => false, 'message' => 'No encontrado'], 404);
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'numero_servicio' => $u->numero_servicio,
                'nombre_cliente' => $u->nombre_cliente,
                'domicilio' => $u->domicilio,
                'telefono' => $u->telefono,
                'paquete' => $u->paquete,
                'tarifa' => $u->tarifa,
                'tarifa_normal' => $u->tarifa,
                'proximo_pago' => $u->proximo_pago,
                'proximo_pago_monto' => $u->proximo_pago_monto,
                'primer_pago' => $u->primer_pago,
                'primer_pago_vencimiento' => $u->primer_pago_vencimiento,
                'fecha_contratacion' => $u->fecha_contratacion,
                'uso' => $u->uso,
                'tecnologia' => $u->tecnologia,
                'megas' => $u->megas,
                'estado' => optional($u->estado)->nombre,
                'estatus' => optional($u->estatusServicio)->nombre,
            ],
        ]);
    }

    public function clientes(Request $request, MorosidadService $morosidadService)
    {
        $q = trim((string) $request->input('q'));
        $tec = strtolower(trim((string) $request->input('tec', '')));
        $dir = trim((string) $request->input('dir'));
        $query = Usuario::with(['estado', 'estatusServicio']);
        $fodMax = (int) (Usuario::max('numero_servicio') ?? 7414);

        // Filtro por dirección (domicilio, comunidad o zona), ver Usuario::scopeFiltroDireccion
        $query->filtroDireccion($dir);

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                if (ctype_digit($q)) {
                    $sub->where('numero_servicio', $q)
                        ->orBuscarTelefono($q);
                } elseif (Usuario::pareceTelefono($q)) {
                    // Teléfono escrito con espacios, guiones o paréntesis: solo por teléfono
                    // (la búsqueda por "cómo suena" el nombre devolvía a todos los clientes)
                    $sub->buscarTelefono($q);
                } else {
                    $sub->where('nombre_cliente', 'like', "%{$q}%")
                        ->orWhereRaw("SOUNDEX(nombre_cliente) LIKE CONCAT(SOUNDEX(?), '%')", [$q])
                        ->orBuscarTelefono($q);
                    $upper = strtoupper($q);
                    if (in_array($upper, ['INA', 'FOI', 'FOD'], true)) {
                        $sub->orWhere(function ($r) use ($upper) {
                            if ($upper === 'INA') {
                                $r->whereBetween('numero_servicio', [1000, 4200]);
                            } elseif ($upper === 'FOI') {
                                $r->whereBetween('numero_servicio', [4800, 5400])
                                    ->orWhereBetween('numero_servicio', [5500, 5999]);
                            } elseif ($upper === 'FOD') {
                                $r->whereBetween('numero_servicio', [5401, 5499])
                                    ->orWhere('numero_servicio', '>=', 6000);
                            }
                        });
                    }
                }
            });
        }

        if (in_array($tec, ['ina', 'foi', 'fod'], true)) {
            $query->where(function ($r) use ($tec) {
                if ($tec === 'ina') {
                    $r->whereBetween('numero_servicio', [1000, 4200]);
                } elseif ($tec === 'foi') {
                    $r->whereBetween('numero_servicio', [4800, 5400])
                        ->orWhereBetween('numero_servicio', [5500, 5999]);
                } elseif ($tec === 'fod') {
                    $r->whereBetween('numero_servicio', [5401, 5499])
                        ->orWhere('numero_servicio', '>=', 6000);
                }
            });
        }

        // withQueryString: los números de página conservan la búsqueda y los filtros
        $clientes = $query->orderBy('numero_servicio', 'asc')->paginate(50)->withQueryString();

        // Sugerencias para el filtro de dirección (lo ya capturado, lo más usado primero)
        $direcciones = Usuario::sugerenciasDireccion();

        // Lógica de cambio automático a "Pendiente de pago" después del día 7
        $hoy = now();
        if ($hoy->day >= 8) {
            $periodoActual = $hoy->format('Y-m');
            foreach ($clientes as $c) {
                // Solo si está en Pagado (1) o sin estatus, y no es Cancelado (3) ni Suspendido (2)
                if (in_array($c->estatus_servicio_id, [1, null])) {
                    $pagado = \App\Models\Factura::where('numero_servicio', $c->numero_servicio)
                        ->where('periodo', $periodoActual)
                        ->whereNull('deleted_at')
                        ->exists();

                    if (! $pagado) {
                        $c->update(['estatus_servicio_id' => 4]); // Pendiente de pago
                    }
                }
            }
        }

        // Semáforo junto al nombre, con la regla de Cortes: verde al corriente,
        // amarillo solo debe el mes en curso, rojo debe meses anteriores (por cortar).
        $mesActual = $hoy->format('Y-m');
        foreach ($clientes as $c) {
            $adeudo = $morosidadService->calcularAdeudoUsuario((string) $c->numero_servicio);
            $c->punto_pago = $morosidadService->puntoPago($c, $adeudo, $mesActual, $hoy->day);
        }

        return view('admin.clientes.index', compact('clientes', 'q', 'tec', 'dir', 'fodMax', 'direcciones'));
    }

    public function numerosDisponibles()
    {
        // Obtener el último número de cliente registrado
        $ultimoNumero = Usuario::max('numero_servicio') ?? 7418;

        $rangoInicio = request('rango_inicio', 1000);
        $rangoFin = request('rango_fin', $ultimoNumero);

        // Asegurar que el rango sea válido
        $rangoInicio = max(1000, (int) $rangoInicio);
        $rangoFin = max($rangoInicio, (int) $rangoFin);

        // Generar rango de números
        $rangoCompleto = range($rangoInicio, $rangoFin);

        // Obtener números ocupados en ese rango
        $numerosOcupados = Usuario::whereBetween('numero_servicio', [$rangoInicio, $rangoFin])
            ->pluck('numero_servicio')
            ->toArray();
        // Números con una instalación de Soporte Técnico esperando el alta del cliente: tampoco se ofrecen.
        $numerosOcupados = array_merge($numerosOcupados, Instalacion::numerosEnEspera($rangoInicio, $rangoFin));

        // Obtener números apartados en ese rango
        $numerosApartados = NumeroApartado::whereBetween('numero_servicio', [$rangoInicio, $rangoFin])
            ->pluck('numero_servicio')
            ->toArray();

        // Filtrar números desocupados
        $numerosDisponiblesRaw = array_diff($rangoCompleto, $numerosOcupados);

        // Transformar a una estructura con estado
        $numerosFinales = collect($numerosDisponiblesRaw)->map(function ($numero) use ($numerosApartados) {
            return [
                'numero' => $numero,
                'esta_apartado' => in_array($numero, $numerosApartados),
            ];
        });

        // Búsqueda específica
        $busqueda = request('busqueda');
        if ($busqueda) {
            $numerosFinales = $numerosFinales->filter(function ($item) use ($busqueda) {
                return str_contains((string) $item['numero'], $busqueda);
            });
        }

        // Ordenar
        $numerosFinales = $numerosFinales->sortBy('numero')->values();

        // "Copiar lista": todos los números libres del rango en una sola respuesta, sin paginar.
        // Los apartados no se incluyen porque ya están reservados para alguien.
        if (request()->boolean('todos')) {
            return response()->json([
                'numeros' => $numerosFinales->reject(fn ($item) => $item['esta_apartado'])->pluck('numero')->values(),
                'rango_inicio' => $rangoInicio,
                'rango_fin' => $rangoFin,
            ]);
        }

        // Paginar resultados (20 por página para el modal)
        $page = request('page', 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $numerosPaginados = $numerosFinales->slice($offset, $perPage);

        return response()->json([
            'numeros' => $numerosPaginados->values(),
            'total' => $numerosFinales->count(),
            'ultimoNumero' => $ultimoNumero,
            'rango_inicio' => $rangoInicio,
            'rango_fin' => $rangoFin,
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => ceil($numerosFinales->count() / $perPage),
            'busqueda' => $busqueda,
        ]);
    }

    public function apartarNumero(Request $request)
    {
        $request->validate([
            'numero' => 'required|numeric',
        ]);

        $numero = $request->numero;

        // Verificar si ya está ocupado por un usuario
        if (Usuario::where('numero_servicio', $numero)->exists()) {
            return response()->json(['message' => 'Este número ya está ocupado por un cliente.'], 422);
        }

        // Verificar si Soporte Técnico ya instaló con ese número (el cliente aún no está dado de alta)
        if (Instalacion::whereNull('usuario_id')->where('numero_servicio_pendiente', $numero)->exists()) {
            return response()->json(['message' => 'Este número ya tiene una instalación en espera de registro.'], 422);
        }

        // Verificar si ya está apartado
        if (NumeroApartado::where('numero_servicio', $numero)->exists()) {
            return response()->json(['message' => 'Este número ya está apartado.'], 422);
        }

        NumeroApartado::create([
            'numero_servicio' => $numero,
            'user_id' => auth()->id(),
        ]);

        return response()->json(['message' => 'Número apartado correctamente.']);
    }

    public function liberarNumero(Request $request)
    {
        $request->validate([
            'numero' => 'required|numeric',
        ]);

        NumeroApartado::where('numero_servicio', $request->numero)->delete();

        return response()->json(['message' => 'Número liberado correctamente.']);
    }

    public function exportNumerosDisponibles()
    {
        // Obtener el último número de cliente registrado
        $ultimoNumero = Usuario::max('numero_servicio') ?? 7418;

        $rangoInicio = request('rango_inicio', 1000);
        $rangoFin = request('rango_fin', $ultimoNumero);

        // Asegurar que el rango sea válido
        $rangoInicio = max(1000, (int) $rangoInicio);
        $rangoFin = max($rangoInicio, (int) $rangoFin);

        // Generar rango de números
        $rangoCompleto = range($rangoInicio, $rangoFin);

        // Obtener números ocupados
        $numerosOcupados = Usuario::whereBetween('numero_servicio', [$rangoInicio, $rangoFin])
            ->pluck('numero_servicio')
            ->toArray();
        // Números con una instalación de Soporte Técnico esperando el alta del cliente: tampoco se ofrecen.
        $numerosOcupados = array_merge($numerosOcupados, Instalacion::numerosEnEspera($rangoInicio, $rangoFin));

        // Obtener números apartados en ese rango
        $numerosApartados = NumeroApartado::whereBetween('numero_servicio', [$rangoInicio, $rangoFin])
            ->pluck('numero_servicio')
            ->toArray();

        // Filtrar números desocupados
        $numerosDisponibles = array_diff($rangoCompleto, $numerosOcupados);
        $numerosDisponibles = array_values($numerosDisponibles);
        sort($numerosDisponibles);

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="numeros_disponibles.xls"',
            'Cache-Control' => 'max-age=0',
        ];

        $callback = function () use ($numerosDisponibles, $numerosApartados, $rangoInicio, $rangoFin) {
            echo "\xEF\xBB\xBF";
            echo '<html><head><meta charset="utf-8">';
            echo '<style>
            table{ border-collapse:collapse; }
            th,td{ border:1px solid #888; padding:6px 8px; font-family:Arial, Helvetica, sans-serif; font-size:11pt; }
            thead th{ background:#2e7d32; color:#fff; }
            .text{ mso-number-format:"\@"; }
            .apartado{ color:#b45309; font-weight:bold; }
            </style></head><body>';
            echo '<h3>Números de Cliente Disponibles ('.$rangoInicio.' - '.$rangoFin.')</h3>';
            echo '<p>Total disponibles: '.count($numerosDisponibles).'</p>';
            echo '<table>';
            echo '<thead><tr><th>Número de Cliente</th><th>Estado</th></tr></thead><tbody>';
            foreach ($numerosDisponibles as $numero) {
                $esApartado = in_array($numero, $numerosApartados);
                echo '<tr>';
                echo '<td class="text">'.htmlspecialchars((string) $numero).'</td>';
                echo '<td class="'.($esApartado ? 'apartado' : '').'">'.($esApartado ? 'Apartado' : 'Disponible').'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        };

        return response()->stream($callback, 200, $headers);
    }

    public function clientesShow(int $id)
    {
        $cliente = Usuario::with(['estado', 'estatusServicio'])->findOrFail($id);

        return view('admin.clientes.show', compact('cliente'));
    }

    public function clientesStore(Request $request)
    {
        Validator::make(
            $request->all(),
            [
                'numero_servicio' => ['required', 'numeric', 'unique:usuarios,numero_servicio'],
                'nombre_cliente' => ['required', 'string', 'max:150'],
                'domicilio' => ['nullable', 'string', 'max:255'],
                'comunidad' => ['nullable', 'string', 'max:100'],
                'telefono' => ['nullable', 'string', 'max:20'],
                'uso' => ['nullable', 'string', 'max:50'],
                'megas' => ['nullable', 'integer', 'min:0'],
                'tecnologia' => ['nullable', 'string', 'in:ina,foi,fod'],
                'dispositivo' => ['nullable', 'string', 'in:permanencia voluntaria,como dato'],
                'tarifa' => ['required', 'numeric', 'min:0'],
                'primer_pago' => ['nullable', 'numeric', 'min:0'],
                'primer_pago_periodo' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}$/'],
            ],
            [
                'required' => 'El campo :attribute es obligatorio.',
                'numeric' => 'El campo :attribute debe ser numérico.',
                'integer' => 'El campo :attribute debe ser un número entero.',
                'unique' => 'El :attribute ya existe.',
                'max' => 'El campo :attribute es demasiado largo.',
                'min' => 'El campo :attribute debe ser al menos :min.',
            ],
            [
                'numero_servicio' => 'número de cliente',
                'nombre_cliente' => 'nombre',
                'domicilio' => 'domicilio',
                'comunidad' => 'comunidad',
                'telefono' => 'número telefónico',
                'uso' => 'uso',
                'megas' => 'megas',
                'tarifa' => 'paquete',
                'dispositivo' => 'dispositivo',
                'primer_pago' => 'monto del primer pago',
                'primer_pago_periodo' => 'mes del primer pago',
            ]
        )->validateWithBag('clienteCreate');

        $textOrDash = function ($v) {
            $s = is_null($v) ? null : trim((string) $v);

            return ($s === null || $s === '') ? '-' : $s;
        };
        $tecByNumero = function ($n) {
            $num = (int) $n;
            if ($num >= 6000 || ($num >= 5401 && $num <= 5499)) {
                return 'fod';
            }
            if (($num >= 4800 && $num <= 5400) || ($num >= 5500 && $num <= 5999)) {
                return 'foi';
            }
            if ($num >= 1000 && $num <= 4200) {
                return 'ina';
            }

            return null;
        };

        // Asignación automática de megas si hay costo y tecnología
        $megasAsignados = null;
        if ($request->filled('tarifa') && $request->filled('tecnologia')) {
            try {
                $megasAsignados = MegasAssigner::assign($request->tarifa, $request->tecnologia);
            } catch (\InvalidArgumentException $e) {
                $megasAsignados = null;
            }
        }

        // Mes del primer pago. Si el alta no lo especifica, se mantiene el
        // comportamiento anterior: el mes siguiente al alta.
        $primerPagoPeriodo = null;
        $primerPagoInicio  = null;
        if ($request->filled('primer_pago')) {
            $primerPagoPeriodo = $request->filled('primer_pago_periodo')
                ? $request->input('primer_pago_periodo')
                : now()->addMonthNoOverflow()->format('Y-m');
            $primerPagoInicio = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $primerPagoPeriodo.'-01');
        }

        Usuario::create([
            'numero_servicio' => $request->numero_servicio,
            'nombre_cliente' => $request->nombre_cliente,
            'domicilio' => $textOrDash($request->domicilio),
            'telefono' => $textOrDash($request->telefono),
            'paquete' => $request->uso ? ($request->uso.($request->tecnologia ? " {$request->tecnologia}" : '').(($megasAsignados ?? $request->megas) ? ' '.($megasAsignados ?? $request->megas).'Mbps' : '')) : null,
            'estado_id' => null,
            'estatus_servicio_id' => null,
            'servicio_id' => null,
            'comunidad' => $textOrDash($request->comunidad),
            'uso' => $textOrDash($request->uso),
            'tecnologia' => $request->filled('tecnologia') ? $textOrDash($request->tecnologia) : ($tecByNumero($request->numero_servicio) ?? '-'),
            'dispositivo' => $textOrDash($request->dispositivo),
            'megas' => $megasAsignados ?? $request->megas ?? null,
            'tarifa' => $request->tarifa ?? null,
            'primer_pago' => $request->primer_pago ?? null,
            // Mes en que le toca su primer pago. Si no se indica, se asume el
            // mes siguiente al alta (comportamiento de siempre).
            'primer_pago_periodo' => $primerPagoPeriodo,
            'primer_pago_vencimiento' => $primerPagoInicio?->copy()->day(7)->format('Y-m-d'),
            'fecha_contratacion' => $primerPagoInicio?->format('Y-m-d'),
        ]);

        // Snapshot historial (creación)
        HistorialUsuario::create([
            'accion' => 'create',
            'captured_at' => now(),
            'numero_servicio' => $request->numero_servicio,
            'nombre_cliente' => $request->nombre_cliente,
            'domicilio' => $textOrDash($request->domicilio),
            'telefono' => $textOrDash($request->telefono),
            'comunidad' => $textOrDash($request->comunidad),
            'uso' => $textOrDash($request->uso),
            'tecnologia' => $textOrDash($request->tecnologia),
            'dispositivo' => $textOrDash($request->dispositivo),
            'megas' => $megasAsignados ?? $request->megas,
            'tarifa' => $request->tarifa,
            'paquete' => $request->uso ? ($request->uso.($request->tecnologia ? " {$request->tecnologia}" : '').(($megasAsignados ?? $request->megas) ? ' '.($megasAsignados ?? $request->megas).'Mbps' : '')) : null,
            'estado_id' => null,
            'estatus_servicio_id' => null,
            'servicio_id' => null,
            'fecha_contratacion' => $request->fecha_contratacion,
        ]);

        return redirect()->route('admin.clientes.index')->with('status', 'cliente-creado');
    }

    public function clientesEditStore(Request $request)
    {
        Validator::make(
            $request->all(),
            [
                'id' => ['required', 'exists:usuarios,id'],
                'numero_servicio' => ['required', 'numeric', 'unique:usuarios,numero_servicio,'.$request->id],
                'nombre_cliente' => ['required', 'string', 'max:150'],
                'domicilio' => ['nullable', 'string', 'max:255'],
                'telefono' => ['nullable', 'string', 'max:20'],
                'ip' => ['nullable', 'string', 'max:50'],
                'mac' => ['nullable', 'string', 'max:50'],
                'uso' => ['nullable', 'string', 'max:50'],
                'megas' => ['nullable', 'integer', 'min:0'],
                'tecnologia' => ['nullable', 'string', 'in:ina,foi,fod'],
                'dispositivo' => ['nullable', 'string', 'in:permanencia voluntaria,como dato'],
                'tarifa' => ['nullable', 'numeric', 'min:0'],
                'estado_id' => ['nullable', 'exists:estados,id'],
                'estatus_servicio_id' => ['nullable', 'exists:estatus_servicios,id'],
            ],
            [
                'required' => 'El campo :attribute es obligatorio.',
                'numeric' => 'El campo :attribute debe ser numérico.',
                'integer' => 'El campo :attribute debe ser un número entero.',
                'unique' => 'El :attribute ya existe.',
                'numero_servicio.unique' => 'numero de servicio en uso',
                'exists' => 'El registro seleccionado no existe.',
            ],
            [
                'id' => 'registro',
                'numero_servicio' => 'número de cliente',
                'nombre_cliente' => 'nombre',
                'domicilio' => 'domicilio',
                'comunidad' => 'comunidad',
                'telefono' => 'número telefónico',
                'ip' => 'dirección IP',
                'mac' => 'MAC address',
                'uso' => 'uso',
                'megas' => 'megas',
                'tarifa' => 'paquete',
                'dispositivo' => 'dispositivo',
                'estado_id' => 'estado',
                'estatus_servicio_id' => 'estatus de servicio',
            ]
        )->validateWithBag('clienteEdit');

        $textOrDash = function ($v) {
            $s = is_null($v) ? null : trim((string) $v);

            return ($s === null || $s === '') ? '-' : $s;
        };
        $tecByNumero = function ($n) {
            $num = (int) $n;
            if ($num >= 6000 || ($num >= 5401 && $num <= 5499)) {
                return 'fod';
            }
            if (($num >= 4800 && $num <= 5400) || ($num >= 5500 && $num <= 5999)) {
                return 'foi';
            }
            if ($num >= 1000 && $num <= 4200) {
                return 'ina';
            }

            return null;
        };

        // Verificación explícita de duplicado para garantizar mensaje claro
        if (
            Usuario::where('numero_servicio', $request->numero_servicio)
                ->where('id', '!=', $request->id)
                ->exists()
        ) {
            return back()
                ->withErrors(['numero_servicio' => 'numero de servicio en uso'], 'clienteEdit')
                ->withInput();
        }

        // Asignación automática de megas si hay costo y tecnología
        $megasAsignados = null;
        if ($request->filled('tarifa') && $request->filled('tecnologia')) {
            try {
                $megasAsignados = MegasAssigner::assign($request->tarifa, $request->tecnologia);
            } catch (\InvalidArgumentException $e) {
                $megasAsignados = null;
            }
        }

        $usuario = Usuario::findOrFail($request->id);
        // Snapshot historial (antes de actualizar)
        HistorialUsuario::create([
            'usuario_original_id' => $usuario->id,
            'accion' => 'update',
            'captured_at' => now(),
            'numero_servicio' => $usuario->numero_servicio,
            'nombre_cliente' => $usuario->nombre_cliente,
            'domicilio' => $usuario->domicilio,
            'telefono' => $usuario->telefono,
            'comunidad' => $usuario->comunidad,
            'uso' => $usuario->uso,
            'tecnologia' => $usuario->tecnologia,
            'dispositivo' => $usuario->dispositivo,
            'megas' => $usuario->megas,
            'tarifa' => $usuario->tarifa,
            'paquete' => $usuario->paquete,
            'estado_id' => $usuario->estado_id,
            'estatus_servicio_id' => $usuario->estatus_servicio_id,
            'servicio_id' => $usuario->servicio_id,
            'fecha_contratacion' => $usuario->fecha_contratacion,
        ]);
        $usuario->update([
            'numero_servicio' => $request->numero_servicio,
            'nombre_cliente' => $request->nombre_cliente,
            'domicilio' => $textOrDash($request->domicilio),
            'telefono' => $textOrDash($request->telefono),
            'ip' => $textOrDash($request->ip),
            'mac' => $textOrDash($request->mac),
            'paquete' => $request->uso ? ($request->uso.($request->tecnologia ? " {$request->tecnologia}" : '').(($megasAsignados ?? $request->megas) ? ' '.($megasAsignados ?? $request->megas).'Mbps' : '')) : null,
            'comunidad' => $textOrDash($request->comunidad),
            'uso' => $textOrDash($request->uso),
            'tecnologia' => $request->filled('tecnologia') ? $textOrDash($request->tecnologia) : ($tecByNumero($request->numero_servicio) ?? '-'),
            'dispositivo' => $textOrDash($request->dispositivo),
            'megas' => $megasAsignados ?? $request->megas ?? null,
            'tarifa' => $request->tarifa ?? null,
            'estado_id' => $request->estado_id ?? null,
            'estatus_servicio_id' => $request->estatus_servicio_id ?? null,
        ]);

        return redirect()->route('admin.clientes.index')->with('status', 'cliente-actualizado');
    }

    public function create()
    {
        return response('Admin create');
    }

    public function store(Request $request)
    {
        return response('Admin store');
    }

    public function show(int $id)
    {
        return response('Admin show '.$id);
    }

    public function edit(int $id)
    {
        return response('Admin edit '.$id);
    }

    public function update(Request $request, int $id)
    {
        return response('Admin update '.$id);
    }

    public function destroy(int $id)
    {
        return response('Admin destroy '.$id);
    }

    public function clientesProximoPago(Request $request, int $id)
    {
        $request->validate([
            'adeudo_descripcion' => ['nullable', 'string', 'max:255'],
            'modificado_por' => ['required', 'string', 'max:150'],
        ], [
            'modificado_por.required' => 'Escribe el nombre de quien modifica el adeudo.',
            'modificado_por.max' => 'El nombre no debe superar los 150 caracteres.',
        ]);

        $periodo = $request->input('proximo_pago');
        $monto   = $request->input('proximo_pago_monto');

        if ($periodo && !preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            return response()->json(['ok' => false, 'message' => 'Formato de periodo inválido'], 422);
        }
        if ($monto !== null && $monto !== '' && (!is_numeric($monto) || $monto < 0)) {
            return response()->json(['ok' => false, 'message' => 'Monto inválido'], 422);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $periodo, $monto) {
            $usuario = Usuario::lockForUpdate()->findOrFail($id);
            $morosidad = app(MorosidadService::class);
            $adeudoAnterior = $morosidad->calcularAdeudoUsuario($usuario->numero_servicio);
            // El modal azul edita la base sin recargo.
            $previos = [
                'total' => round(max(0, (float) $adeudoAnterior['pendiente'] - (float) $adeudoAnterior['recargo']), 2),
                'proximo_pago' => $usuario->proximo_pago,
                'proximo_pago_monto' => $usuario->proximo_pago_monto,
                'adeudo_descripcion' => $usuario->adeudo_descripcion,
            ];

            // El boton azul establece el total exacto a cobrar; el naranja sigue
            // siendo el que agrega cargos nuevos sobre ese total.
            $montoFijado = ($monto !== null && $monto !== '') ? round((float) $monto, 2) : null;

            // El boton azul reemplaza el adeudo que se muestra hoy. No debe
            // heredar una fecha futura guardada por importaciones o adelantos.
            if ($montoFijado !== null) {
                $periodo = now()->format('Y-m');
            }

            if ($montoFijado === 0.0 && $periodo) {
                // Cero liquida el saldo hasta el periodo seleccionado. El cobro
                // normal vuelve a comenzar en el mes siguiente.
                $usuario->proximo_pago = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $periodo . '-01')
                    ->addMonth()->format('Y-m');
                $usuario->proximo_pago_monto = null;
                $usuario->adeudo_monto = 0;
                $usuario->adeudo_descripcion = null;
            } else {
                $usuario->proximo_pago = $periodo ?: null;
                $usuario->proximo_pago_monto = $montoFijado;
                if ($montoFijado !== null) {
                    // Es el nuevo TOTAL autorizado, no una cantidad adicional.
                    // El saldo manual viejo se elimina para que no reaparezca.
                    $usuario->adeudo_monto = 0;
                }
                if ($request->has('adeudo_descripcion')) {
                    $descripcion = trim((string) $request->input('adeudo_descripcion', ''));
                    $usuario->adeudo_descripcion = $descripcion !== '' ? $descripcion : null;
                }
            }
            $usuario->proximo_pago_factura_id = $montoFijado !== null
                ? (int) Factura::withTrashed()->where('numero_servicio', $usuario->numero_servicio)->max('id')
                : null;
            $usuario->save();

            $nuevoTotal = $montoFijado;
            if ($nuevoTotal === null) {
                $adeudoNuevo = $morosidad->calcularAdeudoUsuario($usuario->numero_servicio);
                $nuevoTotal = round(max(0, (float) $adeudoNuevo['pendiente'] - (float) $adeudoNuevo['recargo']), 2);
            }
            \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'actor_role' => $request->user()->role,
                'actor_name' => $request->user()->name,
                'action' => 'cliente_adeudo_override',
                'table_name' => 'usuarios',
                'entity_type' => Usuario::class,
                'entity_id' => (string) $usuario->id,
                'prev_values' => json_encode($previos),
                'new_values' => json_encode([
                    'total' => $nuevoTotal,
                    'numero_servicio' => $usuario->numero_servicio,
                    'nombre_cliente' => $usuario->nombre_cliente,
                    'modificado_por' => trim($request->input('modificado_por')),
                    'reason' => trim((string) $request->input('adeudo_descripcion', '')),
                    'proximo_pago' => $usuario->proximo_pago,
                    'proximo_pago_monto' => $usuario->proximo_pago_monto,
                    'adeudo_descripcion' => $usuario->adeudo_descripcion,
                ]),
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'ok'                 => true,
                'proximo_pago'       => $usuario->proximo_pago,
                'proximo_pago_monto' => $usuario->proximo_pago_monto,
                'pendiente'           => $montoFijado,
                'adeudo_descripcion' => $usuario->adeudo_descripcion,
            ]);
        });
    }

    public function clientesCargoExtra(Request $request, int $id)
    {
        $request->validate([
            'monto'       => ['required', 'numeric', 'gt:0'],
            'descripcion' => ['required', 'string', 'max:255'],
        ]);

        $usuario = Usuario::findOrFail($id);
        $cargoNuevo = round((float) $request->input('monto'), 2);
        $usuario->adeudo_monto = round((float) ($usuario->adeudo_monto ?? 0) + $cargoNuevo, 2);

        // El cargo naranja se suma al total que se cobrará este mes. Si el
        // azul ya fijó un importe, partimos de él; de lo contrario, del saldo
        // calculado actualmente. Así $1,200 + cable $600 = $1,800 en Pagos.
        $periodoActual = now()->format('Y-m');
        $adeudo = app(MorosidadService::class)->calcularAdeudoUsuario($usuario->numero_servicio);
        $montoBase = max(0.0, (float) $adeudo['pendiente'] - (float) $adeudo['recargo']);
        $usuario->proximo_pago = $periodoActual;
        $usuario->proximo_pago_monto = round($montoBase + $cargoNuevo, 2);
        $usuario->proximo_pago_factura_id = (int) Factura::withTrashed()
            ->where('numero_servicio', $usuario->numero_servicio)->max('id');

        // La descripción viaja en lista_meses al recibo. Conservamos las
        // anteriores para que cada cargo siga identificado al cobrarlo.
        $descripcionNueva = trim((string) $request->input('descripcion', ''));
        if ($descripcionNueva !== '') {
            $descripcionAnterior = trim((string) ($usuario->adeudo_descripcion ?? ''));
            $usuario->adeudo_descripcion = mb_substr(
                $descripcionAnterior !== '' ? $descripcionAnterior . ' | ' . $descripcionNueva : $descripcionNueva,
                0,
                255
            );
        }
        $usuario->save();

        return response()->json([
            'ok' => true,
            'cargo_agregado' => $cargoNuevo,
            'monto' => $usuario->proximo_pago_monto,
            'descripcion' => $usuario->adeudo_descripcion,
        ]);
    }

    public function clientesDestroy(Request $request, int $id)
    {
        $usuario = Usuario::findOrFail($id);
        // Snapshot historial (antes de eliminar)
        HistorialUsuario::create([
            'usuario_original_id' => $usuario->id,
            'accion' => 'delete',
            'captured_at' => now(),
            'numero_servicio' => $usuario->numero_servicio,
            'nombre_cliente' => $usuario->nombre_cliente,
            'domicilio' => $usuario->domicilio,
            'telefono' => $usuario->telefono,
            'comunidad' => $usuario->comunidad,
            'uso' => $usuario->uso,
            'tecnologia' => $usuario->tecnologia,
            'dispositivo' => $usuario->dispositivo,
            'megas' => $usuario->megas,
            'tarifa' => $usuario->tarifa,
            'paquete' => $usuario->paquete,
            'estado_id' => $usuario->estado_id,
            'estatus_servicio_id' => $usuario->estatus_servicio_id,
            'servicio_id' => $usuario->servicio_id,
            'fecha_contratacion' => $usuario->fecha_contratacion,
        ]);
        $usuario->delete();

        if ($request->filled('redirect_to')) {
            return redirect($request->redirect_to)->with('status', 'cliente-eliminado');
        }

        return redirect()->route('admin.clientes.index')->with('status', 'cliente-eliminado');
    }

    public function clientesHistorial($numero)
    {
        $numero = (int) $numero;
        $historial = HistorialUsuario::with(['estado', 'estatusServicio'])
            ->where('numero_servicio', $numero)
            ->orderByDesc('captured_at')
            ->get();
        $actual = Usuario::where('numero_servicio', $numero)->first();

        return view('admin.clientes.historial', compact('numero', 'historial', 'actual'));
    }

    public function clientesHistorialBuscar(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('admin.clientes.index');
        }

        if (ctype_digit($q)) {
            return redirect()->route('admin.clientes.historial', ['numero' => (int) $q]);
        }

        $activos = Usuario::where(function ($query) use ($q) {
            $query->where('nombre_cliente', 'like', '%'.$q.'%')
                ->orWhereRaw("SOUNDEX(nombre_cliente) LIKE CONCAT(SOUNDEX(?), '%')", [$q]);
        })
            ->orderBy('nombre_cliente')
            ->get(['numero_servicio', 'nombre_cliente', 'telefono']);

        $eliminadosRaw = HistorialUsuario::select('numero_servicio', 'nombre_cliente', 'telefono', 'captured_at')
            ->where('accion', 'delete')
            ->where(function ($query) use ($q) {
                $query->where('nombre_cliente', 'like', '%'.$q.'%')
                    ->orWhereRaw("SOUNDEX(nombre_cliente) LIKE CONCAT(SOUNDEX(?), '%')", [$q]);
            })
            ->orderByDesc('captured_at')
            ->get()
            ->groupBy('numero_servicio')
            ->map->first();

        $activosNumeros = $activos->pluck('numero_servicio')->filter()->all();

        $resultados = collect();
        foreach ($activos as $u) {
            $resultados->push((object) [
                'numero_servicio' => $u->numero_servicio,
                'nombre_cliente' => $u->nombre_cliente,
                'telefono' => $u->telefono,
                'estado' => 'Activo',
            ]);
        }

        if ($eliminadosRaw) {
            foreach ($eliminadosRaw as $num => $e) {
                if (! $num || in_array($num, $activosNumeros, true)) {
                    continue;
                }
                $resultados->push((object) [
                    'numero_servicio' => $e->numero_servicio,
                    'nombre_cliente' => $e->nombre_cliente,
                    'telefono' => $e->telefono,
                    'estado' => 'Eliminado',
                ]);
            }
        }

        $resultados = $resultados->sortBy('nombre_cliente')->values();

        return view('admin.clientes.historial_buscar', [
            'q' => $q,
            'resultados' => $resultados,
        ]);
    }

    public function clientesImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);
        $file = $request->file('file');
        $path = $file->getRealPath();

        $report = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        try {
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return back()->withErrors(['file' => 'No se pudo abrir el archivo.']);
            }

            $first = fgets($handle);
            if ($first === false) {
                fclose($handle);

                return back()->withErrors(['file' => 'El archivo está vacío.']);
            }
            if (str_starts_with($first, "\xEF\xBB\xBF")) {
                $first = substr($first, 3);
            }
            $fixEncoding = function ($s) {
                if ($s === null) {
                    return $s;
                }
                $s = (string) $s;
                if (! mb_check_encoding($s, 'UTF-8')) {
                    $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $s);
                    if ($converted === false || $converted === '') {
                        $converted = @iconv('ISO-8859-1', 'UTF-8//IGNORE', $s);
                    }
                    if ($converted && mb_check_encoding($converted, 'UTF-8')) {
                        return $converted;
                    }
                }

                return $s;
            };
            $first = $fixEncoding($first);
            $header = str_getcsv($first);
            if (! $header) {
                fclose($handle);

                return back()->withErrors(['file' => 'No se pudieron leer los encabezados (línea 1).']);
            }

            $normalize = function ($s) {
                $s = strtolower(trim((string) $s));
                $s = str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ', '#'], ['_', 'a', 'e', 'i', 'o', 'u', 'n', 'num'], $s);

                return $s;
            };
            $map = [];
            foreach ($header as $i => $h) {
                $map[$i] = $normalize($fixEncoding($h));
            }

            $hasPaqueteCol = in_array('paquete', $map) || in_array('plan', $map);
            $hasTarifaCol = in_array('tarifa', $map) || in_array('costo', $map);

            $lineNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;
                try {
                    if (count(array_filter($row, fn ($v) => $v !== null && $v !== '')) === 0) {
                        $report['skipped']++;

                        continue;
                    }
                    $item = [];
                    foreach ($row as $i => $v) {
                        $item[$map[$i] ?? 'col_'.$i] = $fixEncoding($v);
                    }

                    $get = function ($arr, $keys) {
                        foreach ($keys as $k) {
                            if (array_key_exists($k, $arr) && $arr[$k] !== '' && $arr[$k] !== null) {
                                return $arr[$k];
                            }
                        }

                        return null;
                    };

                    $numero = $get($item, ['numero_servicio', 'numero', 'num_cliente', 'no_cliente', 'n_cliente', 'nro', 'nro_cliente', 'numero_de_servicio', 'no_de_servicio']);
                    $nombre = $get($item, ['nombre_cliente', 'nombre', 'cliente', 'nombre_del_cliente', 'nombre_de_cliente']);
                    $telefono = $get($item, ['telefono', 'tel', 'numero_telefono', 'numero_de_telefono', 'celular', 'cel']);
                    $domicilio = $get($item, ['domicilio', 'direccion', 'direccion_1', 'direccion1', 'calle']);
                    $paquete = $get($item, ['paquete', 'plan', 'paquete_plan']);
                    $tarifaRaw = $get($item, ['tarifa', 'costo', 'mensualidad', 'precio']);
                    $zonaVal = $get($item, ['zona', 'sector', 'zona_servicio']);
                    $ipVal = $get($item, ['ip', 'ip_servicio', 'direccion_ip']);
                    $macVal = $get($item, ['mac', 'mac_address', 'direccion_mac']);

                    if ($numero === null || $nombre === null) {
                        $report['skipped']++;
                        $report['errors'][] = "Línea $lineNumber: falta numero_servicio o nombre_cliente";

                        continue;
                    }

                    $numero = preg_replace('/[^0-9]/', '', (string) $numero);
                    if ($numero === '') {
                        $report['skipped']++;

                        continue;
                    }

                    $tarifaValue = 300;
                    if ($tarifaRaw !== null) {
                        $norm = str_replace(['$', ' ', ','], ['', '', '.'], (string) $tarifaRaw);
                        if (is_numeric($norm)) {
                            $tarifaValue = round((float) $norm, 2);
                        }
                    }

                    $tecByNumero = function ($n) {
                        $num = (int) $n;
                        if ($num >= 6000 || ($num >= 5401 && $num <= 5499)) {
                            return 'fod';
                        }
                        if (($num >= 4800 && $num <= 5400) || ($num >= 5500 && $num <= 5999)) {
                            return 'foi';
                        }
                        if ($num >= 1000 && $num <= 4200) {
                            return 'ina';
                        }

                        return null;
                    };

                    $payload = [
                        'nombre_cliente' => trim((string) $nombre),
                        'telefono' => trim((string) $telefono) ?: '-',
                        'paquete' => trim((string) $paquete) ?: '$300',
                        'tarifa' => $tarifaValue,
                        'zona' => trim((string) $zonaVal) ?: '-',
                        'ip' => trim((string) $ipVal) ?: '-',
                        'mac' => trim((string) $macVal) ?: '-',
                        'tecnologia' => $tecByNumero($numero) ?? '-',
                    ];

                    $existing = Usuario::where('numero_servicio', $numero)->first();
                    if ($existing) {
                        $existing->update($payload);
                        $report['updated']++;
                    } else {
                        Usuario::create(array_merge(['numero_servicio' => $numero, 'domicilio' => trim((string) $domicilio) ?: '-'], $payload));
                        $report['created']++;
                    }
                } catch (\Throwable $e) {
                    $report['skipped']++;
                    $report['errors'][] = "Línea $lineNumber: ".$e->getMessage();
                }
            }
            fclose($handle);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Error: '.$e->getMessage()]);
        }

        return redirect()->route('admin.clientes.index')->with('status', "Importación: {$report['created']} creados, {$report['updated']} actualizados")->with('import_report', $report);
    }

    private function logStructuredError($message, $severity = 'error', $context = [])
    {
        $logEntry = [
            'timestamp' => now()->toIso8601String(),
            'severity' => $severity,
            'message' => $message,
            'context' => $context,
        ];

        // Ensure logs directory exists
        $logPath = storage_path('logs/import_cartera_structured.log');
        @file_put_contents($logPath, json_encode($logEntry, JSON_UNESCAPED_UNICODE).PHP_EOL, FILE_APPEND);
    }

    public function clientesImportCartera(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt'],
        ]);
        $file = $request->file('file');
        $path = $file->getRealPath();

        $report = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'skipped_details' => [],
            'errors' => [],
        ];

        try {
            $handle = fopen($path, 'r');
            if ($handle === false) {
                $this->logStructuredError('No se pudo abrir el archivo de importación', 'error', ['path' => $path]);

                return back()->withErrors(['file' => 'No se pudo abrir el archivo.']);
            }

            // Skip BOM if present
            $first = fgets($handle);
            if ($first === false) {
                fclose($handle);
                $this->logStructuredError('El archivo de importación está vacío', 'warning', ['path' => $path]);

                return back()->withErrors(['file' => 'El archivo está vacío.']);
            }
            if (str_starts_with($first, "\xEF\xBB\xBF")) {
                $first = substr($first, 3);
            }

            $fixEncoding = function ($s) {
                if ($s === null) {
                    return $s;
                }
                $s = (string) $s;
                if (! mb_check_encoding($s, 'UTF-8')) {
                    $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $s);
                    if ($converted === false || $converted === '') {
                        $converted = @iconv('ISO-8859-1', 'UTF-8//IGNORE', $s);
                    }
                    if ($converted && mb_check_encoding($converted, 'UTF-8')) {
                        return $converted;
                    }
                }

                return $s;
            };

            $first = $fixEncoding($first);
            $header = str_getcsv($first);

            $normalize = function ($s) {
                $s = strtolower(trim((string) $s));
                $s = str_replace([' ', 'á', 'é', 'í', 'ó', 'ú', 'ñ', '#'], ['_', 'a', 'e', 'i', 'o', 'u', 'n', 'num'], $s);

                return $s;
            };

            $map = [];
            if ($header) {
                foreach ($header as $i => $h) {
                    $map[$normalize($fixEncoding($h))] = $i;
                }
            }

            $getVal = function ($row, $keys) use ($map) {
                foreach ($keys as $k) {
                    if (isset($map[$k]) && isset($row[$map[$k]])) {
                        return trim($row[$map[$k]]);
                    }
                }

                return null;
            };

            $lineNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;

                try {
                    $numero = $getVal($row, ['numero_de_cliente', 'numero_servicio', 'numero', 'num_cliente']);
                    $nombre = $getVal($row, ['nombre', 'nombre_cliente', 'cliente']);
                    $telefono = $getVal($row, ['numero_de_telefono', 'numero_telefonico', 'telefono', 'tel', 'celular']);
                    $megas = $getVal($row, ['megas', 'mbps', 'velocidad']);
                    $tarifa = $getVal($row, ['tarifa', 'costo', 'paquete', 'mensualidad']);
                    $estado = $getVal($row, ['estado', 'estatus']);
                    $descripcionAdeudo = $getVal($row, ['descripcion', 'observaciones', 'nota']);
                    $montoAdeudo = $getVal($row, ['cantidad', 'monto_adeudo', 'adeudo']);
                    $totalAPagar = $getVal($row, ['total_a_pagar', 'total_pagar', 'total']);

                    if (! $numero) {
                        $numero = trim($row[0] ?? '');
                    }
                    if (! $nombre) {
                        $nombre = trim($row[1] ?? '');
                    }
                    if (! $telefono) {
                        $telefono = trim($row[2] ?? '');
                    }
                    if (! $megas) {
                        $megas = trim($row[3] ?? '');
                    }
                    if (! $tarifa) {
                        $tarifa = trim($row[4] ?? '');
                    }
                    if (! $descripcionAdeudo) {
                        $descripcionAdeudo = trim($row[5] ?? '');
                    }
                    if (! $montoAdeudo) {
                        $montoAdeudo = trim($row[6] ?? '');
                    }
                    if (! $totalAPagar) {
                        $totalAPagar = trim($row[7] ?? '');
                    }
                    if (! $estado) {
                        $estado = trim($row[10] ?? '');
                    }

                    if (empty($numero) || ! is_numeric($numero)) {
                        $report['skipped']++;
                        $report['skipped_details'][] = "Línea $lineNumber: Número de cliente inválido o vacío ('$numero')";

                        continue;
                    }

                    $nombre = trim((string) $nombre);
                    if ($nombre === '') {
                        $report['skipped']++;
                        $report['skipped_details'][] = "Línea $lineNumber: Nombre de cliente vacío para el número '$numero'";

                        continue;
                    }

                    $usuario = Usuario::where('numero_servicio', $numero)->first();
                    $updateData = [];
                    $updateData['nombre_cliente'] = $nombre;
                    if ($telefono) {
                        // Limitar teléfono a 20 caracteres para evitar SQL error
                        $updateData['telefono'] = substr($telefono, 0, 20);
                    }
                    if ($megas && is_numeric($megas)) {
                        $updateData['megas'] = (int) $megas;
                    }
                    if ($tarifa) {
                        $t = str_replace(['$', ' ', ','], ['', '', ''], $tarifa);
                        if (is_numeric($t)) {
                            $updateData['tarifa'] = (float) $t;
                        }
                    }

                    if ($descripcionAdeudo !== null) {
                        $updateData['adeudo_descripcion'] = $descripcionAdeudo ?: null;
                    }
                    if ($montoAdeudo !== null && $montoAdeudo !== '') {
                        $ma = str_replace(['$', ' ', ','], ['', '', ''], $montoAdeudo);
                        if (is_numeric($ma)) {
                            $updateData['adeudo_monto'] = (float) $ma;
                            // No borrar adeudo_descripcion aquí; el bloque totalAPagar lo maneja.
                        } else {
                            $updateData['adeudo_monto'] = 0;
                        }
                    }

                    // SOBREESCRITURA TOTAL: Si hay un "Total a pagar" en el Excel, lo usamos para calcular el adeudo manual real
                    // Ejemplo: Tarifa $300, Total a pagar $350 -> Adeudo manual $50
                    if ($totalAPagar !== null) {
                        $tp = str_replace(['$', ' ', ','], ['', '', ''], $totalAPagar);
                        if (is_numeric($tp)) {
                            $tp = (float) $tp;
                            $t = (float) ($updateData['tarifa'] ?? ($usuario ? $usuario->tarifa : 0));

                            $nuevoAdeudoManual = max(0, $tp - $t);
                            $updateData['adeudo_monto'] = $nuevoAdeudoManual;

                            if ($tp == 0 && $t > 0) {
                                // Cubierto este mes: pagó por transferencia, baja temporal $0, etc.
                                $updateData['proximo_pago'] = now()->addMonthNoOverflow()->format('Y-m');
                            } elseif ($tp > 0 && $tp < $t) {
                                // Tarifa reducida este mes (baja temporal, convenio, descuento).
                                $updateData['proximo_pago'] = now()->addMonthNoOverflow()->format('Y-m');
                                $updateData['proximo_pago_monto'] = $tp;
                                // Guardar el monto reducido como adeudo manual para que el cobrador lo vea.
                                $updateData['adeudo_monto'] = $tp;
                                // Restaurar descripción del CSV (puede haberse borrado en pasos anteriores).
                                if (!empty($descripcionAdeudo)) {
                                    $updateData['adeudo_descripcion'] = $descripcionAdeudo;
                                }
                            } elseif ($tp == $t) {
                                // Pago exacto a la tarifa normal, sin nota especial.
                                $updateData['adeudo_descripcion'] = null;
                            }
                            // Si $tp > $t el cliente tiene deuda; la descripción viene del bloque anterior.
                        }
                    }

                    if ($estado) {
                        $est = strtoupper($estado);
                        if ($est === 'SI' || $est === 'PAGADO' || $est === 'ACTIVADO') {
                            $updateData['estatus_servicio_id'] = 1;
                            $updateData['estado_id'] = 1;
                        } elseif ($est === 'NO' || $est === 'PENDIENTE' || $est === 'SUSPENDIDO') {
                            $updateData['estatus_servicio_id'] = 4;
                        }
                    }

                    if ($usuario) {
                        if (Schema::hasColumn('usuarios', 'proximo_pago')) {
                            // Solo limpiar proximo_pago si no fue asignado por el bloque totalAPagar
                            // (clientes con total=0 necesitan proximo_pago para indicar mes cubierto)
                            if (!array_key_exists('proximo_pago', $updateData)) {
                                $updateData['proximo_pago'] = null;
                            }
                        }
                        if (Schema::hasColumn('usuarios', 'proximo_pago_monto')) {
                            // Solo limpiar si no fue asignado por el bloque totalAPagar
                            if (!array_key_exists('proximo_pago_monto', $updateData)) {
                                $updateData['proximo_pago_monto'] = null;
                            }
                        }
                        
                        $usuario->update($updateData);
                        $report['updated']++;
                    } else {
                        $updateData['numero_servicio'] = $numero;
                        if (! isset($updateData['domicilio'])) {
                            $updateData['domicilio'] = '-';
                        }
                        Usuario::create($updateData);
                        $report['created']++;
                    }
                } catch (\Throwable $e) {
                    $msg = $e->getMessage();
                    // Limpiar mensajes SQL comunes
                    if (str_contains($msg, 'Data too long for column \'telefono\'')) {
                        $msg = 'El número telefónico es demasiado largo (máx 20 caracteres).';
                    } elseif (str_contains($msg, 'Data too long for column \'nombre_cliente\'')) {
                        $msg = 'El nombre del cliente es demasiado largo.';
                    } elseif (str_contains($msg, 'doesn\'t have a default value')) {
                        $col = explode("'", $msg)[1] ?? 'desconocida';
                        $msg = "Falta el campo obligatorio: $col";
                    }

                    $errorInfo = [
                        'type' => get_class($e),
                        'line' => $e->getLine(),
                        'file' => $e->getFile(),
                        'name' => $e->getMessage(),
                        'stack' => $e->getTraceAsString(),
                        'variables' => [
                            'lineNumber' => $lineNumber,
                            'numero_servicio' => $numero ?? 'N/A',
                            'nombre_cliente' => $nombre ?? 'N/A',
                            'row_data' => $row,
                        ],
                    ];
                    $this->logStructuredError("Error procesando línea $lineNumber (Cliente $numero)", 'error', $errorInfo);
                    $report['errors'][] = "Línea $lineNumber (Cliente $numero): ".$msg;
                }
            }
            fclose($handle);
        } catch (\Throwable $e) {
            $errorInfo = [
                'type' => get_class($e),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'name' => $e->getMessage(),
                'stack' => $e->getTraceAsString(),
            ];
            $this->logStructuredError('Error general en importación de cartera', 'error', $errorInfo);
            $report['errors'][] = 'Error general: '.$e->getMessage();
        }

        return back()->with('import_report', $report);
    }

    public function usuarios(Request $request)
    {
        $query = \App\Models\User::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $usuarios = $query->orderBy('name')->paginate(50)->withQueryString();
        $roles = self::USER_ROLES;

        return view('admin.usuarios', compact('usuarios', 'roles'));
    }

    public function usuariosStore(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'max:255', 'unique:users,email'], // con o sin @
            'role' => ['nullable', 'string', \Illuminate\Validation\Rule::in(self::USER_ROLES)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        \App\Models\User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'] ?? null,
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'password_plain' => $validated['password'],
        ]);

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function usuariosUpdate(Request $request, \App\Models\User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)], // con o sin @
            'role' => ['nullable', 'string', \Illuminate\Validation\Rule::in(self::USER_ROLES)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $update = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $update['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
            $update['password_plain'] = $validated['password'];
        }

        $user->update($update);

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function usuariosDestroy(\App\Models\User $user)
    {
        $authId = auth()->id();
        if ($authId !== null && (int) $user->id === (int) $authId) {
            return redirect()->route('admin.usuarios.index')->with('error', 'No puedes eliminar tu propio usuario.');
        }

        if ($user->role === 'admin') {
            $admins = \App\Models\User::where('role', 'admin')->count();
            if ($admins <= 1) {
                return redirect()->route('admin.usuarios.index')->with('error', 'No puedes eliminar el último administrador.');
            }
        }

        $user->delete();

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario eliminado correctamente.');
    }
}
