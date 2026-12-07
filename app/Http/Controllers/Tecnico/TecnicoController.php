<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Models\HistorialUsuario;
use App\Models\Cortador;
use App\Models\Instalacion;
use App\Models\Instalador;
use App\Services\MorosidadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\CortesExcelExporter;
use Dompdf\Dompdf;
use Dompdf\Options;

class TecnicoController extends Controller
{
    /**
     * Igual que "Cliente con adeudos: Adeuda desde {mes}" en los tickets de pago:
     * usa desde_mes_label (prioriza adeudo_descripcion real) en vez de contar
     * meses_adeudo, que solo cuenta meses extra desde el corte de importación y
     * subestima la deuda real en clientes con adeudo manual importado de Excel.
     */
    private function pagoLabel(array $adeudo): string
    {
        $pendiente = (float) ($adeudo['pendiente'] ?? 0);
        if ($pendiente <= 0.01) {
            return 'Al corriente';
        }
        $desdeLabel = trim((string) ($adeudo['desde_mes_label'] ?? ''));
        $desdeTexto = $desdeLabel === ''
            ? 'Adeudo'
            : (stripos($desdeLabel, 'adeuda') === false ? "Adeuda desde {$desdeLabel}" : $desdeLabel);

        return $desdeTexto . ' · $' . number_format($pendiente, 2);
    }

