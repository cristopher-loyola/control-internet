<?php

namespace App\Http\Controllers\Pagos;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Cobrador;
use App\Models\Cortador;
use App\Models\Factura;
use App\Models\HistorialUsuario;
use App\Models\Instalacion;
use App\Models\NumeroApartado;
use App\Models\Usuario;
use App\Services\FacturaService;
use App\Services\MorosidadService;
use App\Services\CortesExcelExporter;
use App\Services\PrepayDashboardService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PagosController extends Controller
{
    private function debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes, MorosidadService $morosidadService): bool
    {
        return $morosidadService->debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes);
    }

    public function index()
    {
        return view('pagos.index');
    }

    public function recibos()
    {
        return view('pagos.recibos', [
            'cobradores' => Cobrador::where('activo', true)->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function corte()
    {
        return view('pagos.corte');
    }

    public function clientes(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $dir = trim((string) $request->query('dir', ''));
        $clientes = \App\Models\Usuario::with(['estado', 'estatusServicio'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sq) use ($q) {
                    $sq->where('nombre_cliente', 'like', "%{$q}%")
                        ->orWhere('numero_servicio', 'like', "%{$q}%")
                        // Compara solo dígitos: encuentra "468 105 7565" aunque se guardó "4681057565"
                        ->orBuscarTelefono($q);
                });
            })
            // Filtro por dirección (domicilio, comunidad o zona)
            ->filtroDireccion($dir)
            ->orderBy('numero_servicio', 'asc')
            ->paginate(50)
            ->appends($request->query());

        // Sugerencias para el filtro de dirección
        $direcciones = \App\Models\Usuario::sugerenciasDireccion();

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

        return view('pagos.clientes.index', compact('clientes', 'direcciones'));
    }

    public function clientesEditStore(Request $request)
    {
        $request->validate([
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
        ], [], [
            'numero_servicio' => 'número de cliente',
            'nombre_cliente' => 'nombre',
        ]);

        $textOrDash = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : trim((string) $v);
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

        // Asignar megas automáticamente
        $megasAsignados = null;
        if ($request->filled('tarifa') && $request->filled('tecnologia')) {
            $costo = (int) round((float) $request->tarifa);
            $tec = strtoupper($request->tecnologia);
            $matrix = [
                300 => ['FOD' => 30, 'FOI' => 20, 'INA' => 12],
                400 => ['FOD' => 50, 'FOI' => 30, 'INA' => 20],
                500 => ['FOD' => 70, 'FOI' => 40, 'INA' => 30],
                600 => ['FOD' => 100, 'FOI' => 50, 'INA' => 40],
            ];
            if (isset($matrix[$costo][$tec])) {
                $megasAsignados = $matrix[$costo][$tec];
            }
        }

        $usuario = Usuario::findOrFail($request->id);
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

        return redirect()->route('pagos.clientes.index')->with('status', 'cliente-actualizado');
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

        return view('pagos.clientes.show', compact('cliente'));
    }

    public function clientesHistorial($numero)
    {
        $numero = (int) $numero;
        $historial = \App\Models\HistorialUsuario::with(['estado', 'estatusServicio'])
            ->where('numero_servicio', $numero)
            ->orderByDesc('captured_at')
            ->get();
        $actual = Usuario::with(['estado', 'estatusServicio'])->where('numero_servicio', $numero)->first();

        return view('pagos.clientes.historial', compact('numero', 'historial', 'actual'));
    }

    public function clientesHistorialBuscar(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('pagos.clientes.index');
        }

        if (ctype_digit($q)) {
            return redirect()->route('pagos.clientes.historial', ['numero' => (int) $q]);
        }

        $clientes = Usuario::where('nombre_cliente', 'like', '%'.$q.'%')
            ->orderBy('nombre_cliente')
            ->get(['id', 'numero_servicio', 'nombre_cliente', 'telefono']);

        return view('pagos.clientes.index', compact('clientes'));
    }

    public function clientesCargoExtra(Request $request, int $id)
    {
        $request->validate([
            'monto'       => ['required', 'numeric', 'min:0'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $usuario = \App\Models\Usuario::findOrFail($id);
        $usuario->adeudo_monto       = round((float) $request->input('monto'), 2);
        $usuario->adeudo_descripcion = $request->input('monto') > 0 ? ($request->input('descripcion') ?: null) : null;
        $usuario->save();

        return response()->json(['ok' => true, 'monto' => $usuario->adeudo_monto, 'descripcion' => $usuario->adeudo_descripcion]);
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

        return redirect()->route('pagos.clientes.index')->with('status', 'cliente-eliminado');
    }

    public function prepaySettings(Request $request)
    {
        $rows = \App\Models\PrepaySetting::all()->pluck('enabled', 'paquete')->toArray();
        $defaults = [300 => true, 400 => true, 500 => true, 600 => true];
        $enabled = array_merge($defaults, $rows);
        $matrix = [
            6 => ['percent' => 10, 'totals' => [300 => 1620, 400 => 2160, 500 => 2700, 600 => 3240]],
            7 => ['percent' => 11, 'totals' => [300 => 1869, 400 => 2492, 500 => 3115, 600 => 3738]],
            8 => ['percent' => 12, 'totals' => [300 => 2112, 400 => 2816, 500 => 3520, 600 => 4224]],
            9 => ['percent' => 13, 'totals' => [300 => 2349, 400 => 3132, 500 => 3915, 600 => 4698]],
            10 => ['percent' => 14, 'totals' => [300 => 2580, 400 => 3440, 500 => 4300, 600 => 5160]],
            11 => ['percent' => 15, 'totals' => [300 => 2805, 400 => 3740, 500 => 4675, 600 => 5610]],
            12 => ['percent' => 16, 'totals' => [300 => 3024, 400 => 4032, 500 => 5040, 600 => 6048]],
        ];

        return response()->json(['ok' => true, 'enabled' => $enabled, 'matrix' => $matrix]);
    }

    public function recibosPagoAnterior(Request $request)
    {
        $numero = (string) $request->query('numero');
        $excludeId = $request->query('exclude_id');

        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }

        $f = Factura::where('numero_servicio', $numero)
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

    public function recibosLayoutGet()
    {
        $setting = AppSetting::find('receipt_layout');

        return response()->json([
            'ok' => true,
            'layout' => $setting ? $setting->value : null,
        ]);
    }

    public function recibosDeuda(Request $request, MorosidadService $service)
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

    public function recibosLookup(Request $request)
    {
        $numero = (string) $request->query('numero');
        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }
        $u = Usuario::with(['estado', 'estatusServicio'])->where('numero_servicio', $numero)->first();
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

    public function recibosFacturaStore(Request $request, FacturaService $facturaService)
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

    public function recibosPrepayStatus(Request $request)
    {
        $numero = (string) $request->query('numero');
        if ($numero === '' || ! ctype_digit($numero)) {
            return response()->json(['ok' => false, 'message' => 'Número inválido'], 422);
        }
        $row = Factura::whereNull('deleted_at')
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

    public function recibosFacturasIndex(Request $request)
    {
        $limit = (int) $request->query('limit', 50);
        $rows = Factura::orderByDesc('id')->limit($limit)->get([
            'id', 'reference_number', 'numero_servicio', 'total', 'created_at',
        ]);

        return response()->json(['ok' => true, 'data' => $rows]);
    }

    public function recibosFacturaShow(int $id)
    {
        $f = Factura::findOrFail($id);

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

    public function recibosFacturaByFolio(int $ref)
    {
        $f = Factura::where('reference_number', $ref)->first();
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

    public function recibosHistorial(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $cliente = trim((string) $request->query('cliente', ''));
        $perPage = 50;
        $query = Factura::withTrashed()->orderByDesc('id');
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
            ];
        });

        return view('pagos.recibos_historial', [
            'rows' => $rows,
            'paginator' => $paginator,
            'from' => $from,
            'to' => $to,
            'cliente' => $cliente,
        ]);
    }

    public function recibosHistorialExport(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        $from = $request->query('from');
        $to = $request->query('to');
        $cliente = trim((string) $request->query('cliente', ''));
        $query = Factura::withTrashed()->orderByDesc('id');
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
                // Fila TOTAL (recaudado)
                fputcsv($out, ['', 'TOTAL', number_format((float) $totalRecaudado, 2, '.', ''), '', '', '', '', '']);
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
                echo '<tfoot><tr class="total-row">';
                echo '<td class="text"></td><td class="text">TOTAL</td>';
                echo '<td class="money">'.htmlspecialchars(number_format((float) $totalRecaudado, 2, '.', '')).'</td>';
                echo '<td colspan="5"></td>';
                echo '</tr></tfoot>';
                echo '</table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        return view('pagos.recibos_historial_pdf', [
            'items' => $items,
            'from' => $from,
            'to' => $to,
            'cliente' => $cliente,
            'reasons' => $reasons,
            'total' => $totalRecaudado,
        ]);
    }

    public function recibosFacturaCancel(Request $request, int $id, MorosidadService $morosidadService)
    {
        $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $f = Factura::withTrashed()->findOrFail($id);
        if ($f->deleted_at) {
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
            $updateUsuario['adeudo_monto']       = (float)$payload['adeudo_monto_previo'];
            $updateUsuario['adeudo_descripcion'] = $payload['adeudo_descripcion_previa'] ?? null;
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

        return back()->with('status', 'Recibo cancelado correctamente.');
    }

    public function recibosFacturaUpdateMetodo(\Illuminate\Http\Request $request, int $id)
    {
        $request->validate([
            'metodo' => ['required', 'string', 'in:Efectivo,Tarjeta de Crédito,Depósito,Cheque'],
        ]);

        $f = Factura::findOrFail($id);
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
            'entity_type' => Factura::class,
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

    public function create()
    {
        return view('admin.clientes.create');
    }

    public function store(Request $request)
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
                $megasAsignados = \App\Services\MegasAssigner::assign($request->tarifa, $request->tecnologia);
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

        return redirect()->route('pagos.clientes.index')->with('status', 'cliente-creado');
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

    public function show(int $id)
    {
        return response('Pagos show '.$id);
    }

    public function edit(int $id)
    {
        return response('Pagos edit '.$id);
    }

    public function update(Request $request, int $id)
    {
        return response('Pagos update '.$id);
    }

    public function destroy(int $id)
    {
        return response('Pagos destroy '.$id);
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
                    $telefono = $getVal($row, ['numero_telefonico', 'telefono', 'tel', 'celular']);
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
                        } else {
                            $updateData['adeudo_monto'] = 0;
                        }
                        // No borrar adeudo_descripcion aquí; el bloque totalAPagar lo maneja.
                    }

                    // SOBREESCRITURA TOTAL: columna "total a pagar" es la verdad absoluta.
                    if ($totalAPagar !== null) {
                        $tp = str_replace(['$', ' ', ','], ['', '', ''], $totalAPagar);
                        if (is_numeric($tp)) {
                            $tp = (float) $tp;
                            $t = (float) ($updateData['tarifa'] ?? ($usuario ? $usuario->tarifa : 0));

                            $updateData['adeudo_monto'] = max(0, $tp - $t);

                            if ($tp == 0 && $t > 0) {
                                // Cubierto este mes: pagó por transferencia, baja temporal $0, etc.
                                $updateData['proximo_pago'] = now()->addMonthNoOverflow()->format('Y-m');
                            } elseif ($tp > 0 && $tp < $t) {
                                // Tarifa reducida este mes (baja temporal, convenio, descuento).
                                $updateData['proximo_pago'] = now()->addMonthNoOverflow()->format('Y-m');
                                $updateData['proximo_pago_monto'] = $tp;
                                // Restaurar descripción del CSV (puede haberse borrado en pasos anteriores).
                                if (!empty($descripcionAdeudo)) {
                                    $updateData['adeudo_descripcion'] = $descripcionAdeudo;
                                }
                            } elseif ($tp == $t) {
                                // Pago exacto a la tarifa normal, sin nota especial.
                                $updateData['adeudo_descripcion'] = null;
                            }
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
                        // Solo limpiar proximo_pago si el bloque totalAPagar no lo asignó ya
                        if (!array_key_exists('proximo_pago', $updateData)) {
                            $updateData['proximo_pago'] = null;
                        }
                        // Solo limpiar proximo_pago_monto si el bloque totalAPagar no lo asignó ya
                        if (!array_key_exists('proximo_pago_monto', $updateData)) {
                            $updateData['proximo_pago_monto'] = null;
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

    /**
     * Exportar a PDF los usuarios que NO están en verde (solo por cortar)
     */
    public function exportCortesPdf(Request $request, MorosidadService $morosidadService)
    {
        $q = trim((string) $request->query('q', ''));
        $zona = $request->query('zona');
        $estado = $request->query('estado');

        $mesActual = now()->format('Y-m');
        $diaDelMes = now()->day;

        $usuarios = Usuario::with('cortador')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sq) use ($q) {
                    $sq->where('numero_servicio', 'like', "%{$q}%")
                        ->orWhere('nombre_cliente', 'like', "%{$q}%")
                        ->orWhere('zona', 'like', "%{$q}%");
                });
            })
            ->when($zona, function ($query) use ($zona) {
                $query->where('zona', $zona);
            })
            ->when($estado, function ($query) use ($estado) {
                $query->where('estado_corte', $estado);
            })
            ->orderBy('numero_servicio', 'asc')
            ->get();

        // Calcular adeudo y filtrar solo los NO verdes (por cortar)
        $usuariosPorCortar = $usuarios->filter(function ($usuario) use ($morosidadService, $diaDelMes, $mesActual) {
            $adeudo = $morosidadService->calcularAdeudoUsuario((string)$usuario->numero_servicio);
            return $this->debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes, $morosidadService);
        });

        $cortadores = Cortador::orderBy('nombre')->get();
        $titulo = 'USUARIOS POR CORTAR - ' . now()->locale('es')->monthName . ' ' . now()->year;

        $html = view('admin.cortes_pdf', compact('usuariosPorCortar', 'cortadores', 'titulo'))->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->stream('usuarios-por-cortar-' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Exportar a CSV (Excel) los usuarios que NO están en verde (solo por cortar)
     */
    public function exportCortesCsv(Request $request, MorosidadService $morosidadService)
    {
        $q = trim((string) $request->query('q', ''));
        $zona = $request->query('zona');
        $estado = $request->query('estado');

        $mesActual = now()->format('Y-m');
        $diaDelMes = now()->day;
        $mesAnterior = now()->subMonthNoOverflow()->format('Y-m');

        $usuarios = Usuario::with('cortador')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sq) use ($q) {
                    $sq->where('numero_servicio', 'like', "%{$q}%")
                        ->orWhere('nombre_cliente', 'like', "%{$q}%")
                        ->orWhere('zona', 'like', "%{$q}%");
                });
            })
            ->when($zona, function ($query) use ($zona) {
                $query->where('zona', $zona);
            })
            ->when($estado, function ($query) use ($estado) {
                $query->where('estado_corte', $estado);
            })
            ->orderBy('numero_servicio', 'asc')
            ->get();

        // Calcular adeudo y filtrar solo los NO verdes (por cortar)
        $usuariosPorCortar = $usuarios->filter(function ($usuario) use ($morosidadService, $diaDelMes, $mesActual, $mesAnterior) {
            $adeudo = $morosidadService->calcularAdeudoUsuario((string)$usuario->numero_servicio);
            $usuario->resaltar_adeudo_corte = ($adeudo['desde_periodo'] ?? $mesActual) < $mesAnterior;
            return $this->debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes, $morosidadService);
        });

        return app(CortesExcelExporter::class)->download($usuariosPorCortar);
    }
}
