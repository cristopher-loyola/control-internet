<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CargoMora;
use App\Models\CorteCaja;
use App\Models\Factura;
use App\Models\Inventario;
use App\Models\PrepaySetting;
use App\Models\Usuario;
use App\Services\LocationPaymentsService;
use App\Services\PrepayDashboardService;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Parsea un periodo "YYYY-MM" al primer día de ese mes.
     * OJO: Carbon::createFromFormat('Y-m', ...) sin día toma el día actual
     * como default, y se desborda al mes siguiente si hoy es un día que no
     * existe en el mes destino (ej. día 31 en un mes de 30 días).
     */
    private function periodoStart(string $periodo): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $periodo . '-01')->startOfMonth();
    }

    public function corteView()
    {
        return view('admin.corte');
    }

    public function canceladosIndex(Request $request)
    {
        $cancelNames = ['Cancelado', 'Baja', 'Eliminado', 'Inactivo'];
        $usuarios = Usuario::with(['estado', 'estatusServicio'])
            ->whereHas('estatusServicio', function ($q) use ($cancelNames) {
                $q->whereIn('nombre', $cancelNames);
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(50, ['*'], 'usuarios_page');

        // Obtener motivo de cancelación y si entregó equipo desde la última
        // factura de cancelación de cada usuario
        $numeros = $usuarios->pluck('numero_servicio')->filter()->values();
        $cancelacionPorNumero = \App\Models\Factura::whereIn('numero_servicio', $numeros)
            ->whereNotNull('payload')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('numero_servicio')
            ->map(function ($facturas) {
                foreach ($facturas as $f) {
                    $payload = is_array($f->payload) ? $f->payload : [];
                    if (($payload['otro'] ?? null) === 'cancelacion' || !empty($payload['cancelacion_motivo'])) {
                        return [
                            'motivo' => $payload['cancelacion_motivo'] ?? null,
                            // null = factura anterior a este campo (no se sabe)
                            'equipo' => $payload['cancelacion_equipo'] ?? null,
                        ];
                    }
                }
                return null;
            });
        // El equipo va en su propia columna: quitar "Se entregó equipo" del motivo
        $motivosPorNumero = $cancelacionPorNumero->map(function ($c) {
            $m = trim(preg_replace('/^Se entregó equipo(\s*-\s*)?/iu', '', (string) ($c['motivo'] ?? '')));
            return $m !== '' ? $m : null;
        });
        $equipoPorNumero = $cancelacionPorNumero->map(fn ($c) => $c['equipo'] ?? null);

        $estados = \App\Models\Estado::query()
            ->whereIn('id', [1, 2])
            ->get();

        // Historial de todas las cancelaciones (desde el historial de usuarios)
        $canceladoEstatusId = \App\Models\EstatusServicio::where('nombre', 'Cancelado')->value('id') ?: 3;
        $historial = \App\Models\HistorialUsuario::with(['estado', 'estatusServicio'])
            ->where(function($q) use ($canceladoEstatusId) {
                $q->where('estatus_servicio_id', $canceladoEstatusId)
                  ->orWhere('accion', 'delete');
            })
            ->orderBy('captured_at', 'desc')
            ->paginate(50, ['*'], 'historial_page');

        return view('admin.usuarios_cancelados', compact('usuarios', 'estados', 'historial', 'motivosPorNumero', 'equipoPorNumero'));
    }

    public function prepaySettings(Request $request)
    {
        $rows = PrepaySetting::all()->pluck('enabled', 'paquete')->toArray();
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

    public function desactivadosIndex(Request $request)
    {
        $downNames = ['Desactivado', 'Inactivo', 'Suspendido'];
        $usuarios = Usuario::with(['estado', 'estatusServicio'])
            ->whereHas('estado', function ($q) use ($downNames) {
                $q->whereIn('nombre', $downNames);
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(50);

        return view('admin.usuarios_desactivados', compact('usuarios'));
    }

    public function activosPagadosIndex(Request $request)
    {
        $estadoActivos = ['Activado', 'Activo'];
        $estatusPagado = ['Pagado'];
        $buscar = trim($request->input('buscar', ''));

        $usuarios = Usuario::with(['estado', 'estatusServicio'])
            ->addSelect([
                'ultimo_periodo' => \App\Models\Factura::select('periodo')
                    ->whereColumn('numero_servicio', 'usuarios.numero_servicio')
                    ->whereNull('deleted_at')
                    ->latest('id')
                    ->limit(1),
            ])
            ->whereHas('estado', function ($q) use ($estadoActivos) {
                $q->whereIn('nombre', $estadoActivos);
            })
            ->whereHas('estatusServicio', function ($q) use ($estatusPagado) {
                $q->whereIn('nombre', $estatusPagado);
            })
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where('numero_servicio', 'like', '%' . $buscar . '%');
            })
            ->orderBy('numero_servicio', 'asc')
            ->paginate(50)
            ->withQueryString();

        return view('admin.usuarios_activos_pagados', compact('usuarios', 'buscar'));
    }

    public function bajaTemporalIndex(Request $request)
    {
        $bajaId = (int) (\App\Models\EstatusServicio::whereRaw('LOWER(nombre) = ?', ['baja temporal'])->value('id') ?: 0);

        $usuarios = Usuario::with(['estado', 'estatusServicio'])
            ->when($bajaId > 0, function ($q) use ($bajaId) {
                $q->where(function ($q) use ($bajaId) {
                    $q->where('estatus_servicio_id', $bajaId)
                        ->orWhereIn('numero_servicio', Factura::select('numero_servicio')
                            ->where('payload->otro', 'baja_temporal')
                            ->where('payload->baja_temporal_programada', true));
                });
            }, function ($q) {
                $q->whereRaw('1 = 0');
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(50);

        $numeros = $usuarios->getCollection()->pluck('numero_servicio')->filter()->map(fn ($n) => (string) $n)->values()->all();
        $hastaMap = [];
        $desdeMap = [];
        if (! empty($numeros)) {
            $facturas = Factura::whereNull('deleted_at')
                ->whereIn('numero_servicio', $numeros)
                ->orderByDesc('id')
                ->get(['id', 'numero_servicio', 'payload', 'created_at']);
            foreach ($facturas as $f) {
                $num = (string) ($f->numero_servicio ?? '');
                if ($num === '' || isset($hastaMap[$num])) {
                    continue;
                }
                $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                if (! is_array($payload) || ($payload['otro'] ?? null) !== 'baja_temporal') {
                    continue;
                }
                $months = (int) ($payload['baja_temporal_months'] ?? 0);
                if ($months <= 0) {
                    $months = 1;
                }
                $from = $f->created_at ? Carbon::parse($f->created_at) : null;
                $hasta = $payload['baja_temporal_hasta'] ?? ($from ? $from->copy()->addMonths($months)->toDateString() : null);
                $hastaMap[$num] = $hasta;
                $desdeMap[$num] = $payload['baja_temporal_desde'] ?? null;
            }
        }

        $usuarios->getCollection()->transform(function ($u) use ($hastaMap, $desdeMap) {
            $num = (string) ($u->numero_servicio ?? '');
            $u->baja_temporal_hasta = $hastaMap[$num] ?? null;
            $u->baja_temporal_desde = $desdeMap[$num] ?? null;

            return $u;
        });

        $estados = \App\Models\Estado::all();

        return view('admin.usuarios_baja_temporal', compact('usuarios', 'estados'));
    }

    public function updateEstado(Request $request, $id)
    {
        $request->validate([
            'estado_id' => 'required|exists:estados,id',
        ]);

        $usuario = Usuario::findOrFail($id);
        $usuario->update([
            'estado_id' => $request->estado_id,
        ]);

        return response()->json(['ok' => true]);
    }

    public function morososIndex(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));
        $search = $request->query('search');
        $onlyRecargo = (bool) $request->boolean('only_recargo', false);
        $data = $this->computeMorosos($month);
        $items = collect($data['items']);

        if ($search) {
            $search = strtolower($search);
            $items = $items->filter(function ($r) use ($search) {
                return str_contains(strtolower((string) ($r['numero'] ?? '')), $search) ||
                       str_contains(strtolower((string) ($r['nombre'] ?? '')), $search);
            });
        }

        if ($onlyRecargo) {
            $items = $items->filter(fn ($r) => ($r['recargo'] ?? 0) > 0);
        }
        // Ordenar por número de cliente ascendente
        $items = $items->sortBy(fn ($r) => (int) ($r['numero'] ?? 0))->values();

        // Check if request accepts JSON
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'items' => $items,
                'count' => $items->count(),
                'month' => $month,
            ]);
        }

        // Paginación manual de la colección
        $perPage = 50;
        $page = Paginator::resolveCurrentPage() ?: 1;
        $pagedItems = $items->forPage($page, $perPage);
        $paginatedItems = new LengthAwarePaginator(
            $pagedItems,
            $items->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('admin.usuarios_morosos', [
            'items' => $paginatedItems,
            'month' => $month,
            'onlyRecargo' => $onlyRecargo,
        ]);
    }

    public function morososExport(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'excel'));
        $month = $request->query('month', now()->format('Y-m'));
        $search = $request->query('search');
        $onlyRecargo = (bool) $request->boolean('only_recargo', false);
        $data = $this->computeMorosos($month);
        $items = collect($data['items']);

        if ($search) {
            $search = strtolower($search);
            $items = $items->filter(function ($r) use ($search) {
                return str_contains(strtolower((string) ($r['numero'] ?? '')), $search) ||
                       str_contains(strtolower((string) ($r['nombre'] ?? '')), $search);
            });
        }

        if ($onlyRecargo) {
            $items = $items->filter(fn ($r) => ($r['recargo'] ?? 0) > 0);
        }
        $title = 'Morosidad del mes '.$month;
        $fileBase = 'morosidad-'.$month.($onlyRecargo ? '-solo_recargo' : '');
        $rows = $items->map(function ($r) {
            return [
                $r['numero'],
                $r['nombre'],
                number_format((float) $r['mensualidad'], 2, '.', ''),
                number_format((float) $r['recargo'], 2, '.', ''),
                number_format((float) $r['pendiente'], 2, '.', ''),
                $r['vencimiento'],
                $r['dias_retraso'],
                $r['meses_adeudo'],
                $r['desde_periodo'],
            ];
        })->all();
        $total = $items->sum('pendiente');
        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$fileBase.'.csv"',
            ];
            $callback = function () use ($rows, $title, $total) {
                echo "\xEF\xBB\xBF";
                $out = fopen('php://output', 'w');
                fputcsv($out, [$title]);
                fputcsv($out, ['Número', 'Nombre', 'Mensualidad', 'Recargo', 'Pendiente', 'Vencimiento', 'Días retraso', 'Meses adeudo', 'Desde periodo']);
                foreach ($rows as $r) {
                    fputcsv($out, $r);
                }
                fputcsv($out, ['', '', '', '', number_format((float) $total, 2, '.', ''), 'TOTAL', '', '', '']);
                fclose($out);
            };

            return response()->stream($callback, 200, $headers);
        }
        if (in_array($format, ['excel', 'xls', 'xlsx'], true)) {
            $headers = [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$fileBase.'.xls"',
            ];
            $callback = function () use ($rows, $title, $total) {
                echo "\xEF\xBB\xBF";
                echo '<html><head><meta charset="utf-8"><style>
                table{ border-collapse:collapse; width:100%; }
                th,td{ border:1px solid #444; padding:6px 8px; font-family:Arial, Helvetica, sans-serif; font-size:11pt; }
                thead th{ background:#16a34a; color:#fff; }
                .money{ mso-number-format:"\\$#,##0.00"; text-align:right; }
                .total-row td{ background:#0f766e; color:#fff; font-weight:700; }
                </style></head><body>';
                echo '<h3>'.htmlspecialchars($title).'</h3>';
                echo '<table><thead><tr><th>Número</th><th>Nombre</th><th>Mensualidad</th><th>Recargo</th><th>Pendiente</th><th>Vencimiento</th><th>Días retraso</th><th>Meses adeudo</th><th>Desde periodo</th></tr></thead><tbody>';
                foreach ($rows as $r) {
                    echo '<tr>';
                    echo '<td>'.htmlspecialchars($r[0]).'</td>';
                    echo '<td>'.htmlspecialchars($r[1]).'</td>';
                    echo '<td class="money">'.htmlspecialchars($r[2]).'</td>';
                    echo '<td class="money">'.htmlspecialchars($r[3]).'</td>';
                    echo '<td class="money">'.htmlspecialchars($r[4]).'</td>';
                    echo '<td>'.htmlspecialchars($r[5]).'</td>';
                    echo '<td>'.htmlspecialchars($r[6]).'</td>';
                    echo '<td>'.htmlspecialchars($r[7]).'</td>';
                    echo '<td>'.htmlspecialchars($r[8]).'</td>';
                    echo '</tr>';
                }
                echo '</tbody><tfoot><tr class="total-row"><td colspan="4"></td><td class="money">'.htmlspecialchars(number_format((float) $total, 2, '.', '')).'</td><td colspan="4">TOTAL</td></tr></tfoot></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileBase.'.pdf"',
        ];
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
        body{ font-family:DejaVu Sans, Arial, Helvetica, sans-serif; font-size:12px; }
        h3{ margin:0 0 12px 0; }
        table{ border-collapse:collapse; width:100%; }
        th,td{ border:1px solid #444; padding:6px 8px; }
        thead th{ background:#16a34a; color:#fff; }
        td.money{ text-align:right; }
        tfoot td{ background:#0f766e; color:#fff; font-weight:bold; }</style></head><body>';
        $html .= '<h3>'.htmlspecialchars($title).'</h3>';
        $html .= '<table><thead><tr><th>Número</th><th>Nombre</th><th>Mensualidad</th><th>Recargo</th><th>Pendiente</th><th>Vencimiento</th><th>Días</th><th>Meses</th><th>Desde</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr><td>'.htmlspecialchars($r[0]).'</td><td>'.htmlspecialchars($r[1]).'</td><td class="money">$'.htmlspecialchars($r[2]).'</td><td class="money">$'.htmlspecialchars($r[3]).'</td><td class="money">$'.htmlspecialchars($r[4]).'</td><td>'.htmlspecialchars($r[5]).'</td><td>'.htmlspecialchars($r[6]).'</td><td>'.htmlspecialchars($r[7]).'</td><td>'.htmlspecialchars($r[8]).'</td></tr>';
        }
        $html .= '</tbody><tfoot><tr><td colspan="4"></td><td class="money">$'.htmlspecialchars(number_format((float) $total, 2, '.', '')).'</td><td colspan="4">TOTAL</td></tr></tfoot></table></body></html>';
        $dompdf = new Dompdf(['isRemoteEnabled' => true]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, $headers);
    }

    public function prepayClientsIndex(Request $request)
    {
        $q = PrepayDashboardService::parseQuery($request->query('q'));
        $perPage = 50;

        $base = Factura::query()
            ->whereNull('deleted_at')
            ->where(function ($qb) {
                $qb->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            });
        if ($q && $q['type'] === 'numero') {
            $base->where('numero_servicio', $q['value']);
        } elseif ($q && $q['type'] === 'nombre') {
            $driver = DB::getDriverName();
            $needle = mb_strtolower($q['value']);
            if ($driver === 'mysql') {
                $base->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.nombre'))) LIKE ?", ['%'.$needle.'%']);
            } else {
                $base->whereRaw("LOWER(JSON_EXTRACT(payload, '$.nombre')) LIKE ?", ['%'.$needle.'%']);
            }
        }

        $latest = (clone $base)
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('numero_servicio');

        $facturasQuery = Factura::query()
            ->joinSub($latest, 'latest', function ($join) {
                $join->on('facturas.id', '=', 'latest.id');
            })
            ->select(['facturas.id', 'facturas.numero_servicio', 'facturas.total', 'facturas.payload', 'facturas.created_at']);

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            $vence = "LAST_DAY(DATE_ADD(facturas.created_at, INTERVAL (CAST(JSON_UNQUOTE(JSON_EXTRACT(facturas.payload,'$.prepay_months')) AS UNSIGNED) - IF(JSON_UNQUOTE(JSON_EXTRACT(facturas.payload,'$.prepay_next_month')) = 'true', 0, 1)) MONTH))";
            $facturasQuery->orderByRaw("({$vence} < CURDATE()) asc, {$vence} asc");
        } else {
            $facturasQuery->orderByDesc('facturas.created_at');
        }

        $paginatedItems = $facturasQuery->paginate($perPage)->appends($request->query());
        $now = now();
        $mapped = $paginatedItems->getCollection()->map(function ($f) use ($now) {
            $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $months = (int) (($p['prepay_months'] ?? 0) ?: 0);
            $from = $f->created_at ? Carbon::parse($f->created_at) : null;
            $venceAt = PrepayDashboardService::venceAt($from, $months, ($p['prepay_next_month'] ?? false) === true);
            $estado = PrepayDashboardService::estadoPorVencimiento($venceAt, $now);

            return (object) [
                'numero' => (string) ($f->numero_servicio ?? '—'),
                'nombre' => (string) (($p['nombre'] ?? '—') ?: '—'),
                'meses' => $months,
                'desde' => $from ? $from->format('d/m/Y') : '—',
                'hasta' => $venceAt ? $venceAt->format('d/m/Y') : '—',
                'vence_at' => $venceAt ? $venceAt->toDateString() : null,
                'monto' => (float) ($f->total ?? 0),
                'estado' => $estado['estado'],
                'vencido' => (bool) $estado['vencido'],
                'expira_pronto' => (bool) $estado['expira_pronto'],
                'dias_para_vencer' => $estado['dias_para_vencer'],
            ];
        })->filter(fn ($r) => $r->numero !== '—' && $r->meses > 0 && $r->vence_at !== null)->values();

        if ($driver !== 'mysql') {
            $mapped = $mapped->sortBy(fn ($r) => [$r->vencido ? 1 : 0, $r->vence_at ?? '9999-12-31'])->values();
        }

        $paginatedItems->setCollection($mapped);

        return view('admin.pagos_adelantados', [
            'clients' => $paginatedItems,
        ]);
    }

    public function prepayClientsSearch(Request $request)
    {
        $q = PrepayDashboardService::parseQuery($request->query('q'));
        if (! $q) {
            return response()->json([
                'ok' => false,
                'message' => 'Búsqueda inválida',
            ], 422);
        }

        $base = Factura::query()
            ->whereNull('deleted_at')
            ->where(function ($qb) {
                $qb->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            });
        if ($q['type'] === 'numero') {
            $base->where('numero_servicio', $q['value']);
        } else {
            $driver = DB::getDriverName();
            $needle = mb_strtolower($q['value']);
            if ($driver === 'mysql') {
                $base->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.nombre'))) LIKE ?", ['%'.$needle.'%']);
            } else {
                $base->whereRaw("LOWER(JSON_EXTRACT(payload, '$.nombre')) LIKE ?", ['%'.$needle.'%']);
            }
        }

        $latest = (clone $base)
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('numero_servicio');

        $facturasQuery = Factura::query()
            ->joinSub($latest, 'latest', function ($join) {
                $join->on('facturas.id', '=', 'latest.id');
            })
            ->select(['facturas.id', 'facturas.numero_servicio', 'facturas.total', 'facturas.payload', 'facturas.created_at']);

        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            $vence = "LAST_DAY(DATE_ADD(facturas.created_at, INTERVAL (CAST(JSON_UNQUOTE(JSON_EXTRACT(facturas.payload,'$.prepay_months')) AS UNSIGNED) - IF(JSON_UNQUOTE(JSON_EXTRACT(facturas.payload,'$.prepay_next_month')) = 'true', 0, 1)) MONTH))";
            $facturasQuery->orderByRaw("({$vence} < CURDATE()) asc, {$vence} asc");
        } else {
            $facturasQuery->orderByDesc('facturas.created_at');
        }

        $rows = $facturasQuery->limit(50)->get();
        if ($rows->isEmpty()) {
            return response()->json(['ok' => true, 'data' => [], 'message' => 'Sin resultados']);
        }

        $now = now();
        $data = $rows->map(function ($f) use ($now) {
            $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $months = (int) (($p['prepay_months'] ?? 0) ?: 0);
            $from = $f->created_at ? Carbon::parse($f->created_at) : null;
            $venceAt = PrepayDashboardService::venceAt($from, $months, ($p['prepay_next_month'] ?? false) === true);
            $estado = PrepayDashboardService::estadoPorVencimiento($venceAt, $now);

            return [
                'numero' => (string) ($f->numero_servicio ?? '—'),
                'nombre' => (string) (($p['nombre'] ?? '—') ?: '—'),
                'meses' => $months,
                'desde' => $from ? $from->format('d/m/Y') : '—',
                'hasta' => $venceAt ? $venceAt->format('d/m/Y') : '—',
                'vence_at' => $venceAt ? $venceAt->toDateString() : null,
                'monto' => (float) ($f->total ?? 0),
                'estado' => $estado['estado'],
                'vencido' => (bool) $estado['vencido'],
                'expira_pronto' => (bool) $estado['expira_pronto'],
                'dias_para_vencer' => $estado['dias_para_vencer'],
            ];
        })
            ->filter(fn ($r) => ($r['numero'] ?? '—') !== '—' && ($r['vence_at'] ?? null) !== null && (int) ($r['meses'] ?? 0) > 0)
            ->values()
            ->all();

        if ($driver !== 'mysql') {
            usort($data, fn ($a, $b) => [$a['vencido'] ? 1 : 0, $a['vence_at']] <=> [$b['vencido'] ? 1 : 0, $b['vence_at']]);
        }

        return response()->json(['ok' => true, 'data' => $data]);
    }

    public function metrics(Request $request)
    {
        $request->validate([
            'period' => ['nullable', 'in:day,week,month'],
            'date' => ['nullable', 'date'],
        ]);
        $period = $request->query('period', 'day');
        $date = $request->query('date') ? Carbon::parse($request->query('date')) : now();
        $range = $this->dateRange($period, $date);

        // Cache key para datos que cambian poco
        $cacheKey = "dashboard_metrics_{$period}_{$range['from']->format('Y-m-d')}_{$range['to']->format('Y-m-d')}";

        // Verificar si hay cortes activos para reducir tiempo de caché
        $hayCortesActivos = CorteCaja::where('estado', 'activo')->exists();
        $cacheTime = $hayCortesActivos ? 60 : 300; // 1 minuto si hay cortes activos, 5 minutos si no

        // Usar caché con tiempo dinámico según si hay cortes activos
        $cachedData = cache()->remember($cacheKey, $cacheTime, function () use ($range, $period) {
            // Aplicar recargos automáticos después del día 7 (solo una vez al día)
            $this->applyMonthlySurchargesIfNeeded();

            // Optimización: una sola consulta para ventas totales y métodos
            $ventasData = Factura::query()
                ->whereNull('deleted_at')
                ->whereBetween(DB::raw(Factura::FECHA_REPORTE_SQL), [$range['from'], $range['to']])
                ->whereHas('cajero', function ($q) {
                    $q->whereNotIn('role', ['pozo_hondo', 'rosalito', 'chivato', 'mesas', 'matancillas']);
                })
                ->select(['total', 'payload', 'created_at'])
                ->get();

            $ventasTotal = (float) $ventasData->sum('total');
            $ventasCount = $ventasData->count();

            // Procesar métodos de pago en memoria
            $metodos = $ventasData
                ->map(function ($f) {
                    $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                    $raw = is_array($p) ? ($p['metodo'] ?? '') : '';

                    $label = trim((string) $raw);
                    if ($label === '' || strtolower($label) === 'desconocido' || strtolower($label) === 'unknown') {
                        $label = 'Efectivo';
                    }

                    return ['metodo' => $label, 'total' => (float) $f->total];
                })
                ->groupBy(fn ($r) => $r['metodo'])
                ->map(function ($g, $k) {
                    $suma = array_sum(array_map(fn ($e) => (float) $e['total'], $g->all()));

                    return ['metodo' => $k, 'conteo' => $g->count(), 'monto' => round($suma, 2)];
                })
                ->values();

            $estadoActivos = ['Activado', 'Activo'];
            $estadoDesactivos = ['Desactivado', 'Inactivo', 'Suspendido'];
            $clientesActivos = (int) Usuario::whereHas('estado', function ($q) use ($estadoActivos) {
                $q->whereIn('nombre', $estadoActivos);
            })->count();
            $clientesDesactivados = (int) Usuario::whereHas('estado', function ($q) use ($estadoDesactivos) {
                $q->whereIn('nombre', $estadoDesactivos);
            })->count();
            $staticData = [
                'clientes_activos' => $clientesActivos,
                'clientes_desactivados' => $clientesDesactivados,
                'clientes_activos_label' => 'Activado',
            ];

            // Clientes nuevos (según fecha seleccionada en el dashboard) - caché por 2 minutos
            $baseDate = $range['from']->copy();
            $today = $baseDate->toDateString();
            $weekFrom = $baseDate->copy()->startOfWeek()->toDateString();
            $weekTo = $baseDate->copy()->endOfWeek()->toDateString();
            $monthFrom = $baseDate->copy()->startOfMonth()->toDateString();
            $monthTo = $baseDate->copy()->endOfMonth()->toDateString();
            $cacheKeyCN = 'dashboard_clientes_nuevos_'.$today;
            $clientesNuevos = cache()->remember($cacheKeyCN, 120, function () use ($today, $weekFrom, $weekTo, $monthFrom, $monthTo) {
                $dateExpr = 'COALESCE(fecha_contratacion, DATE(created_at))';

                return [
                    'day' => (int) Usuario::whereRaw("{$dateExpr} = ?", [$today])->count(),
                    'week' => (int) Usuario::whereRaw("{$dateExpr} between ? and ?", [$weekFrom, $weekTo])->count(),
                    'month' => (int) Usuario::whereRaw("{$dateExpr} between ? and ?", [$monthFrom, $monthTo])->count(),
                ];
            });

            $inventarioBajo = Inventario::whereColumn('stock', '<=', 'minimo')
                ->orderBy('stock', 'asc')
                ->limit(10)
                ->get(['id', 'producto', 'stock', 'minimo']);

            // Serie de tendencia de ventas según periodo
            $ventasSeries = $this->ventasSeries($period, $range);

            // Clientes con suscripción cancelada (total sin filtrar por período)
            $cancelNames = ['Cancelado', 'Baja', 'Eliminado', 'Inactivo'];
            $canceladosCount = (int) Usuario::whereHas('estatusServicio', function ($q) use ($cancelNames) {
                $q->whereIn('nombre', $cancelNames);
            })->count();
            $cancelados = Usuario::whereHas('estatusServicio', function ($q) use ($cancelNames) {
                $q->whereIn('nombre', $cancelNames);
            })
                ->orderBy('updated_at', 'desc')
                ->limit(10)
                ->get(['id', 'numero_servicio', 'nombre_cliente', 'updated_at']);

            $bajaId = (int) (\App\Models\EstatusServicio::whereRaw('LOWER(nombre) = ?', ['baja temporal'])->value('id') ?: 0);
            $bajaTemporalCount = $bajaId > 0 ? (int) Usuario::where('estatus_servicio_id', $bajaId)->count() : 0;

            // Top productos - optimizado con la misma consulta de ventas
            $topProductos = $ventasData
                ->map(function ($f) {
                    $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                    $label = null;
                    if (is_array($p)) {
                        $label = $p['paquete'] ?? ($p['producto'] ?? ($p['mensualidad'] ?? null));
                    }
                    $label = $label ?: 'General';

                    return ['label' => (string) $label, 'total' => (float) $f->total];
                })
                ->groupBy(fn ($r) => $r['label'])
                ->map(function ($g, $k) {
                    $suma = array_sum(array_map(fn ($e) => (float) $e['total'], $g->all()));

                    return ['label' => $k, 'ventas' => $g->count(), 'monto' => round($suma, 2)];
                })
                ->sortByDesc('ventas')
                ->values()
                ->take(5);

            // Morosos (pendientes del mes seleccionado)
            $morososData = $this->computeMorosos($range['from']->format('Y-m'));
            $morososPreview = array_slice($morososData['items'], 0, 8);

            // Clientes con pagos adelantados
            $prepayBase = Factura::query()
                ->whereNull('deleted_at')
                ->where(function ($qb) {
                    $qb->where('payload->prepay', 'si')
                        ->orWhere('payload->prepay', true);
                });
            $prepayIds = (clone $prepayBase)
                ->select(DB::raw('MAX(id) as id'))
                ->groupBy('numero_servicio');
            $prepayFacturas = Factura::whereIn('id', $prepayIds)
                ->where('created_at', '>=', now()->subMonths(18))
                ->get(['id', 'numero_servicio', 'total', 'payload', 'created_at']);
            $now = now();
            $prepayClients = $prepayFacturas->map(function ($f) use ($now) {
                $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
                $months = (int) (($p['prepay_months'] ?? 0) ?: 0);
                $from = $f->created_at ? Carbon::parse($f->created_at) : null;
                $venceAt = PrepayDashboardService::venceAt($from, $months, ($p['prepay_next_month'] ?? false) === true);
                $estado = PrepayDashboardService::estadoPorVencimiento($venceAt, $now);

                return [
                    'numero' => (string) ($f->numero_servicio ?? '—'),
                    'nombre' => (string) (($p['nombre'] ?? '—') ?: '—'),
                    'desde' => $from ? $from->format('d/m/Y') : '—',
                    'hasta' => $venceAt ? $venceAt->format('d/m/Y') : '—',
                    'vence_at' => $venceAt ? $venceAt->toDateString() : null,
                    'monto' => (float) ($f->total ?? 0),
                    'estado' => $estado['estado'],
                    'vencido' => (bool) $estado['vencido'],
                    'expira_pronto' => (bool) $estado['expira_pronto'],
                    'dias_para_vencer' => $estado['dias_para_vencer'],
                ];
            })
                ->filter(fn ($r) => ($r['numero'] ?? '—') !== '—' && ($r['vence_at'] ?? null) !== null && ! ($r['vencido'] ?? false))
                ->sortBy(fn ($r) => $r['vence_at'])
                ->values()
                ->take(5)
                ->all();

            $result = [
                'ingresos' => round($ventasTotal, 2),
                'ventas_total' => $ventasTotal,
                'ventas_count' => $ventasCount,
                'metodos' => $metodos,
                'clientes_nuevos' => $clientesNuevos,
                'inventario_bajo' => $inventarioBajo,
                'ventas_series' => $ventasSeries,
                'cancelados_count' => $canceladosCount,
                'cancelados' => $cancelados,
                'baja_temporal_count' => $bajaTemporalCount,
                'top_productos' => $topProductos,
                'morosos' => $morososPreview,
                'morosos_count' => $morososData['count'],
                'prepay_clients' => $prepayClients,
            ] + $staticData;

            // Agregar métricas de ubicaciones usando el servicio centralizado
            $result = LocationPaymentsService::addLocationMetricsToArray($result, $range['from'], $range['to']);

            return $result;
        });

        return response()->json([
            'ok' => true,
            'period' => $period,
            'from' => $range['from']->toDateTimeString(),
            'to' => $range['to']->toDateTimeString(),
        ] + $cachedData);
    }

    /**
     * Historial de pagos genérico por ubicación
     */
    public function paymentsHistory(Request $request, string $location)
    {
        // Mapeo de ubicaciones a roles de usuario
        $roleMap = [
            'rosalito' => 'rosalito',
            'chivato' => 'chivato',
            'pozo-hondo' => 'pozo_hondo'
        ];

        $role = $roleMap[$location] ?? $location;

        $query = DB::table('facturas as f')
            ->join('users as u', 'f.created_by', '=', 'u.id')
            ->where('f.deleted_at', null)
            ->where('u.role', $role)
            ->select([
                'f.id',
                'f.numero_servicio',
                'f.total',
                'f.created_at',
                'f.payload',
                'u.name as cajero'
            ]);

        // Filtrar por número de folio si se proporciona
        if ($request->filled('folio')) {
            $query->where('f.id', $request->input('folio'));
        }

        // Filtrar por número de servicio si se proporciona
        if ($request->filled('servicio')) {
            $query->where('f.numero_servicio', $request->input('servicio'));
        }

        $pagos = $query->orderBy('f.created_at', 'desc')->paginate(50);

        // El recargo de reconexión ($50) es comisión del cobrador de estas
        // sedes y no forma parte del efectivo que corresponde al corte.
        $pagos->getCollection()->transform(function ($pago) {
            $payload = is_array($pago->payload)
                ? $pago->payload
                : (is_string($pago->payload) ? @json_decode($pago->payload, true) : []);
            $recargo = (new Factura(['total' => $pago->total, 'payload' => $payload]))->recargoParaCorte();
            $pago->total_corte = max(0, (float) $pago->total - $recargo);

            return $pago;
        });

        $cortesActivos = CorteCaja::with(['user:id,name', 'facturas:id,corte_caja_id,total,payload'])
            ->where('zona', $role)
            ->where('estado', 'activo')
            ->orderByDesc('fecha_inicio')
            ->get();

        // Los cortes activos aún no guardan sus totales finales; se calculan
        // desde sus facturas para mostrar el mismo importe que verá al cerrarlo.
        $cortesActivos->each(function (CorteCaja $corte) {
            $corte->total_pagos_actual = $corte->facturas->count();
            $corte->total_recaudado_actual = $corte->facturas->sum(function (Factura $factura) {
                $payload = is_array($factura->payload)
                    ? $factura->payload
                    : (is_string($factura->payload) ? @json_decode($factura->payload, true) : []);
                $recargo = $factura->recargoParaCorte();

                return (float) $factura->total - $recargo;
            });
            $corte->comision_recibos_actual = $corte->total_pagos_actual * 10;
            $corte->total_entregar_actual = $corte->total_recaudado_actual - $corte->comision_recibos_actual;
        });

        return view('payments.history', compact('pagos', 'location', 'cortesActivos'));
    }

    /**
     * Historial de pagos de Rosalito (Método de compatibilidad)
     */
    public function rosalitoPaymentsHistory(Request $request)
    {
        return $this->paymentsHistory($request, 'rosalito');
    }

    /**
     * Historial de pagos de Chivato (Método de compatibilidad)
     */
    public function chivatoPaymentsHistory(Request $request)
    {
        return $this->paymentsHistory($request, 'chivato');
    }

    /**
     * Historial de pagos de Pozo Hondo (Método de compatibilidad)
     */
    public function pozoHondoPaymentsHistory(Request $request)
    {
        return $this->paymentsHistory($request, 'pozo-hondo');
    }

    /**
     * Historial de pagos de Mesas
     */
    public function mesasPaymentsHistory(Request $request)
    {
        return $this->paymentsHistory($request, 'mesas');
    }

    /**
     * Historial de pagos de Matancillas
     */
    public function matancillasPaymentsHistory(Request $request)
    {
        return $this->paymentsHistory($request, 'matancillas');
    }

    private function cortesPorZona(string $zona, string $titulo)
    {
        $cortesActivos = CorteCaja::with(['user:id,name', 'facturas:id,corte_caja_id,total,payload'])
            ->where('zona', $zona)
            ->where('estado', 'activo')
            ->orderByDesc('fecha_inicio')
            ->get();

        $cortesActivos->each(function (CorteCaja $corte) {
            $corte->total_pagos_actual = $corte->facturas->count();
            $corte->total_recaudado_actual = $corte->facturas->sum(function (Factura $factura) {
                $payload = is_array($factura->payload) ? $factura->payload : [];
                $recargo = $factura->recargoParaCorte();

                return (float) $factura->total - $recargo;
            });
            $corte->comision_recibos_actual = $corte->total_pagos_actual * 10;
            $corte->total_entregar_actual = $corte->total_recaudado_actual - $corte->comision_recibos_actual;
        });

        $cortesCerrados = CorteCaja::with('user:id,name')
            ->where('zona', $zona)
            ->where('estado', 'cerrado')
            ->orderByDesc('fecha_fin')
            ->paginate(25);

        return view('payments.cortes', compact('titulo', 'cortesActivos', 'cortesCerrados'));
    }

    public function rosalitoCortes()
    {
        return $this->cortesPorZona('rosalito', 'Rosalito');
    }

    public function chivatoCortes()
    {
        return $this->cortesPorZona('chivato', 'Chivato');
    }

    public function pozoHondoCortes()
    {
        return $this->cortesPorZona('pozo_hondo', 'Pozo Hondo');
    }

    public function mesasCortes()
    {
        return $this->cortesPorZona('mesas', 'Mesas');
    }

    public function matancillasCortes()
    {
        return $this->cortesPorZona('matancillas', 'Matancillas');
    }

    public function detalleTicketCorte(int $id)
    {
        $zonas = ['rosalito' => 'Rosalito', 'chivato' => 'Chivato', 'pozo_hondo' => 'Pozo Hondo', 'mesas' => 'Mesas', 'matancillas' => 'Matancillas'];
        $corte = CorteCaja::with('user:id,name')
            ->whereIn('zona', array_keys($zonas))
            ->findOrFail($id);

        $pagos = $corte->facturas()->orderBy('created_at')->orderBy('id')->get()
            ->sortBy('numero_servicio', SORT_NATURAL)->values()
            ->map(function (Factura $factura) {
                $payload = is_array($factura->payload) ? $factura->payload : [];

                return [
                    'folio' => $factura->reference_number,
                    'numero_servicio' => $factura->numero_servicio,
                    'nombre' => $payload['nombre'] ?? '-',
                    'fecha' => $factura->created_at?->format('d/m/Y H:i'),
                    'total' => (float) $factura->total - $factura->recargoParaCorte(),
                ];
            });

        return view('payments.detalle-ticket-corte', [
            'corte' => $corte,
            'titulo' => $zonas[$corte->zona],
            'pagos' => $pagos,
            'total' => $pagos->sum('total'),
            'comision' => $pagos->count() * 10,
        ]);
    }

    public function corteCaja(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date'],
        ]);
        $date = $request->query('date') ? Carbon::parse($request->query('date')) : now();
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();
        $ventas = Factura::whereNull('deleted_at')
            ->whereBetween(DB::raw(Factura::FECHA_REPORTE_SQL), [$from, $to])
            ->whereHas('cajero', function ($q) {
                $q->whereNotIn('role', ['pozo_hondo', 'rosalito', 'chivato', 'mesas', 'matancillas']);
            })
            ->orderBy('created_at')
            ->get();
        // Se omiten compras, gastos y devoluciones en el dashboard solicitado

        $totVentas = round((float) $ventas->sum('total'), 2);
        $ingresos = $totVentas;

        $metodos = $ventas
            ->map(function ($f) {
                $p = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);

                return $p['metodo'] ?? 'desconocido';
            })
            ->groupBy(fn ($m) => $m)
            ->map(fn ($g) => ['metodo' => $g->first(), 'conteo' => $g->count()])
            ->values();

        return response()->json([
            'ok' => true,
            'date' => $from->toDateString(),
            'ingresos' => $ingresos,
            'ventas' => $ventas->map(function ($f) {
                return [
                    'folio' => $f->reference_number,
                    'fecha' => optional($f->created_at)->toDateTimeString(),
                    'monto' => round((float) $f->total, 2),
                    'numero_servicio' => $f->numero_servicio,
                    'cliente' => is_array($f->payload) ? ($f->payload['nombre'] ?? null) : null,
                    'metodo' => is_array($f->payload) ? ($f->payload['metodo'] ?? null) : null,
                ];
            }),
            'metodos' => $metodos,
        ]);
    }

    private function applyMonthlySurchargesIfNeeded(): void
    {
        $now = now();
        $periodo = $now->format('Y-m');
        if ((int) $now->format('d') <= 7) {
            return;
        }

        $cacheKey = 'monthly_surcharges_applied_'.$periodo.'_'.$now->toDateString();
        if (cache()->has($cacheKey)) {
            return;
        }

        $pagos = Factura::whereNull('deleted_at')
            ->where('periodo', $periodo)
            ->pluck('numero_servicio')
            ->filter()
            ->unique()
            ->all();
        $exclude = array_fill_keys(array_map('strval', $pagos), true);

        $prepayRows = Factura::whereNull('deleted_at')
            ->whereNotNull('periodo')
            ->where(function ($q) {
                $q->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            })
            ->get(['numero_servicio', 'periodo', 'payload']);
        foreach ($prepayRows as $f) {
            $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $months = (int) ($payload['prepay_months'] ?? 0);
            if ($months <= 0) {
                continue;
            }
            try {
                $end = PrepayDashboardService::venceAt($this->periodoStart((string) $f->periodo), $months, ($payload['prepay_next_month'] ?? false) === true)->format('Y-m');
                if ($end >= $periodo) {
                    $exclude[(string) $f->numero_servicio] = true;
                }
            } catch (\Throwable $e) {
            }
        }

        $existing = CargoMora::where('periodo', $periodo)->pluck('numero_servicio')->filter()->unique()->all();
        $existingSet = array_fill_keys(array_map('strval', $existing), true);

        $usuariosQuery = Usuario::query()->select(['id', 'numero_servicio']);
        if (! empty($exclude)) {
            $usuariosQuery->whereNotIn('numero_servicio', array_keys($exclude));
        }
        $usuarios = $usuariosQuery->get();

        $nowTs = now();
        $insert = [];
        foreach ($usuarios as $u) {
            $num = (string) $u->numero_servicio;
            if ($num === '' || isset($existingSet[$num])) {
                continue;
            }
            $insert[] = [
                'usuario_id' => $u->id,
                'numero_servicio' => $num,
                'periodo' => $periodo,
                'monto' => 50.00,
                'applied_at' => $nowTs,
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
            ];
        }
        foreach (array_chunk($insert, 500) as $chunk) {
            CargoMora::insert($chunk);
        }

        cache()->put($cacheKey, true, $now->copy()->endOfDay());
    }

    private function computeMorosos(string $periodo): array
    {
        $usuarios = Usuario::query()->get(['numero_servicio', 'nombre_cliente', 'tarifa', 'adeudo_descripcion', 'adeudo_monto']);
        // Sumas por (usuario, periodo) — detecta pagos parciales vs suficientes
        $facturaSumsByPeriod = Factura::whereNull('deleted_at')
            ->whereNotNull('periodo')
            ->whereNotNull('numero_servicio')
            ->select('numero_servicio', 'periodo', DB::raw('SUM(total) as total_sum'))
            ->groupBy('numero_servicio', 'periodo')
            ->get()
            ->groupBy('numero_servicio')
            ->map(fn($rows) => $rows->pluck('total_sum', 'periodo')->all())
            ->all();

        $pagadosPeriodoActual = [];
        foreach ($facturaSumsByPeriod as $numKey => $sums) {
            if (isset($sums[$periodo])) {
                $pagadosPeriodoActual[(string)$numKey] = (float)$sums[$periodo];
            }
        }
        $curStart = $this->periodoStart($periodo);
        $prevStart = $curStart->copy()->subMonth(); // tope para excluir mes actual del cálculo
        $dueDate = $curStart->copy()->day(7)->endOfDay();
        $today = now();

        $mora = CargoMora::where('periodo', $periodo)->pluck('monto', 'numero_servicio')->toArray();


        $prepayRows = Factura::whereNull('deleted_at')
            ->whereNotNull('periodo')
            ->where(function ($q) {
                $q->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            })
            ->get(['numero_servicio', 'periodo', 'payload']);
        $prepayEnd = [];
        foreach ($prepayRows as $f) {
            $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $months = (int) ($payload['prepay_months'] ?? 0);
            if ($months <= 0) {
                continue;
            }
            try {
                $end = PrepayDashboardService::venceAt($this->periodoStart((string) $f->periodo), $months, ($payload['prepay_next_month'] ?? false) === true)->format('Y-m');
                $num = (string) $f->numero_servicio;
                if ($num === '') {
                    continue;
                }
                if (! isset($prepayEnd[$num]) || $end > $prepayEnd[$num]) {
                    $prepayEnd[$num] = $end;
                }
            } catch (\Throwable $e) {
            }
        }

        $items = [];
        foreach ($usuarios as $u) {
            $num = (string) $u->numero_servicio;
            if ($num === '') continue;

            $mensualidad = (float) preg_replace('/[^\d.]/', '', (string) ($u->tarifa ?? 0));
            if (! is_finite($mensualidad) || $mensualidad < 0) {
                $mensualidad = 0.0;
            }

            // Excluir solo si el pago del período actual fue suficiente (>= mensualidad) Y sin adeudo manual
            $pagadoEstePeriodo = $pagadosPeriodoActual[$num] ?? 0.0;
            $pagoSuficienteEstePeriodo = ($mensualidad <= 0 || $pagadoEstePeriodo >= $mensualidad - 0.01);
            if ($pagoSuficienteEstePeriodo && (float)($u->adeudo_monto ?? 0) <= 0) {
                continue;
            }

            // Último período cubierto = último con pago SUFICIENTE; pagos parciales no cuentan
            $userSums = $facturaSumsByPeriod[$num] ?? [];
            $ultimoCubierto = null;
            foreach ($userSums as $p => $sum) {
                if ($mensualidad <= 0 || (float)$sum >= $mensualidad - 0.01) {
                    if ($ultimoCubierto === null || $p > $ultimoCubierto) {
                        $ultimoCubierto = (string)$p;
                    }
                }
            }
            $prepay = $prepayEnd[$num] ?? null;
            if ($prepay && (! $ultimoCubierto || $prepay > $ultimoCubierto)) {
                $ultimoCubierto = $prepay;
            }
            // Si el admin configuró un próximo pago, derivar el último cubierto como el mes anterior
            if (! empty($u->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', $u->proximo_pago)) {
                try {
                    $ppCubierto = $this->periodoStart($u->proximo_pago)->subMonth()->format('Y-m');
                    if (! $ultimoCubierto || $ppCubierto > $ultimoCubierto) {
                        $ultimoCubierto = $ppCubierto;
                    }
                } catch (\Throwable $_) {}
            }

            // Calcular deuda SOLO de meses anteriores (excluir mes actual)
            $mesesAdeudo = 0;
            $desdePeriodo = $prevStart->format('Y-m');
            if ($ultimoCubierto) {
                try {
                    $lp = $this->periodoStart((string) $ultimoCubierto);
                    if ($lp->lessThan($prevStart)) {
                        $mesesAdeudo = (int) $lp->diffInMonths($prevStart);
                        $desdePeriodo = $lp->copy()->addMonth()->format('Y-m');
                    } else {
                        $mesesAdeudo = 0; // sin deuda de meses anteriores, pero puede tener adeudo_monto
                        $desdePeriodo = $prevStart->format('Y-m');
                    }
                } catch (\Throwable $e) {
                    $mesesAdeudo = 1;
                    $desdePeriodo = $prevStart->format('Y-m');
                }
            } else {
                $mesesAdeudo = 1;
                $desdePeriodo = $prevStart->format('Y-m');
            }

            $recargoUnaVez = ($today->day >= 8 && $mesesAdeudo >= 1) ? 50.0 : 0.0;
            if (isset($mora[$num])) {
                $recargoUnaVez = max($recargoUnaVez, (float) $mora[$num]);
            }
            $pendiente = round(($mensualidad * $mesesAdeudo) + $recargoUnaVez, 2);

            // Restar pagos parciales realizados en el rango de deuda
            $pagadoParcialRango = 0.0;
            $periodoHastaRango = $prevStart->format('Y-m');
            foreach ($userSums as $p => $sum) {
                if ($p >= $desdePeriodo && $p <= $periodoHastaRango) {
                    $pagadoParcialRango += (float)$sum;
                }
            }
            $pendiente = round(max(0.0, $pendiente - $pagadoParcialRango), 2);

            // Integrar adeudo manual (importado)
            if ($u->adeudo_monto > 0) {
                $pendiente += (float) $u->adeudo_monto;
            }

            if ($pendiente <= 0 || ($mesesAdeudo <= 0 && $u->adeudo_monto <= 0)) {
                continue;
            }

            $diasRetraso = max(0, $today->diffInDays($dueDate, false) * -1);
            $items[] = [
                'numero' => $num,
                'nombre' => $u->nombre_cliente,
                'mensualidad' => $mensualidad,
                'recargo' => $recargoUnaVez,
                'pendiente' => $pendiente,
                'vencimiento' => $dueDate->toDateString(),
                'dias_retraso' => $diasRetraso,
                'meses_adeudo' => $mesesAdeudo,
                'desde_periodo' => $u->adeudo_descripcion ?: $desdePeriodo,
                'desde_periodo_raw' => $desdePeriodo,
                'adeudo_manual' => (float) $u->adeudo_monto,
                'descripcion_manual' => $u->adeudo_descripcion ?: 'Adeudo anterior',
                'moroso' => $pendiente > 0,
            ];
        }

        usort($items, fn ($a, $b) => (int) $a['numero'] <=> (int) $b['numero']);

        return ['count' => count($items), 'items' => $items];
    }

    public function exportResumen(Request $request)
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        $period = (string) $request->query('period', 'day');
        if (! in_array($period, ['day', 'week', 'month'], true)) {
            $period = 'day';
        }
        if ($period === 'day') {
            $request->validate(['date' => ['required', 'date']]);
            $date = Carbon::parse($request->query('date'));
            $range = $this->dateRange('day', $date);
            $title = 'Resumen del día '.$date->format('d/m/Y');
            $fileBase = 'resumen-diario-'.$date->toDateString();
        } elseif ($period === 'week') {
            $request->validate([
                'from' => ['required', 'date'],
                'to' => ['required', 'date'],
            ]);
            $from = Carbon::parse($request->query('from'))->startOfDay();
            $to = Carbon::parse($request->query('to'))->endOfDay();
            if (! $from->copy()->addDays(6)->isSameDay($to)) {
                return response()->json(['ok' => false, 'message' => 'El rango de semana debe ser exactamente 7 días'], 422);
            }
            $range = ['from' => $from, 'to' => $to];
            $title = 'Resumen de la semana '.$from->format('d/m/Y').' a '.$to->format('d/m/Y');
            $fileBase = 'resumen-semanal-'.$from->toDateString().'_a_'.$to->toDateString();
        } else {
            $request->validate(['month' => ['required', 'date_format:Y-m']]);
            $month = $this->periodoStart($request->query('month'));
            $range = ['from' => $month->copy()->startOfMonth(), 'to' => $month->copy()->endOfMonth()];
            $title = 'Resumen del mes '.$month->locale('es')->translatedFormat('F Y');
            $fileBase = 'resumen-mensual-'.$month->format('Y-m');
        }

        $ventas = Factura::whereNull('deleted_at')
            ->whereBetween(DB::raw(Factura::FECHA_REPORTE_SQL), [$range['from'], $range['to']])
            ->whereHas('cajero', function ($q) {
                $q->whereNotIn('role', ['pozo_hondo', 'rosalito', 'chivato', 'mesas', 'matancillas']);
            })
            ->get()
            ->sortBy('numero_servicio', SORT_NUMERIC);

        // Cobros de las zonas, aparte de la sucursal principal. Van en bloques
        // separados para que no se mezclen con la caja de oficina.
        $zonasDef = [
            'rosalito'   => ['nombre' => 'ROSALITO',    'color' => '#2563eb'],
            'pozo_hondo' => ['nombre' => 'POZO HONDO',  'color' => '#7c3aed'],
            'chivato'    => ['nombre' => 'CHIVATO',     'color' => '#ea580c'],
            'mesas'      => ['nombre' => 'MESAS',       'color' => '#0d9488'],
            'matancillas' => ['nombre' => 'MATANCILLAS', 'color' => '#db2777'],
        ];
        $cortesZona = $period === 'month'
            ? CorteCaja::with('facturas')
                ->whereIn('zona', array_keys($zonasDef))
                ->where('estado', 'cerrado')
                ->whereBetween('fecha_fin', [$range['from'], $range['to']])
                ->orderBy('fecha_fin')->orderBy('id')->get()
            : collect();
        $ventasZona = $period === 'month' ? collect() : Factura::whereNull('deleted_at')
            ->whereBetween(DB::raw(Factura::FECHA_REPORTE_SQL), [$range['from'], $range['to']])
            ->whereHas('cajero', function ($q) use ($zonasDef) {
                $q->whereIn('role', array_keys($zonasDef));
            })
            ->with('cajero')
            ->get()
            ->sortBy('numero_servicio', SORT_NUMERIC);

        $zonas = [];
        foreach ($zonasDef as $rol => $def) {
            // En el mensual, cada corte se incluye completo en el mes de cierre.
            // Los cortes activos y los pagos sin corte cerrado quedan fuera.
            $cortesDeZona = $cortesZona->where('zona', $rol);
            $delZona = $period === 'month'
                ? $cortesDeZona->flatMap(fn ($corte) => $corte->facturas->sortBy('numero_servicio', SORT_NUMERIC))
                : $ventasZona->filter(fn ($v) => optional($v->cajero)->role === $rol);
            $filas = [];
            $suma = 0.0;
            foreach ($delZona as $v) {
                $p = is_array($v->payload) ? $v->payload : (is_string($v->payload) ? @json_decode($v->payload, true) : []);
                // Comisiones que se queda el cobrador de zona: $50 por reconexión y
                // $10 por cada recibo cobrado. Salen en el ticket pero no entran al
                // corte ni al dinero entregado, así que tampoco deben sumar aquí
                // (mismo criterio que el "TOTAL A ENTREGAR" del corte de zona).
                $comisionReconexion = $v->recargoParaCorte();
                $comisionRecibo = 10;
                $monto = round((float) $v->total - $comisionReconexion - $comisionRecibo, 2);
                $suma += $monto;
                $filas[] = [
                    optional($v->created_at)->format('Y-m-d H:i'),
                    number_format($monto, 2, '.', ''),
                    $p['nombre'] ?? '',
                    (string) $v->numero_servicio,
                ];
            }
            $zonas[$rol] = [
                'nombre' => $def['nombre'],
                'color'  => $def['color'],
                'rows'   => $filas,
                'total'  => $suma,
                'count'  => count($filas),
                'cortes' => $cortesDeZona->map(fn ($corte) => 'Inicio: '.$corte->fecha_inicio?->format('d/m/Y H:i')
                    .' | Cierre: '.$corte->fecha_fin?->format('d/m/Y H:i'))->all(),
            ];
        }
        $totalZonas = array_sum(array_column($zonas, 'total'));

        $rows = [];
        $cancelacionesRows = [];
        // Las transferencias por lote pueden guardar solo el número de servicio.
        $nombresClientes = Usuario::whereIn('numero_servicio', $ventas->pluck('numero_servicio')->filter()->unique())
            ->pluck('nombre_cliente', 'numero_servicio');
        $totalSum = 0.0;       // todos los métodos (para porcentajes y total del desglose)
        $totalRayon = 0.0;     // pagos listados en Rayón, sin cancelaciones
        $metodosData = [];
        foreach ($ventas as $v) {
            $p = is_array($v->payload) ? $v->payload : (is_string($v->payload) ? @json_decode($v->payload, true) : []);
            $nombre = trim((string) ($p['nombre'] ?? ''));
            if ($nombre === '') {
                $nombre = $nombresClientes->get($v->numero_servicio, 'Sin nombre registrado');
            }
            $metodo = $p['metodo'] ?? 'Efectivo';
            if (empty($metodo) || strtolower($metodo) === 'desconocido') {
                $metodo = 'Efectivo';
            }
            $monto = round((float) $v->total, 2);
            $totalSum += $monto;
            $esCancelacion = ($p['otro'] ?? null) === 'cancelacion';
            if ($esCancelacion) {
                $cancelacionesRows[] = [
                    optional($v->created_at)->format('Y-m-d H:i'),
                    number_format($monto, 2, '.', ''),
                    $nombre,
                    (string) $v->numero_servicio,
                ];
            }
            // Incluir también las transferencias en el detalle de Rayón.
            if (! $esCancelacion && in_array($metodo, ['Efectivo', 'Deposito a cuenta', 'Tarjeta de Crédito', 'Cheque'], true)) {
                $totalRayon += $monto;
                $rows[] = [
                    'Venta',
                    optional($v->created_at)->format('Y-m-d H:i'),
                    number_format($monto, 2, '.', ''),
                    $nombre,
                    (string) $v->numero_servicio,
                    $metodo === 'Deposito a cuenta' ? 'Transferencia (depósito a cuenta)' : $metodo,
                    match ($metodo) {
                        'Tarjeta de Crédito' => 'card',
                        'Cheque' => 'check',
                        'Deposito a cuenta' => 'transfer',
                        default => '',
                    },
                ];
            }

            if (! isset($metodosData[$metodo])) {
                $metodosData[$metodo] = ['cantidad' => 0, 'monto' => 0.0];
            }
            $metodosData[$metodo]['cantidad']++;
            $metodosData[$metodo]['monto'] += $monto;
        }

        // Normalizar tabla de métodos a un orden fijo, seguida de su total.
        $metodosRows = [];
        $metodosOrden = ['Efectivo', 'Deposito a cuenta', 'Tarjeta de Crédito', 'Cheque'];
        foreach ($metodosOrden as $nombreMetodo) {
            $data = $metodosData[$nombreMetodo] ?? ['cantidad' => 0, 'monto' => 0.0];
            $pct = $totalSum > 0 ? round(($data['monto'] / $totalSum) * 100, 2) : 0;
            $metodosRows[] = [
                $nombreMetodo,
                $data['cantidad'],
                number_format($data['monto'], 2, '.', ''),
                $pct.'%',
            ];
        }
        $metodosRows[] = [
            'TOTAL',
            $ventas->count(),
            number_format($totalSum, 2, '.', ''),
            $totalSum > 0 ? '100%' : '0%',
        ];

        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$fileBase.'.csv"',
            ];
            $callback = function () use ($rows, $title, $totalRayon, $metodosRows, $zonas, $totalZonas, $cancelacionesRows) {
                echo "\xEF\xBB\xBF";
                $out = fopen('php://output', 'w');
                fputcsv($out, [$title]);
                fputcsv($out, []);
                fputcsv($out, ['RAYÓN']);
                fputcsv($out, ['Tipo', 'Fecha', 'Monto', 'Nombre', 'Detalle', 'Método de pago']);
                foreach ($rows as $r) {
                    fputcsv($out, array_slice($r, 0, 6));
                }
                fputcsv($out, ['', '', number_format($totalRayon, 2, '.', ''), 'TOTAL', '', '']);
                fputcsv($out, []);
                fputcsv($out, ['CANCELACIONES']);
                fputcsv($out, ['Fecha', 'Monto', 'Nombre', 'Servicio']);
                foreach ($cancelacionesRows as $r) {
                    fputcsv($out, $r);
                }

                if (! empty($metodosRows)) {
                    fputcsv($out, []);
                    fputcsv($out, ['DESGLOSE POR MÉTODO DE PAGO']);
                    fputcsv($out, ['Método', 'Cantidad', 'Monto', 'Porcentaje']);
                    foreach ($metodosRows as $mr) {
                        fputcsv($out, $mr);
                    }
                }

                // Un bloque por zona, separado de la sucursal principal
                foreach ($zonas as $z) {
                    fputcsv($out, []);
                    fputcsv($out, [$z['nombre']]);
                    foreach ($z['cortes'] as $corteInfo) {
                        fputcsv($out, [$corteInfo]);
                    }
                    fputcsv($out, ['Fecha', 'Monto', 'Nombre', 'Detalle']);
                    foreach ($z['rows'] as $r) {
                        fputcsv($out, $r);
                    }
                    fputcsv($out, ['TOTAL', number_format($z['total'], 2, '.', ''), $z['count'].' cobros', '']);
                }

                fputcsv($out, []);
                fputcsv($out, ['TOTAL GENERAL']);
                foreach ($zonas as $z) {
                    fputcsv($out, [$z['nombre'], number_format($z['total'], 2, '.', '')]);
                }
                fputcsv($out, ['TOTAL', number_format($totalZonas, 2, '.', '')]);

                fclose($out);
            };

            return response()->stream($callback, 200, $headers);
        }
        if (in_array($format, ['excel', 'xls', 'xlsx'], true)) {
            $headers = [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$fileBase.'.xls"',
                'Cache-Control' => 'max-age=0',
            ];
            $callback = function () use ($rows, $title, $totalRayon, $metodosRows, $zonas, $totalZonas, $cancelacionesRows) {
                echo "\xEF\xBB\xBF";
                echo '<html><head><meta charset="utf-8"><style>
                table{ border-collapse:collapse; margin-bottom: 20px; }
                th,td{ border:1px solid #000; padding:4px 6px; font-family:Arial, Helvetica, sans-serif; font-size:10pt; }
                .hdr{ background:#16a34a; color:#fff; font-weight:bold; text-align:center; }
                .money{ mso-number-format:"\#\,\#\#0\.00"; text-align:right; }
                .total-row{ background:#0f766e; color:#fff; font-weight:bold; }
                .card-row{ background:#bfdbfe; color:#1d4ed8; }
                .check-row{ background:#fed7aa; color:#c2410c; }
                .transfer-row{ background:#86efac; color:#14532d; }
                .wrapper{ border-collapse:separate; border:none; margin-bottom:0; }
                .wrapper td{ border:1px solid #000; padding:0 20px 0 0; vertical-align:top; }
                .granL{ background:#111827; color:#fff; font-weight:bold; }
                </style></head><body>';
                echo '<h3>'.htmlspecialchars($title).'</h3>';

                // Tabla envolvente para colocar ambas tablas lado a lado
                echo '<table class="wrapper"><tr><td>';

                // Primera tabla: Detalle de ventas (izquierda)
                echo '<table>';
                echo '<thead>';
                echo '<tr><th colspan="6" class="hdr">RAYÓN</th></tr>';
                echo '<tr>';
                echo '<th class="hdr">Tipo</th><th class="hdr">Fecha</th><th class="hdr">Monto</th><th class="hdr">Nombre</th><th class="hdr">Detalle</th><th class="hdr">Método de pago</th>';
                echo '</tr>';
                echo '</thead>';
                echo '<tbody>';
                foreach ($rows as $r) {
                    $rowClass = match ($r[6]) {
                        'card' => 'card-row',
                        'check' => 'check-row',
                        'transfer' => 'transfer-row',
                        default => '',
                    };
                    echo $rowClass !== '' ? '<tr class="'.$rowClass.'">' : '<tr>';
                    echo '<td>'.htmlspecialchars($r[0]).'</td>';
                    echo '<td>'.htmlspecialchars($r[1]).'</td>';
                    echo '<td class="money">'.htmlspecialchars($r[2]).'</td>';
                    echo '<td>'.htmlspecialchars($r[3]).'</td>';
                    echo '<td>'.htmlspecialchars($r[4]).'</td>';
                    echo '<td>'.htmlspecialchars($r[5]).'</td>';
                    echo '</tr>';
                }
                echo '</tbody>';
                echo '</table>';

                echo '</td><td>';

                // Segunda tabla: Desglose por método de pago (derecha)
                if (! empty($metodosRows)) {
                    echo '<table>';
                    echo '<thead>';
                    echo '<tr><th colspan="4" class="hdr">DESGLOSE POR MÉTODO DE PAGO</th></tr>';
                    echo '<tr>';
                    echo '<th class="hdr">Método</th><th class="hdr">Cantidad</th><th class="hdr">Monto</th><th class="hdr">Porcentaje</th>';
                    echo '</tr>';
                    echo '</thead>';
                    echo '<tbody>';
                    foreach ($metodosRows as $mr) {
                        echo $mr[0] === 'TOTAL' ? '<tr class="total-row">' : '<tr>';
                        echo '<td>'.htmlspecialchars($mr[0]).'</td>';
                        echo '<td style="text-align:center">'.htmlspecialchars($mr[1]).'</td>';
                        echo '<td class="money">'.htmlspecialchars($mr[2]).'</td>';
                        echo '<td style="text-align:center">'.htmlspecialchars($mr[3]).'</td>';
                        echo '</tr>';
                    }
                    echo '</tbody>';
                    echo '</table>';

                    // Resumen general de las zonas.
                    echo '<table>';
                    echo '<tr><th colspan="2" class="hdr">TOTAL GENERAL</th></tr>';
                    foreach ($zonas as $z) {
                        echo '<tr><td>'.htmlspecialchars($z['nombre']).'</td>';
                        echo '<td class="money">'.htmlspecialchars(number_format($z['total'], 2, '.', '')).'</td></tr>';
                    }
                    echo '<tr class="granL"><td>TOTAL</td>';
                    echo '<td class="money">'.htmlspecialchars(number_format($totalZonas, 2, '.', '')).'</td></tr>';
                    echo '</table>';
                }

                echo '<table><thead><tr><th colspan="4" style="background:#dc2626;color:#fff;font-weight:bold;text-align:center">CANCELACIONES</th></tr>';
                echo '<tr><th>Fecha</th><th>Monto</th><th>Nombre</th><th>Servicio</th></tr></thead><tbody>';
                foreach ($cancelacionesRows as $r) {
                    echo '<tr><td>'.htmlspecialchars($r[0]).'</td><td class="money">'.htmlspecialchars($r[1]).'</td><td>'.htmlspecialchars($r[2]).'</td><td>'.htmlspecialchars($r[3]).'</td></tr>';
                }
                if (empty($cancelacionesRows)) {
                    echo '<tr><td colspan="4">Sin cancelaciones en el periodo</td></tr>';
                }
                echo '</tbody></table>';

                // Un bloque por zona, cada uno con su color
                foreach ($zonas as $z) {
                    echo '</td><td>';
                    echo '<table>';
                    echo '<thead>';
                    echo '<tr><th colspan="4" style="background:'.$z['color'].';color:#fff;font-weight:bold;text-align:center">'
                        .htmlspecialchars($z['nombre']).'</th></tr>';
                    echo '<tr>';
                    foreach (['Fecha', 'Monto', 'Nombre', 'Detalle'] as $h) {
                        echo '<th style="background:'.$z['color'].';color:#fff;font-weight:bold;text-align:center">'.$h.'</th>';
                    }
                    echo '</tr>';
                    echo '</thead><tbody>';
                    foreach ($z['cortes'] as $corteInfo) {
                        echo '<tr><td colspan="4">'.htmlspecialchars($corteInfo).'</td></tr>';
                    }
                    foreach ($z['rows'] as $r) {
                        echo '<tr>';
                        echo '<td>'.htmlspecialchars($r[0]).'</td>';
                        echo '<td class="money">'.htmlspecialchars($r[1]).'</td>';
                        echo '<td>'.htmlspecialchars($r[2]).'</td>';
                        echo '<td>'.htmlspecialchars($r[3]).'</td>';
                        echo '</tr>';
                    }
                    if (empty($z['rows'])) {
                        echo '<tr><td colspan="4" style="text-align:center">Sin cobros en el periodo</td></tr>';
                    }
                    echo '<tr style="background:'.$z['color'].';color:#fff;font-weight:bold">';
                    echo '<td>TOTAL</td>';
                    echo '<td class="money">'.htmlspecialchars(number_format($z['total'], 2, '.', '')).'</td>';
                    echo '<td colspan="2">'.htmlspecialchars($z['count']).' cobros</td>';
                    echo '</tr>';
                    echo '</tbody></table>';
                }

                echo '</td></tr></table>';

                echo '</body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileBase.'.pdf"',
        ];
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>'.htmlspecialchars($title).'</title>
        <style>
        body{ font-family:DejaVu Sans, Arial, Helvetica, sans-serif; font-size:12px; }
        h3{ margin:0 0 12px 0; }
        table{ border-collapse:collapse; width:100%; }
        th,td{ border:1px solid #444; padding:6px 8px; }
        thead th{ background:#16a34a; color:#fff; }
        td.money{ text-align:right; }
        tfoot td, .total-row td{ background:#0f766e; color:#fff; font-weight:bold; }
        </style></head><body>';
        $html .= '<h3>'.htmlspecialchars($title).'</h3>';
        $html .= '<h4>DETALLE DE VENTAS</h4>';
        $html .= '<table><thead><tr><th>Tipo</th><th>Fecha</th><th>Monto</th><th>Nombre</th><th>Detalle</th><th>Método de pago</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr><td>'.htmlspecialchars($r[0]).'</td><td>'.htmlspecialchars($r[1]).'</td><td class="money">$'.htmlspecialchars($r[2]).'</td><td>'.htmlspecialchars($r[3]).'</td><td>'.htmlspecialchars($r[4]).'</td><td>'.htmlspecialchars($r[5]).'</td></tr>';
        }
        $html .= '</tbody><tfoot><tr><td></td><td>TOTAL</td><td class="money">$'.htmlspecialchars(number_format($totalRayon, 2, '.', '')).'</td><td colspan="3">'.count($rows).' cobros</td></tr></tfoot></table>';

        if (! empty($metodosRows)) {
            $html .= '<br><h4>DESGLOSE POR MÉTODO DE PAGO</h4>';
            $html .= '<table><thead><tr><th>Método</th><th>Cantidad</th><th>Monto</th><th>Porcentaje</th></tr></thead><tbody>';
            foreach ($metodosRows as $mr) {
                $html .= $mr[0] === 'TOTAL' ? '<tr class="total-row">' : '<tr>';
                $html .= '<td>'.htmlspecialchars($mr[0]).'</td><td style="text-align:center">'.htmlspecialchars($mr[1]).'</td><td class="money">$'.htmlspecialchars($mr[2]).'</td><td style="text-align:center">'.htmlspecialchars($mr[3]).'</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<br><table><thead><tr><th colspan="4" style="background:#dc2626">CANCELACIONES</th></tr>';
        $html .= '<tr><th>Fecha</th><th>Monto</th><th>Nombre</th><th>Servicio</th></tr></thead><tbody>';
        foreach ($cancelacionesRows as $r) {
            $html .= '<tr><td>'.htmlspecialchars($r[0]).'</td><td class="money">$'.htmlspecialchars($r[1]).'</td><td>'.htmlspecialchars($r[2]).'</td><td>'.htmlspecialchars($r[3]).'</td></tr>';
        }
        if (empty($cancelacionesRows)) {
            $html .= '<tr><td colspan="4">Sin cancelaciones en el periodo</td></tr>';
        }
        $html .= '</tbody></table>';

        // Un bloque por zona, cada uno con su color
        foreach ($zonas as $z) {
            $html .= '<br><h4 style="color:'.$z['color'].'">'.htmlspecialchars($z['nombre']).'</h4>';
            $html .= '<table><thead><tr>';
            foreach (['Fecha', 'Monto', 'Nombre', 'Detalle'] as $h) {
                $html .= '<th style="background:'.$z['color'].'">'.$h.'</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($z['cortes'] as $corteInfo) {
                $html .= '<tr><td colspan="4">'.htmlspecialchars($corteInfo).'</td></tr>';
            }
            foreach ($z['rows'] as $r) {
                $html .= '<tr><td>'.htmlspecialchars($r[0]).'</td><td class="money">$'.htmlspecialchars($r[1]).'</td><td>'.htmlspecialchars($r[2]).'</td><td>'.htmlspecialchars($r[3]).'</td></tr>';
            }
            if (empty($z['rows'])) {
                $html .= '<tr><td colspan="4" style="text-align:center">Sin cobros en el periodo</td></tr>';
            }
            $html .= '</tbody><tfoot><tr><td>TOTAL</td><td class="money">$'.htmlspecialchars(number_format($z['total'], 2, '.', '')).'</td>';
            $html .= '<td colspan="2">'.htmlspecialchars($z['count']).' cobros</td></tr></tfoot></table>';
        }

        $html .= '<br><h4>TOTAL GENERAL</h4>';
        $html .= '<table><tbody>';
        foreach ($zonas as $z) {
            $html .= '<tr><td>'.htmlspecialchars($z['nombre']).'</td><td class="money">$'.htmlspecialchars(number_format($z['total'], 2, '.', '')).'</td></tr>';
        }
        $html .= '</tbody><tfoot><tr><td>TOTAL</td><td class="money">$'.htmlspecialchars(number_format($totalZonas, 2, '.', '')).'</td></tr></tfoot></table>';

        $html .= '</body></html>';

        $dompdf = new Dompdf(['isRemoteEnabled' => true]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdfOutput = $dompdf->output();

        return response($pdfOutput, 200, $headers);
    }

    private function dateRange(string $period, Carbon $date): array
    {
        if ($period === 'week') {
            return ['from' => $date->copy()->startOfWeek(), 'to' => $date->copy()->endOfWeek()];
        }
        if ($period === 'month') {
            return ['from' => $date->copy()->startOfMonth(), 'to' => $date->copy()->endOfMonth()];
        }
        if ($period === 'year') {
            return ['from' => $date->copy()->startOfYear(), 'to' => $date->copy()->endOfYear()];
        }

        return ['from' => $date->copy()->startOfDay(), 'to' => $date->copy()->endOfDay()];
    }

    private function ventasSeries(string $period, array $range): array
    {
        $ventas = Factura::whereNull('deleted_at')
            ->whereBetween(DB::raw(Factura::FECHA_REPORTE_SQL), [$range['from'], $range['to']])
            ->whereHas('cajero', function ($q) {
                $q->whereNotIn('role', ['pozo_hondo', 'rosalito', 'chivato', 'mesas', 'matancillas']);
            })
            ->get(['created_at', 'total']);
        $buckets = [];
        if ($period === 'week' || $period === 'day') {
            // Agrupar por día
            $cursor = $range['from']->copy()->startOfDay();
            while ($cursor <= $range['to']) {
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = 0.0;
                $cursor->addDay();
            }
            foreach ($ventas as $v) {
                $k = optional($v->created_at)->format('Y-m-d');
                if ($k && array_key_exists($k, $buckets)) {
                    $buckets[$k] += (float) $v->total;
                }
            }

            return [
                'labels' => array_keys($buckets),
                'values' => array_map(fn ($x) => round((float) $x, 2), array_values($buckets)),
            ];
        }
        if ($period === 'month') {
            // Agrupar por día del mes
            $daysInMonth = (int) $range['from']->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $key = $range['from']->copy()->day($d)->format('Y-m-d');
                $buckets[$key] = 0.0;
            }
            foreach ($ventas as $v) {
                $k = optional($v->created_at)->format('Y-m-d');
                if ($k && array_key_exists($k, $buckets)) {
                    $buckets[$k] += (float) $v->total;
                }
            }

            return [
                'labels' => array_keys($buckets),
                'values' => array_map(fn ($x) => round((float) $x, 2), array_values($buckets)),
            ];
        }
        if ($period === 'year') {
            // Agrupar por mes
            for ($m = 1; $m <= 12; $m++) {
                $key = $range['from']->copy()->month($m)->format('Y-m');
                $buckets[$key] = 0.0;
            }
            foreach ($ventas as $v) {
                $k = optional($v->created_at)->format('Y-m');
                if ($k && array_key_exists($k, $buckets)) {
                    $buckets[$k] += (float) $v->total;
                }
            }

            return [
                'labels' => array_keys($buckets),
                'values' => array_map(fn ($x) => round((float) $x, 2), array_values($buckets)),
            ];
        }

        return ['labels' => [], 'values' => []];
    }

    public function allCancelados(Request $request)
    {
        $cancelNames = ['Cancelado', 'Baja', 'Eliminado', 'Inactivo'];
        $cancelados = Usuario::whereHas('estatusServicio', function ($q) use ($cancelNames) {
            $q->whereIn('nombre', $cancelNames);
        })
            ->orderBy('updated_at', 'desc')
            ->get(['id', 'numero_servicio', 'nombre_cliente', 'updated_at']);

        return response()->json([
            'ok' => true,
            'cancelados_count' => $cancelados->count(),
            'cancelados' => $cancelados,
        ]);
    }
}