    private function debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes, MorosidadService $morosidadService): bool
    {
        return $morosidadService->debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes);
    }

    public function index()
    {
        return redirect()->route('tecnico.clientes.index');
    }

    /**
     * Formulario para registrar una instalación terminada.
     */
    public function instalaciones(Request $request)
    {
        $instaladores = Instalador::orderBy('nombre')->get(['id', 'nombre']);

        // Lista de instalaciones registradas, la instalación más reciente primero.
        $buscar = trim((string) $request->query('buscar', ''));
        $registradas = Instalacion::query()
            ->with(['usuario:id,numero_servicio,nombre_cliente', 'registradoPor:id,name', 'instaladores:id'])
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $buscar));
                $consulta->where(function ($q) use ($buscar, $hex) {
                    $q->where('instalador', 'like', "%{$buscar}%")
                        ->orWhereHas('usuario', function ($u) use ($buscar) {
                            $u->where('nombre_cliente', 'like', "%{$buscar}%");
                            if (ctype_digit($buscar)) {
                                $u->orWhere('numero_servicio', (int) $buscar);
                            }
                        });
                    // La MAC se busca sin importar si se escriben los ":" (ej. "e5f6" o "E5:F6").
                    if (strlen($hex) >= 4) {
                        $q->orWhereRaw("REPLACE(mac, ':', '') LIKE ?", ["%{$hex}%"]);
                    }
                });
            })
            ->masRecientePrimero()
            ->paginate(15)
            ->withQueryString()
            ->fragment('registradas');

        // Al eliminar la última de una página, volver a la última página que sí tiene filas.
        if ($registradas->isEmpty() && $registradas->currentPage() > 1 && $registradas->lastPage() >= 1) {
            session()->reflash();

            return redirect($registradas->url($registradas->lastPage()));
        }

        $totalRegistradas = $buscar === '' ? $registradas->total() : Instalacion::count();

        // Por cliente de esta página: cuál es su instalación más reciente y cuántas tiene.
        $resumenClientes = Instalacion::whereIn('usuario_id', $registradas->pluck('usuario_id')->unique()->values())
            ->masRecientePrimero()
            ->get(['id', 'usuario_id'])
            ->groupBy('usuario_id')
            ->map(fn ($grupo) => ['ultima' => (int) $grupo->first()->id, 'total' => $grupo->count()]);

        return view('tecnico.instalaciones', compact('instaladores', 'registradas', 'buscar', 'totalRegistradas', 'resumenClientes'));
    }

    /**
     * Agrega una persona a la lista de instaladores (ventana "Instaladores").
     */
    public function instaladoresStore(Request $request)
    {
        $request->merge(['nombre' => preg_replace('/\s+/', ' ', trim((string) $request->input('nombre')))]);
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:instaladores,nombre'],
        ], [
            'nombre.required' => 'Escribe un nombre.',
            'nombre.max' => 'El nombre es demasiado largo.',
            'nombre.unique' => 'Ese nombre ya está en la lista.',
        ]);

        $instalador = Instalador::create(['nombre' => $request->input('nombre')]);

        return response()->json(['ok' => true, 'instalador' => $instalador->only(['id', 'nombre'])]);
    }

    /**
     * Quita a alguien de la lista. Sus instalaciones conservan el nombre en `instalador`.
     */
    public function instaladoresDestroy(int $id)
    {
        Instalador::findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Busca un cliente por número de servicio para confirmar a quién se le instaló.
     */
    public function instalacionesCliente(Request $request)
    {
        $numero = (int) preg_replace('/\D/', '', (string) $request->query('numero', ''));
        $cliente = $numero > 0
            ? Usuario::where('numero_servicio', $numero)->first(['id', 'numero_servicio', 'nombre_cliente', 'domicilio', 'comunidad', 'mac', 'ip'])
            : null;

        if (! $cliente) {
            return response()->json(['ok' => false], 404);
        }

        // Instalaciones que ya tiene: la ventana avisa y ofrece editar la más reciente en vez de duplicarla.
        $previas = Instalacion::with(['usuario:id,numero_servicio,nombre_cliente', 'instaladores:id'])
            ->where('usuario_id', $cliente->id)
            ->masRecientePrimero()
            ->get();
        $ultima = $previas->first();

        return response()->json([
            'ok' => true,
            'nombre' => $cliente->nombre_cliente,
            'domicilio' => $this->valorRed($cliente->domicilio) ?? $this->valorRed($cliente->comunidad),
            'mac' => $this->valorRed($cliente->mac),
            'ip' => $this->valorRed($cliente->ip),
            'instalaciones_previas' => $previas->count(),
            'ultima_instalacion' => $ultima ? $ultima->datosEdicion() + [
                'cuando' => $ultima->fechaInstalacionTexto()
                    ? 'del ' . $ultima->fechaInstalacionTexto()
                    : 'registrada el ' . $ultima->created_at?->format('d/m/Y'),
            ] : null,
        ]);
    }

    /**
     * Registra la instalación. Si es la más reciente del cliente, su MAC (y su IP, si se escribió)
     * pasan a la ficha del cliente.
     */
    public function instalacionesStore(Request $request)
    {
        [$datos, $cliente, $instaladores, $coordenadas] = $this->validarInstalacion($request);

        DB::transaction(function () use ($cliente, $instaladores, $datos, $coordenadas, $request) {
            $antes = $this->fotoUltimaInstalacion($cliente->id);

            $instalacion = Instalacion::create([
                'usuario_id' => $cliente->id,
                'fecha_instalacion' => $datos['fecha_instalacion'],
                'mac' => $datos['mac'],
                'ip' => $datos['ip'],
                'coordenadas' => $coordenadas,
                // Nombres como texto: se conservan aunque después se quite a alguien de la lista.
                'instalador' => $instaladores->pluck('nombre')->implode(', '),
                'registrado_por' => $request->user()->id,
            ]);
            $instalacion->instaladores()->attach($instaladores->pluck('id'));

            $this->sincronizarRedConUltimaInstalacion($cliente->id, $antes);
        });

        return redirect()->route('tecnico.instalaciones.index')
            ->with('aviso_instalacion', ['titulo' => 'Instalación registrada', 'detalle' => $this->etiquetaCliente($cliente)]);
    }

    /**
     * Corrige una instalación. La ficha del cliente (y la del anterior, si se cambió de cliente)
     * queda con la MAC y la IP de su instalación más reciente.
     */
    public function instalacionesUpdate(Request $request, int $id)
    {
        $instalacion = Instalacion::with('instaladores:id,nombre')->findOrFail($id);
        [$datos, $cliente, $instaladores, $coordenadas] = $this->validarInstalacion($request);

        DB::transaction(function () use ($instalacion, $cliente, $instaladores, $datos, $coordenadas) {
            $antes = collect(array_unique([(int) $instalacion->usuario_id, (int) $cliente->id]))
                ->mapWithKeys(fn ($usuarioId) => [$usuarioId => $this->fotoUltimaInstalacion($usuarioId)]);

            // Quien ya no está en la lista no aparece entre las casillas; su nombre se conserva.
            $yaNoEnLista = collect(explode(',', (string) $instalacion->instalador))
                ->map(fn ($nombre) => trim($nombre))
                ->filter()
                ->diff($instalacion->instaladores->pluck('nombre'));
            $nombres = $instaladores->pluck('nombre')
                ->merge($yaNoEnLista)
                ->unique()
                ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
                ->values();

            $instalacion->update([
                'usuario_id' => $cliente->id,
                'fecha_instalacion' => $datos['fecha_instalacion'],
                'mac' => $datos['mac'],
                'ip' => $datos['ip'],
                'coordenadas' => $coordenadas,
                'instalador' => $nombres->implode(', '),
            ]);
            $instalacion->instaladores()->sync($instaladores->pluck('id'));

            foreach ($antes as $usuarioId => $foto) {
                $this->sincronizarRedConUltimaInstalacion($usuarioId, $foto);
            }
        });

        return back()->with('aviso_instalacion', ['titulo' => 'Instalación actualizada', 'detalle' => $this->etiquetaCliente($cliente)]);
    }

    /**
     * Elimina el registro de la instalación. Si era la más reciente y el cliente tiene otra,
     * su ficha toma la MAC y la IP de esa otra; si era la única, la ficha no cambia.
     */
    public function instalacionesDestroy(int $id)
    {
        $instalacion = Instalacion::with('usuario:id,numero_servicio,nombre_cliente')->findOrFail($id);
        $detalle = $instalacion->usuario ? $this->etiquetaCliente($instalacion->usuario) : 'Cliente no encontrado';

        DB::transaction(function () use ($instalacion) {
            $usuarioId = (int) $instalacion->usuario_id;
            $antes = $this->fotoUltimaInstalacion($usuarioId);

            $instalacion->instaladores()->detach();
            $instalacion->delete();

            $this->sincronizarRedConUltimaInstalacion($usuarioId, $antes);
        });

        return back()->with('aviso_instalacion', ['titulo' => 'Instalación eliminada', 'detalle' => $detalle]);
    }

    /**
     * id, MAC e IP de la instalación más reciente del cliente (null si no tiene).
     */
    private function fotoUltimaInstalacion(int $usuarioId): ?array
    {
        $ultima = Instalacion::where('usuario_id', $usuarioId)->masRecientePrimero()->first(['id', 'mac', 'ip']);

        return $ultima ? ['id' => (int) $ultima->id, 'mac' => $ultima->mac, 'ip' => $ultima->ip] : null;
    }

    /**
     * La ficha del cliente muestra la MAC y la IP de su instalación más reciente.
     * Solo se toca si la más reciente cambió (es otra instalación, o la misma con otra MAC/IP);
     * si no, se respeta lo que se haya puesto después desde Clientes.
     * Sin IP en la instalación, el cliente conserva la que tenía.
     */
    private function sincronizarRedConUltimaInstalacion(int $usuarioId, ?array $antes): void
    {
        $ahora = $this->fotoUltimaInstalacion($usuarioId);
        if (! $ahora || $ahora === $antes) {
            return;
        }

        $cliente = Usuario::find($usuarioId);
        if (! $cliente) {
            return;
        }

        $ip = $ahora['ip'] ?? $cliente->ip;
        if ($cliente->mac !== $ahora['mac'] || $cliente->ip !== $ip) {
            $this->actualizarRedCliente($cliente, $ip, $ahora['mac']);
        }
    }

    /**
     * Valida el formulario de Registrar / Editar.
     * Se valida una copia normalizada; si hay errores, el formulario regresa con lo que escribió el técnico.
     *
     * @return array{0: array, 1: Usuario, 2: \Illuminate\Support\Collection, 3: string}
     */
    private function validarInstalacion(Request $request): array
    {
        $macEscrita = trim((string) $request->input('mac'));
        $macLimpia = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', $macEscrita));
        $normalizados = [
            'numero_servicio' => trim((string) $request->input('numero_servicio')) ?: null,
            'fecha_instalacion' => trim((string) $request->input('fecha_instalacion')) ?: null,
            'mac' => strlen($macLimpia) === 12 ? implode(':', str_split($macLimpia, 2)) : ($macEscrita ?: null),
            'ip' => trim((string) $request->input('ip')) ?: null,
            'coordenadas' => trim((string) $request->input('coordenadas')) ?: null,
            'instaladores' => array_values(array_filter((array) $request->input('instaladores', []))),
        ];

        $datos = Validator::make($normalizados, [
            'numero_servicio' => ['required', 'integer', 'exists:usuarios,numero_servicio'],
            'fecha_instalacion' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'mac' => ['required', 'regex:/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/'],
            'ip' => ['nullable', 'ip'],
            'coordenadas' => ['required', 'string', function ($atributo, $valor, $fallar) {
                if (! $this->parsearCoordenadas($valor)) {
                    $fallar('Escribe la ubicación como latitud, longitud (ej. 21.123456, -101.654321).');
                }
            }],
            'instaladores' => ['required', 'array', 'min:1'],
            'instaladores.*' => ['integer', 'distinct', 'exists:instaladores,id'],
        ], [
            'numero_servicio.required' => 'Escribe el número de servicio del cliente.',
            'numero_servicio.integer' => 'El número de servicio solo lleva dígitos.',
            'numero_servicio.exists' => 'No hay ningún cliente con ese número.',
            'fecha_instalacion.date_format' => 'La fecha no es válida.',
            'fecha_instalacion.after_or_equal' => 'La fecha no es válida.',
            'fecha_instalacion.before_or_equal' => 'La fecha no puede ser después de hoy.',
            'mac.required' => 'Escribe la MAC del equipo.',
            'mac.regex' => 'La MAC debe tener 12 caracteres entre 0-9 y A-F.',
            'ip.ip' => 'La IP no es válida.',
            'coordenadas.required' => 'Pega las coordenadas o elígelas en el mapa.',
            'instaladores.required' => 'Elige quién hizo la instalación.',
            'instaladores.*.exists' => 'Alguien de la lista ya no existe. Vuelve a elegir.',
        ])->validate();

        $cliente = Usuario::where('numero_servicio', $datos['numero_servicio'])->firstOrFail();
        $instaladores = Instalador::whereIn('id', $datos['instaladores'])->orderBy('nombre')->get(['id', 'nombre']);
        [$lat, $lng] = $this->parsearCoordenadas($datos['coordenadas']);

        return [$datos, $cliente, $instaladores, sprintf('%.6f,%.6f', $lat, $lng)];
    }

    private function etiquetaCliente(Usuario $cliente): string
    {
        return $cliente->numero_servicio . ' · ' . $cliente->nombre_cliente;
    }

    /**
     * "21.12, -101.65" → [21.12, -101.65]; null si no es una coordenada válida.
     */
    private function parsearCoordenadas(?string $texto): ?array
    {
        if (! preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $texto, $m)) {
            return null;
        }

        [$lat, $lng] = [(float) $m[1], (float) $m[2]];

        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;
    }

    /**
     * En la BD muchos clientes tienen "-" como MAC/IP vacía.
     */
    private function valorRed(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return in_array($valor, ['', '-'], true) ? null : $valor;
    }

    public function create()
    {
        return response('Técnico create');
    }

    public function store(Request $request)
    {
        return response('Técnico store');
    }

    public function show(int $id)
    {
        return response('Técnico show '.$id);
    }

    public function edit(int $id)
    {
        return response('Técnico edit '.$id);
    }

    public function update(Request $request, int $id)
    {
        return response('Técnico update '.$id);
    }

    public function destroy(int $id)
    {
        return response('Técnico destroy '.$id);
    }

    public function clientes(Request $request, MorosidadService $morosidadService)
    {
        $q = trim((string) $request->query('q', ''));
        $tec = trim((string) $request->query('tec', ''));

        $clientes = Usuario::with(['estado', 'estatusServicio'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre_cliente', 'like', "%{$q}%")
                        ->orWhere('numero_servicio', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%")
                        ->orWhere('domicilio', 'like', "%{$q}%");
                });
            })
            ->when($tec !== '', function ($query) use ($tec) {
                $query->where(function ($sub) use ($tec) {
                    $sub->where('tecnologia', $tec);
                });
            })
            // Filtro por dirección (domicilio, comunidad o zona)
            ->filtroDireccion($request->query('dir'))
            ->orderBy('numero_servicio', 'asc')
            ->paginate(50)
            // Los números de página conservan la búsqueda y los filtros
            ->withQueryString();

        // Sugerencias para el filtro de dirección
        $direcciones = Usuario::sugerenciasDireccion();

        foreach ($clientes as $c) {
            $adeudo = $morosidadService->calcularAdeudoUsuario((string) $c->numero_servicio);
            $c->pago_al_corriente = ((float) ($adeudo['pendiente'] ?? 0)) <= 0.01;
            $c->pago_label = $this->pagoLabel($adeudo);
        }

        return view('tecnico.clientes.index', compact('clientes', 'direcciones'));
    }

    public function clientesShow(int $id)
    {
        $cliente = Usuario::with(['estado', 'estatusServicio'])->findOrFail($id);
        return view('tecnico.clientes.show', compact('cliente'));
    }

    public function clientesHistorial($numero)
    {
        $numero = (int) $numero;
        $historial = HistorialUsuario::with(['estado', 'estatusServicio'])
            ->where('numero_servicio', $numero)
            ->orderBy('created_at', 'desc')
            ->get();
        $actual = Usuario::with(['estado', 'estatusServicio'])
            ->where('numero_servicio', $numero)
            ->first();
        return view('tecnico.clientes.historial', compact('numero', 'historial', 'actual'));
    }

    public function clientesHistorialBuscar(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('tecnico.clientes.index');
        }
        $cliente = Usuario::with(['estado', 'estatusServicio'])
            ->where('numero_servicio', $q)
            ->orWhere('nombre_cliente', 'like', "%{$q}%")
            ->first();
        if (!$cliente) {
            return redirect()->route('tecnico.clientes.index')->with('error', 'Cliente no encontrado');
        }
        return redirect()->route('tecnico.clientes.historial', $cliente->numero_servicio);
    }

    /**
     * El técnico solo puede editar la IP y la MAC del cliente.
     * Cualquier otro campo que llegue en la petición se ignora.
     */
    public function clientesEdit(Request $request)
    {
        $request->validate([
            'id' => ['required', 'exists:usuarios,id'],
            'ip' => ['nullable', 'string', 'max:255'],
            'mac' => ['nullable', 'string', 'max:255'],
        ], [], [], 'clienteEdit');

        $cliente = Usuario::findOrFail($request->input('id'));

        // Actualizar solo IP y MAC
        $macClean = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string) $request->input('mac', '')));
        $mac = $macClean !== '' ? implode(':', str_split(substr($macClean, 0, 12), 2)) : null;
        $this->actualizarRedCliente($cliente, $request->input('ip'), $mac);

        // Regresa a donde estaba (misma página y filtros de la lista, o la ficha del cliente)
        return back()->with('status', 'cliente-actualizado');
    }

    /**
     * Guarda IP y MAC en el cliente, dejando antes una copia en su historial.
     * La usan "Editar" de Clientes y el registro de Instalaciones.
     */
    private function actualizarRedCliente(Usuario $cliente, ?string $ip, ?string $mac): void
    {
        HistorialUsuario::create([
            'numero_servicio' => $cliente->numero_servicio,
            'nombre_cliente' => $cliente->nombre_cliente,
            'domicilio' => $cliente->domicilio,
            'telefono' => $cliente->telefono,
            'estado_id' => $cliente->estado_id,
            'estatus_servicio_id' => $cliente->estatus_servicio_id,
            'usuario_original_id' => $cliente->id,
            'accion' => 'Actualizado',
        ]);

        $cliente->ip = $ip;
        $cliente->mac = $mac;
        $cliente->save();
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
        $mesAnterior = now()->subMonth()->format('Y-m');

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
