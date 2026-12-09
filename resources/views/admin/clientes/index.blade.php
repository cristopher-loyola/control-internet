<x-app-layout title="Clientes">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Clientes') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="clientesAdminComponent()">
        <div class="max-w-none w-full mx-auto sm:px-4 lg:px-8">
        @if (session('import_report'))
            <div class="mb-4">
                <div x-data x-init="$nextTick(() => $dispatch('open-modal', 'admin-clientes-import-result'))"></div>
            </div>
        @endif
        <div class="flex flex-wrap justify-between items-center mb-4 gap-3">
                <form action="{{ route('admin.clientes.index') }}" method="GET" class="flex items-center gap-2" x-on:submit="isLoading = true">
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Buscar por nombre, número o teléfono..."
                        class="form-input rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-1 w-64"
                    >
                    <select name="tec" class="form-select rounded-md border-gray-300 text-sm py-1 px-2">
                        <option value="">Filtrar por rango/clave</option>
                        <option value="ina" {{ request('tec') === 'ina' ? 'selected' : '' }}>INA (1000–4200)</option>
                        <option value="foi" {{ request('tec') === 'foi' ? 'selected' : '' }}>FOI (4800–5400, 5500–5999)</option>
                        <option value="fod" {{ request('tec') === 'fod' ? 'selected' : '' }}>FOD (5401–5499, 6000–{{ $fodMax ?? 7414 }})</option>
                    </select>
                    {{-- Filtro por dirección (domicilio, comunidad o zona), con sugerencias de lo ya capturado --}}
                    <input
                        type="text"
                        name="dir"
                        value="{{ request('dir') }}"
                        list="admin-clientes-direcciones"
                        autocomplete="off"
                        placeholder="Dirección, comunidad o zona..."
                        title="Ej. Pozo Hondo: muestra todos los clientes con esa dirección"
                        class="form-input rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-1 w-64"
                    >
                    <datalist id="admin-clientes-direcciones">
                        @foreach(($direcciones ?? []) as $direccion)
                            <option value="{{ $direccion }}"></option>
                        @endforeach
                    </datalist>
                    <button type="submit" class="btn btn-primary btn-sm">
                        Buscar
                    </button>
                    @if(request('q') || request('tec') || request('dir'))
                        <a href="{{ route('admin.clientes.index') }}" class="btn btn-secondary btn-sm" style="text-decoration: none;">
                            Limpiar
                        </a>
                    @endif
                </form>
                <div class="flex flex-wrap gap-3 text-nowrap">
                    <a
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'admin-clientes-add-confirm')"
                        href="#"
                        class="btn btn-primary"
                        style="text-decoration: none;"
                    >
                        Añadir
                    </a>
                    <!-- <button
                        type="button"
                        class="btn btn-success"
                        x-data
                        x-on:click.prevent="$dispatch('open-modal', 'admin-clientes-import')"
                        title="Importar desde Excel (CSV)"
                    >
                        Importar
                    </button> -->
                    <button
                        type="button"
                        class="btn btn-success"
                        style="background-color: #15803d; border-color: #15803d;"
                        x-data
                        x-on:click.prevent="$dispatch('open-modal', 'admin-clientes-import-cartera')"
                        title="Importar Cartera (Excel CSV)"
                    >
                        Importar Cartera
                    </button>
                    <button
                        type="button"
                        class="btn btn-secondary"
                        x-data
                        x-on:click.prevent="$dispatch('open-modal', 'admin-clientes-historial-buscar')"
                        title="Buscar historial por número o nombre"
                    >
                        Buscar historial
                    </button>
                    <button
                        type="button"
                        class="btn btn-numeros"
                        x-data
                        x-on:click.prevent="cargarNumerosDisponibles(); $dispatch('open-modal', 'admin-clientes-numeros-disponibles')"
                        title="Ver números de cliente disponibles"
                    >
                        {{-- "#": indica que muestra números de cliente --}}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 9h14M5 15h14M10 3 8 21M16 3l-2 18"/></svg>
                        <span>Números disponibles</span>
                    </button>
                    {{-- Botón Historial oculto
                    <a
                        :href="selected ? '{{ route('admin.clientes.historial', ['numero' => '__NUM__']) }}'.replace('__NUM__', form.numero_servicio ?? '') : '#'"
                        :class="selected ? 'btn btn-info' : 'btn btn-primary info'"
                        :aria-disabled="!selected"
                        title="Ver historial de este número"
                    >
                        Historial
                    </a>
                    --}}
                </div>
            </div>
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <style>
                        .skel{position:relative;overflow:hidden;background-color:rgba(229,231,235,var(--tw-bg-opacity,1));border-radius:4px}
                        .skel::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(255,255,255,.5),transparent);animation:skel-shimmer 1.4s infinite}
                        @keyframes skel-shimmer{100%{transform:translateX(100%)}}
                        @media (prefers-reduced-motion:reduce){.skel::after{animation:none}}
                        @media (max-width: 640px) {
                            /* Solo afectar al contenido dentro de max-w-none, no a la navbar */
                            .max-w-none .flex.justify-between.items-center.mb-4 { flex-direction: column; gap: 0.75rem; align-items: stretch; }
                            .max-w-none .flex.justify-between.items-center.mb-4 form.flex.items-center.gap-2 { flex-direction: column; align-items: stretch; }
                            .max-w-none .flex.justify-between.items-center.mb-4 form.flex.items-center.gap-2 > * { width: 100%; }
                            .max-w-none .flex.justify-between.items-center.mb-4 form.flex.items-center.gap-2 input,
                            .max-w-none .flex.justify-between.items-center.mb-4 form.flex.items-center.gap-2 select { width: 100%; max-width: none; }
                            .max-w-none .flex.justify-between.items-center.mb-4 .flex.gap-3 { flex-wrap: wrap; }
                            .max-w-none .flex.justify-between.items-center.mb-4 .flex.gap-3 > * { flex: 1 1 calc(50% - 0.375rem); min-width: 140px; }
                            .max-w-none .btn { font-size: 0.8125rem; padding: 0.5rem 0.75rem; }
                            .max-w-none .overflow-x-auto { overflow-x: auto; -webkit-overflow-scrolling: touch; }
                            .max-w-none table { font-size: 0.75rem; }
                            .max-w-none th, .max-w-none td { padding: 0.375rem 0.5rem; white-space: nowrap; }
                            .max-w-none .h-10 { height: 2.25rem; }
                            .max-w-none .px-4 { padding-left: 0.75rem; padding-right: 0.75rem; }
                            .max-w-none .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
                            .max-w-none { padding-left: 0.5rem; padding-right: 0.5rem; }
                        }

                        /* Botón "Números disponibles": es una consulta, así que va en contorno
                           (el más discreto de la barra). Grises pizarra del mismo tono que el
                           encabezado azul marino; foco con el azul del botón "Añadir". */
                        .btn-numeros {
                            --bs-btn-bg: #ffffff;
                            --bs-btn-color: #1e293b;
                            --bs-btn-border-color: #cbd5e1;
                            --bs-btn-hover-bg: #f1f5f9;
                            --bs-btn-hover-color: #0f172a;
                            --bs-btn-hover-border-color: #94a3b8;
                            --bs-btn-active-bg: #e2e8f0;
                            --bs-btn-active-color: #0f172a;
                            --bs-btn-active-border-color: #94a3b8;
                            --bs-btn-focus-box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.35);
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.5rem;
                            font-weight: 500;
                        }
                        .btn-numeros svg { flex-shrink: 0; color: #64748b; }
                        .btn-numeros:hover svg { color: #334155; }
                    </style>
                    @if (session('status') === 'cliente-creado')
                        <div x-data x-init="Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cliente creado correctamente.' })"></div>
                    @endif
                    @if (session('status') === 'cliente-actualizado')
                        <div x-data x-init="Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cliente actualizado correctamente.' })"></div>
                    @endif
                    @if (session('status') === 'cliente-eliminado')
                        <div x-data x-init="Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cliente eliminado correctamente.' })"></div>
                    @endif

                    <div class="overflow-x-auto" style="scrollbar-gutter: stable both-edges;">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700" style="table-layout:fixed">
                            <colgroup>
                                <col style="width:8%">
                                <col style="width:18%">
                                <col style="width:18%">
                                <col style="width:14%">
                                <col style="width:8%" hidden>
                                <col style="width:8%" hidden>
                                <col style="width:10%">
                                <col style="width:10%" hidden>
                                <col style="width:6%">
                            </colgroup>
                            <thead class="bg-gray-50 dark:bg-gray-700/40">
                                <tr>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Número de Cliente</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nombre</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Dirección</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Número Telefónico</th>
                                    <th hidden class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tecnología</th>
                                    <th hidden class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Megas</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Paquete</th>
                                    <th hidden class="h-10 px-2 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider w-36 sm:w-40">Estatus</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                                </tr>
                            </thead>
                            <tbody x-show="isLoading" aria-busy="true" class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700" x-cloak>
                                @foreach(range(1,8) as $i)
                                <tr>
                                    <td class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-12"></div></td>
                                    <td class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-24"></div></td>
                                    <td class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-28"></div></td>
                                    <td class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-24"></div></td>
                                    <td hidden class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-12"></div></td>
                                    <td hidden class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-10"></div></td>
                                    <td class="h-10 px-4 py-2 align-middle"><div class="skel h-4 w-16"></div></td>
                                    <td hidden class="h-10 px-2 py-2 align-middle"><div class="skel h-6 w-24"></div></td>
                                    <td class="h-10 px-4 py-2 text-center align-middle"><div class="skel h-7 w-16 inline-block"></div></td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tbody x-show="!isLoading" class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($clientes as $c)
                                    <tr
                                        x-on:click="selectRow(@js([
                                            'id' => $c->id,
                                            'numero_servicio' => $c->numero_servicio,
                                            'nombre_cliente' => $c->nombre_cliente,
                                            'domicilio' => $c->domicilio,
                                            'comunidad' => $c->comunidad,
                                            'telefono' => $c->telefono,
                                            'uso' => $c->uso,
                                            'tecnologia' => $c->tecnologia,
                                            'dispositivo' => $c->dispositivo,
                                            'megas' => $c->megas,
                                            'tarifa' => $c->tarifa,
                                            'fecha_contratacion' => $c->fecha_contratacion,
                                            'estado_id' => $c->estado_id,
                                            'estatus_servicio_id' => $c->estatus_servicio_id,
                                        ]))"
                                        :class="selected === {{ $c->id }} ? 'bg-red-50 dark:bg-gray-700/40' : ''"
                                        class="cursor-pointer"
                                    >
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 align-middle">{{ $c->numero_servicio }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 align-middle">
                                            <span class="inline-flex items-center gap-2 leading-none">
                                                <x-punto-pago :estado="$c->punto_pago" />
                                                <span>{{ $c->nombre_cliente }}</span>
                                            </span>
                                        </td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300 align-middle">{{ $c->domicilio ?? '—' }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300 align-middle">{{ $c->telefono_formateado ?? '—' }}</td>
                                        <td hidden class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300 align-middle">
                                            @if(!is_null($c->tecnologia))
                                                {{ strtoupper($c->tecnologia) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td hidden class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300 align-middle">{{ $c->megas ?? '—' }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300 align-middle">
                                            @if(!is_null($c->tarifa))
                                                ${{ number_format((float) $c->tarifa, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td hidden class="h-10 px-2 py-2 whitespace-normal text-sm align-middle">
                                            <div class="flex flex-col leading-tight">
                                                <span class="text-[10px] font-semibold text-gray-500 dark:text-gray-400 tracking-wide uppercase">ESTATUS</span>
                                                <span class="mt-0.5 inline-flex items-center px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                                    {{ optional($c->estatusServicio)->nombre ?? '—' }}/{{ optional($c->estado)->nombre ?? '—' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-center space-x-2 align-middle">
                                            <a
                                                href="{{ route('admin.clientes.show', $c->id) }}"
                                                class="btn btn-warning btn-sm"
                                            >
                                                Ver
                                            </a>
                                            <button
                                                type="button"
                                                title="Modificar siguiente pago"
                                                class="btn btn-sm"
                                                style="background-color: #0ea5e9; border-color: #0284c7; color: #fff;"
                                                x-on:click.stop="abrirProximoPago({
                                                    id: {{ $c->id }},
                                                    nombre: '{{ addslashes($c->nombre_cliente) }}',
                                                    numero: '{{ $c->numero_servicio }}',
                                                    tarifa: {{ (float)($c->tarifa ?? 0) }},
                                                    actualPeriodo: '{{ $c->proximo_pago ?? '' }}',
                                                    actualMonto: '{{ $c->proximo_pago_monto ?? '' }}',
                                                    actualDescripcion: '{{ addslashes($c->adeudo_descripcion ?? '') }}',
                                                    url: '{{ route('admin.clientes.proximo-pago', $c->id) }}'
                                                })"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                title="Cargo extra próximo pago"
                                                class="btn btn-sm"
                                                style="background-color: #f97316; border-color: #ea580c; color: #fff;"
                                                x-on:click.stop="abrirCargoExtra({
                                                    id: {{ $c->id }},
                                                    nombre: '{{ addslashes($c->nombre_cliente) }}',
                                                    numero: '{{ $c->numero_servicio }}',
                                                    adeudoMonto: {{ (float)($c->adeudo_monto ?? 0) }},
                                                    adeudoDescripcion: '{{ addslashes($c->adeudo_descripcion ?? '') }}',
                                                    url: '{{ route('admin.clientes.cargo-extra', $c->id) }}'
                                                })"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-danger btn-sm"
                                                aria-label="Eliminar cliente"
                                                x-on:click.stop="deleteId = {{ $c->id }}; $dispatch('open-modal', 'admin-clientes-delete-confirm')"
                                            >
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 7h12M10 11v6M14 11v6M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m-9 0v11a2 2 0 002-2h6a2 2 0 002-2V7"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                            No hay clientes registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @php
                        $hayFiltro = request()->filled('q') || request()->filled('tec') || request()->filled('dir');
                    @endphp
                    @if($clientes->hasPages() || ($hayFiltro && $clientes->total() > 0))
                        <div class="mt-6 flex flex-col items-center gap-2">
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                Mostrando {{ $clientes->firstItem() }} a {{ $clientes->lastItem() }}
                                {{-- Con búsqueda o filtro activo se muestra el total encontrado --}}
                                @if($hayFiltro)
                                    de {{ number_format($clientes->total()) }} {{ $clientes->total() === 1 ? 'resultado' : 'resultados' }}
                                @endif
                            </div>
                            {{ $clientes->links('pagination::tailwind') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <x-modal name="admin-clientes-historial-buscar" maxWidth="sm" focusable>
        <form method="GET" action="{{ route('admin.clientes.historial.buscar') }}" class="p-6">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Buscar historial</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Ingresa el número de cliente o el nombre.</p>
            <div>
                <x-input-label for="historial_q" value="Número o nombre" />
                <x-text-input id="historial_q" name="q" type="text" class="mt-1 block w-full" placeholder="Ej. 122 o Pedro" required />
            </div>
            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>
                <button type="submit" class="ms-3 btn btn-primary">
                    Buscar
                </button>
            </div>
        </form>
        </x-modal>

        <x-modal name="admin-clientes-add" :show="$errors->clienteCreate->isNotEmpty()" maxWidth="lg" focusable>
        <form method="POST" action="{{ route('admin.clientes.store') }}" class="p-6">
            @csrf
            <h3
                class="text-lg font-medium text-gray-900 dark:text-gray-100"
                x-text="isNuevoCliente ? 'Añadir nuevo cliente' : 'Añadir cliente'"
            ></h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Completa los datos del nuevo cliente.
            </p>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="numero_servicio" value="Número de Cliente" />
                    <x-text-input id="numero_servicio" name="numero_servicio" type="number" class="mt-1 block w-full" :value="old('numero_servicio')" required />
                    <x-input-error :messages="$errors->clienteCreate->get('numero_servicio')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="nombre_cliente" value="Nombre" />
                    <x-text-input id="nombre_cliente" name="nombre_cliente" type="text" class="mt-1 block w-full" :value="old('nombre_cliente')" required />
                    <x-input-error :messages="$errors->clienteCreate->get('nombre_cliente')" class="mt-2" />
                </div>
                {{-- Dirección (colonia, comunidad o zona). Sugiere las ya capturadas para escribirlas igual. --}}
                <div class="sm:col-span-2">
                    <x-input-label for="domicilio" value="Dirección" />
                    <x-text-input id="domicilio" name="domicilio" type="text" class="mt-1 block w-full" :value="old('domicilio')"
                        list="admin-clientes-direcciones" autocomplete="off" placeholder="Ej. Pozo Hondo" />
                    <x-input-error :messages="$errors->clienteCreate->get('domicilio')" class="mt-2" />
                </div>
                <input type="hidden" id="comunidad" name="comunidad" :value="old('comunidad')" />
                <div>
                    <x-input-label for="telefono" value="Número Telefónico" />
                    <x-text-input id="telefono" name="telefono" type="text" class="mt-1 block w-full" :value="old('telefono')" />
                    <x-input-error :messages="$errors->clienteCreate->get('telefono')" class="mt-2" />
                </div>
                <div hidden>
                    <x-input-label for="uso" value="Uso" />
                    <select id="uso" name="uso" class="form-select mt-1 w-full">
                        <option value="">Selecciona una opción</option>
                        <option value="hogar" {{ old('uso') === 'hogar' ? 'selected' : '' }}>Hogar</option>
                        <option value="empresarial" {{ old('uso') === 'empresarial' ? 'selected' : '' }}>Empresarial</option>
                        <option value="escolar" {{ old('uso') === 'escolar' ? 'selected' : '' }}>Escolar</option>
                    </select>
                    <x-input-error :messages="$errors->clienteCreate->get('uso')" class="mt-2" />
                </div>
                <div hidden>
                    <x-input-label for="dispositivo" value="Dispositivo" />
                    <select id="dispositivo" name="dispositivo" class="form-select mt-1 w-full">
                        <option value="">Selecciona una opción</option>
                        <option value="permanencia voluntaria" {{ old('dispositivo') === 'permanencia voluntaria' ? 'selected' : '' }}>Permanencia voluntaria</option>
                        <option value="como dato" {{ old('dispositivo') === 'como dato' ? 'selected' : '' }}>Como dato</option>
                    </select>
                    <x-input-error :messages="$errors->clienteCreate->get('dispositivo')" class="mt-2" />
                </div>
                <div hidden>
                    <x-input-label for="tecnologia" value="Tecnología" />
                    <select id="tecnologia" name="tecnologia" class="form-select mt-1 w-full" x-ref="createTecnologia" x-on:change="updateMegasCreate()">
                        <option value="">Selecciona una opción</option>
                        <option value="ina" {{ old('tecnologia') === 'ina' ? 'selected' : '' }}>INA (Inalámbrico)</option>
                        <option value="foi" {{ old('tecnologia') === 'foi' ? 'selected' : '' }}>FOI (Fibra óptica indirecta)</option>
                        <option value="fod" {{ old('tecnologia') === 'fod' ? 'selected' : '' }}>FOD (Fibra óptica directa)</option>
                    </select>
                    <x-input-error :messages="$errors->clienteCreate->get('tecnologia')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="tarifa" value="Costo de paquete" />
                    <select id="tarifa" name="tarifa" class="form-select mt-1 w-full" x-ref="createTarifa" x-on:change="updateMegasCreate()" required>
                        <option value="">Selecciona una opción</option>
                        <option value="300.00" {{ in_array(old('tarifa'), ['300', '300.00']) ? 'selected' : '' }}>$300</option>
                        <option value="400.00" {{ in_array(old('tarifa'), ['400', '400.00']) ? 'selected' : '' }}>$400</option>
                        <option value="500.00" {{ in_array(old('tarifa'), ['500', '500.00']) ? 'selected' : '' }}>$500</option>
                        <option value="600.00" {{ in_array(old('tarifa'), ['600', '600.00']) ? 'selected' : '' }}>$600</option>
                    </select>
                    <x-input-error :messages="$errors->clienteCreate->get('tarifa')" class="mt-2" />
                </div>
                <div hidden>
                    <x-input-label for="megas" value="Megas" />
                    <x-text-input id="megas" name="megas" type="number" class="mt-1 block w-full" :value="old('megas')" x-ref="createMegas" x-bind:readonly="createMegasReadonly" />
                    <x-input-error :messages="$errors->clienteCreate->get('megas')" class="mt-2" />
                </div>
                <div x-show="isNuevoCliente">
                    <x-input-label for="primer_pago_periodo" value="Mes del primer pago" />
                    <x-text-input id="primer_pago_periodo" name="primer_pago_periodo" type="month" class="mt-1 block w-full" :value="old('primer_pago_periodo', now()->format('Y-m'))" />
                    <p class="mt-1 text-xs text-gray-500">Los meses anteriores quedan cubiertos.</p>
                    <x-input-error :messages="$errors->clienteCreate->get('primer_pago_periodo')" class="mt-2" />
                </div>
                <div x-show="isNuevoCliente">
                    <x-input-label for="primer_pago" value="Monto del primer pago ($)" />
                    <x-text-input id="primer_pago" name="primer_pago" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('primer_pago')" placeholder="Ej. 15" />
                    <p class="mt-1 text-xs text-gray-500">Solo ese mes. Después se cobra la mensualidad normal.</p>
                    <x-input-error :messages="$errors->clienteCreate->get('primer_pago')" class="mt-2" />
                </div>
                <div class="sm:col-span-2" x-show="isNuevoCliente">
                    <p class="text-xs text-gray-500 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2">
                        Vence el día 7 de ese mes. Si no paga a tiempo, se agrega recargo de $50.
                        El <strong>costo de paquete</strong> es su mensualidad normal y no cambia.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>
                <button type="submit"
                    class="ms-3 inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-semibold text-white bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition duration-200"
                >
                    Guardar
                </button>
            </div>
        </form>
        </x-modal>

        <x-modal name="admin-clientes-add-confirm" maxWidth="sm" focusable>
        <div class="p-5">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2 text-center">Registrar cliente</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-4 text-center">¿Es un nuevo cliente?</p>
            <div class="flex justify-center gap-3">
                <button
                    type="button"
                    class="btn btn-primary"
                    x-on:click="isNuevoCliente = true; $dispatch('close'); $dispatch('open-modal', 'admin-clientes-add')"
                >
                    Sí, es nuevo cliente
                </button>
                <button
                    type="button"
                    class="btn btn-danger"
                    x-on:click="isNuevoCliente = false; $dispatch('close'); $dispatch('open-modal', 'admin-clientes-add')"
                >
                    No
                </button>
            </div>
        </div>
        </x-modal>

        <x-modal name="admin-clientes-import-cartera" maxWidth="2xl" focusable>
        <form method="POST" action="{{ route('admin.clientes.import-cartera') }}" enctype="multipart/form-data" class="p-6">
            @csrf
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Importar Cartera</h3>
            
            <div class="bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-400 p-4 mb-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-blue-700 dark:text-blue-300">
                            Sube un archivo CSV para actualizar masivamente los adeudos. El sistema calculará el adeudo manual restando la tarifa del total a pagar.
                        </p>
                    </div>
                </div>
            </div>

            <div class="mb-6">
                <h4 class="text-sm font-bold text-gray-700 dark:text-gray-300 mb-2 uppercase tracking-wider">Estructura requerida del Excel:</h4>
                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-[11px] font-sans">
                        <thead class="bg-gray-100 dark:bg-gray-800">
                            <tr>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">A</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">B</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">C</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">D</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">E</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">F</th>
                                <th class="px-2 py-1 text-left border-r border-gray-200 dark:border-gray-700">G</th>
                                <th class="px-2 py-1 text-left">H</th>
                            </tr>
                            <tr class="bg-white dark:bg-gray-900">
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">numero de cliente</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">nombre</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold whitespace-nowrap">numero de telefono</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">megas</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">tarifa</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">descripcion</th>
                                <th class="px-2 py-2 text-left border-r border-gray-200 dark:border-gray-700 font-bold">cantidad</th>
                                <th class="px-2 py-2 text-left font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20">total a pagar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                            {{-- Caso 1: Pago normal --}}
                            <tr class="bg-gray-50 dark:bg-gray-800/50">
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">1045</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">
                                    Ana Lopez
                                    <span class="ml-1 text-[9px] bg-gray-200 text-gray-600 rounded px-1 py-0.5 font-semibold">NORMAL</span>
                                </td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">3310000001</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">5</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">300.00</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-400 italic text-[10px]">—</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">0.00</td>
                                <td class="px-2 py-1 font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20">300.00</td>
                            </tr>
                            {{-- Caso 2: Tiene adeudo --}}
                            <tr>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">1047</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">
                                    Mario Gonzalez
                                    <span class="ml-1 text-[9px] bg-red-100 text-red-700 rounded px-1 py-0.5 font-semibold">ADEUDO</span>
                                </td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">4681234568</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">3</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">300.00</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500 italic text-[10px]">Adeuda Mayo</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">167.00</td>
                                <td class="px-2 py-1 font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20">467.00</td>
                            </tr>
                            {{-- Caso 3: Pagó por transferencia / adelanto --}}
                            <tr class="bg-blue-50/30 dark:bg-blue-900/10">
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">1048</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">
                                    Carlos Ruiz
                                    <span class="ml-1 text-[9px] bg-blue-100 text-blue-700 rounded px-1 py-0.5 font-semibold">TRANSF.</span>
                                </td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">3310000002</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">10</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">400.00</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-red-600 italic text-[10px] font-semibold">Pagó transf. Junio ★</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">0.00</td>
                                <td class="px-2 py-1 font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/20">0.00</td>
                            </tr>
                            {{-- Caso 4: Baja temporal / Cancelación --}}
                            <tr class="bg-orange-50/30 dark:bg-orange-900/10">
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">1050</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">
                                    Rosa Mendez
                                    <span class="ml-1 text-[9px] bg-orange-100 text-orange-700 rounded px-1 py-0.5 font-semibold">BAJA</span>
                                </td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">3310000003</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">5</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">300.00</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-red-600 italic text-[10px] font-semibold">Baja temporal Mayo ★</td>
                                <td class="px-2 py-1 border-r border-gray-200 dark:border-gray-700 text-gray-500">0.00</td>
                                <td class="px-2 py-1 font-bold text-orange-600 bg-orange-50 dark:bg-orange-900/20">150.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400 mb-4">
                <p>• <strong>Columna A:</strong> ID del cliente para identificarlo.</p>
                <p>• <strong>Columna E (Tarifa):</strong> Mensualidad base del servicio.</p>
                <p>• <strong>Columna H (Total a pagar):</strong> Es la <strong>VERDAD ABSOLUTA</strong>. El sistema mostrará esta cantidad exacta cuando el recargo esté activo.</p>
            </div>

            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg p-4 mb-4">
                <h5 class="text-xs font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider mb-2">Reglas para evitar discrepancias</h5>
                <div class="space-y-2 text-xs text-amber-900 dark:text-amber-200">
                    <div class="grid grid-cols-3 gap-2 font-semibold border-b border-amber-200 dark:border-amber-700 pb-1 text-[11px]">
                        <span>Caso</span><span>Total a Pagar</span><span>Descripcion (col F)</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-[11px]">
                        <span>Pago normal</span>
                        <span>= Tarifa</span>
                        <span class="text-gray-400">no necesaria</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-[11px]">
                        <span>Tiene adeudo</span>
                        <span>&gt; Tarifa</span>
                        <span class="text-gray-400">recomendada</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-[11px] font-medium">
                        <span>Pagó por transferencia / adelanto</span>
                        <span class="text-emerald-700 dark:text-emerald-400 font-bold">$0</span>
                        <span class="text-red-700 dark:text-red-400 font-bold">obligatoria ★</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-[11px] font-medium">
                        <span>Baja temporal /Cancelación</span>
                        <span class="text-emerald-700 dark:text-emerald-400 font-bold">&lt; Tarifa</span>
                        <span class="text-red-700 dark:text-red-400 font-bold">obligatoria ★</span>
                    </div>
                </div>
                <p class="text-[11px] text-amber-700 dark:text-amber-300 mt-2">★ Sin descripción en estos casos el banner verde no muestra texto informativo al cobrador.</p>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Seleccionar archivo CSV:</label>
                <input type="file" name="file" accept=".csv,text/csv" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-900/30 dark:file:text-emerald-300">
                @if ($errors->has('file'))
                    <div class="mt-2 text-sm text-red-600">{{ $errors->first('file') }}</div>
                @endif
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <button type="button" class="px-4 py-2 bg-gray-500 text-white rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-gray-600 transition" x-on:click="$dispatch('close')">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-emerald-700 shadow-md transition">Importar Cartera</button>
            </div>
        </form>
        </x-modal>

        <x-modal name="admin-clientes-import" maxWidth="sm" focusable>
        <form method="POST" action="{{ route('admin.clientes.import') }}" enctype="multipart/form-data" class="p-6">
            @csrf
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Importar clientes</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Sube un archivo CSV exportado desde Excel. Requeridos: numero_servicio y nombre_cliente. Opcionales: telefono, tarifa, paquete, zona, ip, mac.</p>
            <div>
                <input type="file" name="file" accept=".csv,text/csv" class="block w-full text-sm">
                @if ($errors->has('file'))
                    <div class="mt-2 text-sm text-red-600">{{ $errors->first('file') }}</div>
                @endif
            </div>
            <div class="mt-3 flex items-center gap-2">
                <input id="telefono_nullable" type="checkbox" name="telefono_nullable" checked class="rounded">
                <label for="telefono_nullable" class="text-sm text-gray-700 dark:text-gray-300">Dejar teléfono en nulo si viene vacío</label>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" class="btn btn-secondary" x-on:click="$dispatch('close')">Cancelar</button>
                <button type="submit" class="btn btn-success">Importar</button>
            </div>
        </form>
        </x-modal>

        @php $rep = session('import_report'); @endphp
        @if ($rep)
        <x-modal name="admin-clientes-import-result" maxWidth="lg" focusable>
            <div class="p-6">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Resultado de la importación</h3>
                <div class="text-sm text-gray-700 dark:text-gray-300 mb-3">
                    Resumen:
                    <span class="ms-2">Creados: <strong class="text-green-600">{{ $rep['created'] ?? 0 }}</strong></span>,
                    <span class="ms-2">Actualizados: <strong class="text-blue-600">{{ $rep['updated'] ?? 0 }}</strong></span>,
                    <span class="ms-2">Omitidos: <strong class="text-amber-600">{{ $rep['skipped'] ?? 0 }}</strong></span>
                </div>

                <div class="space-y-4">
                    @if (!empty($rep['skipped_details']))
                        <div class="max-h-40 overflow-auto rounded border border-amber-200 dark:border-amber-900/50 p-3 bg-amber-50 dark:bg-amber-900/10">
                            <div class="text-xs font-bold mb-2 text-amber-800 dark:text-amber-400 uppercase tracking-wider">Registros omitidos:</div>
                            <ul class="list-disc ms-5 text-xs text-amber-700 dark:text-amber-300 space-y-1">
                                @foreach ($rep['skipped_details'] as $skip)
                                    <li>{{ $skip }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($rep['errors']))
                        <div class="max-h-64 overflow-auto rounded border border-red-200 dark:border-red-900/50 p-3 bg-red-50 dark:bg-red-900/10">
                            <div class="text-xs font-bold mb-2 text-red-800 dark:text-red-400 uppercase tracking-wider">Errores detectados (máx. 200):</div>
                            <ul class="list-disc ms-5 text-xs text-red-700 dark:text-red-300 space-y-1">
                                @foreach (array_slice($rep['errors'], 0, 200) as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                                @if (count($rep['errors']) > 200)
                                    <li class="font-bold">… y {{ count($rep['errors']) - 200 }} más</li>
                                @endif
                            </ul>
                        </div>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-2">
                            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            No se detectaron errores de procesamiento.
                        </p>
                    @endif
                </div>
                <div class="mt-4 flex justify-end">
                    <button type="button" class="btn btn-primary" x-on:click="$dispatch('close')">Cerrar</button>
                </div>
            </div>
        </x-modal>
        @endif

        <x-modal name="admin-clientes-edit" :show="$errors->clienteEdit->isNotEmpty()" maxWidth="lg" focusable>
        <form id="admin-clientes-edit-form" method="POST" action="{{ route('admin.clientes.edit') }}" class="p-6">
            @csrf
            <input type="hidden" name="id" x-model="form.id" value="{{ old('id') }}">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Editar cliente
            </h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Actualiza los datos del cliente seleccionado.
            </p>
            @if ($errors->clienteEdit->any())
                <div class="mt-3 mb-4 p-3 rounded bg-red-600 text-white text-sm">
                    {{ $errors->clienteEdit->first() }}
                </div>
            @endif

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="edit_numero_servicio" value="Número de Cliente" />
                    <x-text-input id="edit_numero_servicio" name="numero_servicio" type="number" class="mt-1 block w-full" x-model="form.numero_servicio" value="{{ old('numero_servicio') }}" required />
                    <x-input-error :messages="$errors->clienteEdit->get('numero_servicio')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_nombre_cliente" value="Nombre" />
                    <x-text-input id="edit_nombre_cliente" name="nombre_cliente" type="text" class="mt-1 block w-full" x-model="form.nombre_cliente" value="{{ old('nombre_cliente') }}" required />
                    <x-input-error :messages="$errors->clienteEdit->get('nombre_cliente')" class="mt-2" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="edit_domicilio" value="Dirección" />
                    <x-text-input id="edit_domicilio" name="domicilio" type="text" class="mt-1 block w-full" x-model="form.domicilio" value="{{ old('domicilio') }}" />
                    <x-input-error :messages="$errors->clienteEdit->get('domicilio')" class="mt-2" />
                </div>
                <input type="hidden" id="edit_comunidad" name="comunidad" x-model="form.comunidad" value="{{ old('comunidad') }}" />
                <div>
                    <x-input-label for="edit_telefono" value="Número Telefónico" />
                    <x-text-input id="edit_telefono" name="telefono" type="text" class="mt-1 block w-full" x-model="form.telefono" value="{{ old('telefono') }}" />
                    <x-input-error :messages="$errors->clienteEdit->get('telefono')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_uso" value="Uso" />
                    <select id="edit_uso" name="uso" class="form-select mt-1 w-full" x-model="form.uso">
                        <option value="">Selecciona una opción</option>
                        <option value="hogar">Hogar</option>
                        <option value="empresarial">Empresarial</option>
                        <option value="escolar">Escolar</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('uso')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_dispositivo" value="Dispositivo" />
                    <select id="edit_dispositivo" name="dispositivo" class="form-select mt-1 w-full" x-model="form.dispositivo">
                        <option value="">Selecciona una opción</option>
                        <option value="permanencia voluntaria">Permanencia voluntaria</option>
                        <option value="como dato">Como dato</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('dispositivo')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_tecnologia" value="Tecnología" />
                    <select id="edit_tecnologia" name="tecnologia" class="form-select mt-1 w-full" x-model="form.tecnologia" x-on:change="updateMegasEdit()">
                        <option value="">Selecciona una opción</option>
                        <option value="ina">INA (Inalámbrico)</option>
                        <option value="foi">FOI (Fibra óptica indirecta)</option>
                        <option value="fod">FOD (Fibra óptica directa)</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('tecnologia')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_tarifa" value="Costo de paquete" />
                    <select id="edit_tarifa" name="tarifa" class="form-select mt-1 w-full" x-model="form.tarifa" x-on:change="updateMegasEdit()">
                        <option value="">Selecciona una opción</option>
                        <option value="300.00">$300</option>
                        <option value="400.00">$400</option>
                        <option value="500.00">$500</option>
                        <option value="600.00">$600</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('tarifa')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_megas" value="Megas" />
                    <x-text-input id="edit_megas" name="megas" type="number" class="mt-1 block w-full" x-model="form.megas" value="{{ old('megas') }}" x-bind:readonly="editMegasReadonly" />
                    <x-input-error :messages="$errors->clienteEdit->get('megas')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_estado" value="Estado" />
                    <select id="edit_estado" name="estado_id" class="form-select mt-1 w-full" x-model="form.estado_id">
                        <option value="">Selecciona una opción</option>
                        <option value="1">Activado</option>
                        <option value="2">Desactivado</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('estado_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_estatus_servicio" value="Estatus de servicio" />
                    <select id="edit_estatus_servicio" name="estatus_servicio_id" class="form-select mt-1 w-full" x-model="form.estatus_servicio_id">
                        <option value="">Selecciona una opción</option>
                        <option value="1">Pagado</option>
                        <option value="2">Suspendido</option>
                        <option value="3">Cancelado</option>
                        <option value="4">Pendiente de pago</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('estatus_servicio_id')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>
                <button type="button" class="ms-3 btn btn-success" x-on:click.prevent="$dispatch('open-modal', 'admin-clientes-edit-confirm')">
                    Actualizar
                </button>
            </div>
        </form>
        </x-modal>

        <x-modal name="admin-clientes-edit-confirm" maxWidth="sm" focusable>
        <div class="p-5">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Confirmar actualización</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-4">¿Estás seguro de actualizar estos datos?</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-danger" x-on:click="$dispatch('close')">Cancelar</button>
                <button type="button" class="btn btn-primary" x-on:click="document.getElementById('admin-clientes-edit-form').submit()">Aceptar cambios</button>
            </div>
        </div>
        </x-modal>

        <x-modal name="admin-clientes-delete-confirm" maxWidth="sm" focusable>
        <div class="p-5">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Eliminar cliente</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-4">¿Seguro que deseas eliminar este cliente?</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-secondary" x-on:click="$dispatch('close')">Cancelar</button>
                <form method="POST" :action="`{{ route('admin.clientes.destroy', ':id') }}`.replace(':id', deleteId ?? '')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        Sí, eliminar
                    </button>
                </form>
            </div>
        </div>
        </x-modal>

        <x-modal name="admin-clientes-numeros-disponibles" maxWidth="lg" focusable>
            <div class="p-4">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Números Disponibles
                        </h3>
                        <div class="mt-1 flex items-center gap-3 text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                <span x-text="totalDisponibles"></span>&nbsp;disponibles
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">
                                1000 - <span x-text="ultimoNumero"></span>
                            </span>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <a :href="`{{ route('admin.clientes.numeros-disponibles.export') }}?rango_inicio=${rangoInicio || 1000}&rango_fin=${rangoFin || ultimoNumero}`" class="btn btn-success btn-sm flex items-center gap-1" title="Exportar a Excel">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Exportar
                        </a>
                        <button type="button" class="btn btn-primary btn-sm" x-on:click="$dispatch('close')">Cerrar</button>
                    </div>
                </div>

                <div class="bg-gray-50 dark:bg-gray-700/50 rounded p-2 mb-3">
                    <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400 mb-2">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Click para copiar
                    </div>
                    <!-- Búsqueda específica y Rango -->
                    <div class="flex flex-col gap-2">
                        <div class="flex items-center gap-2">
                            <div class="flex-1 relative">
                                <label class="block text-[10px] text-gray-500 uppercase font-bold mb-0.5">Buscar número</label>
                                <input 
                                    type="number" 
                                    x-model="busquedaNumero"
                                    x-on:input="filtrarNumeros()"
                                    placeholder="Número específico..."
                                    class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    min="1000"
                                />
                            </div>
                            <div class="w-24">
                                <label class="block text-[10px] text-gray-500 uppercase font-bold mb-0.5">Inicio</label>
                                <input 
                                    type="number" 
                                    x-model="rangoInicio"
                                    x-on:input.debounce.500ms="filtrarNumeros()"
                                    class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                    min="1000"
                                />
                            </div>
                            <div class="w-24">
                                <label class="block text-[10px] text-gray-500 uppercase font-bold mb-0.5">Fin</label>
                                <input 
                                    type="number" 
                                    x-model="rangoFin"
                                    x-on:input.debounce.500ms="filtrarNumeros()"
                                    :placeholder="ultimoNumero"
                                    class="w-full px-2 py-1 text-xs border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                        </div>
                        <div x-show="busquedaNumero || rangoInicio != 1000 || (rangoFin && rangoFin != ultimoNumero)" class="flex justify-end">
                            <button 
                                type="button"
                                x-on:click="busquedaNumero = ''; rangoInicio = 1000; rangoFin = ultimoNumero; filtrarNumeros()"
                                class="px-2 py-1 text-xs bg-gray-200 hover:bg-gray-300 text-gray-700 rounded transition-colors"
                            >
                                Limpiar filtros
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="max-h-64 overflow-y-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700/40 sticky top-0 z-10">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Número
                                    </th>
                                    <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Acción
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <template x-for="(item, index) in numerosFiltrados" :key="item.numero">
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors" :class="index % 2 === 0 ? 'bg-white dark:bg-gray-800' : 'bg-gray-50/50 dark:bg-gray-700/20'">
                                        <td class="px-3 py-2 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                            <span class="inline-flex items-center gap-1">
                                                <svg x-show="!item.esta_apartado" class="w-3 h-3 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                <svg x-show="item.esta_apartado" class="w-3 h-3 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                </svg>
                                                <span x-text="item.numero" :class="item.esta_apartado ? 'text-yellow-600 dark:text-yellow-400' : ''"></span>
                                                <span x-show="item.esta_apartado" class="ml-2 text-[10px] bg-yellow-100 text-yellow-800 px-1 rounded font-bold uppercase">Apartado</span>
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap text-sm text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <button 
                                                    type="button" 
                                                    class="inline-flex items-center gap-1 px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded transition-colors"
                                                    x-on:click="copiarNumero(item.numero)"
                                                    title="Copiar número"
                                                >
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path>
                                                    </svg>
                                                </button>

                                                <button 
                                                    x-show="!item.esta_apartado"
                                                    type="button" 
                                                    class="inline-flex items-center gap-1 px-2 py-1 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-medium rounded transition-colors"
                                                    x-on:click="apartarNumero(item.numero)"
                                                    title="Apartar número"
                                                >
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                    </svg>
                                                </button>

                                                <button 
                                                    x-show="item.esta_apartado"
                                                    type="button" 
                                                    class="inline-flex items-center gap-1 px-2 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded transition-colors"
                                                    x-on:click="liberarNumero(item.numero)"
                                                    title="Liberar número"
                                                >
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                
                                <tr x-show="numerosFiltrados.length === 0">
                                    <td colspan="2" class="px-3 py-8 text-center">
                                        <div class="flex flex-col items-center gap-2">
                                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <div class="text-gray-500 dark:text-gray-400 text-sm">
                                                <p class="font-medium" x-show="busquedaNumero">No se encontró el número <span x-text="busquedaNumero"></span></p>
                                                <p class="font-medium" x-show="!busquedaNumero">No hay números disponibles</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Paginación -->
                <div x-show="last_page > 1" class="mt-3 flex items-center justify-between">
                    <div class="text-xs text-gray-600 dark:text-gray-400">
                        Página <span x-text="current_page"></span> de <span x-text="last_page"></span>
                    </div>
                    <div class="flex gap-1">
                        <button 
                            type="button"
                            class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 rounded transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            x-on:click="cargarPagina(current_page - 1)"
                            :disabled="current_page === 1"
                        >
                            Anterior
                        </button>
                        <template x-for="page in Array.from({length: Math.min(5, last_page)}, (_, i) => i + 1)" :key="page">
                            <button 
                                type="button"
                                class="px-2 py-1 text-xs rounded transition-colors"
                                :class="page === current_page ? 'bg-blue-600 text-white' : 'bg-gray-100 hover:bg-gray-200 text-gray-700'"
                                x-on:click="cargarPagina(page)"
                                x-text="page"
                            ></button>
                        </template>
                        <button 
                            type="button"
                            class="px-2 py-1 text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 rounded transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            x-on:click="cargarPagina(current_page + 1)"
                            :disabled="current_page === last_page"
                        >
                            Siguiente
                        </button>
                    </div>
                </div>
            </div>
        </x-modal>

        <!-- Modal: Cargo extra -->
        <div x-show="ceModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
             @keydown.escape.window="ceModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-sm mx-4" @click.stop>
                <div class="flex items-center justify-between px-5 pt-5 pb-3 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-orange-100 text-orange-600">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Cargo extra</p>
                            <p class="text-xs text-gray-400" x-text="'#' + ceCliente.numero + ' · ' + ceCliente.nombre"></p>
                        </div>
                    </div>
                    <button @click="ceModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="px-5 py-4 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1">Monto extra ($)</label>
                        <input type="number" min="0" step="0.01" x-model="ceMonto"
                            placeholder="0.00"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm shadow-sm focus:border-orange-400 focus:ring focus:ring-orange-200">
                        <p class="text-xs text-gray-400 mt-1">Este importe se suma al cargo extra que ya tenga el cliente.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 mb-1">Descripción</label>
                        <input type="text" x-model="ceDescripcion" maxlength="255" required
                            placeholder="Ej: Reconexión, material, etc."
                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm shadow-sm focus:border-orange-400 focus:ring focus:ring-orange-200">
                    </div>
                    <div x-show="ceResultado" x-cloak
                        :class="ceResultado?.ok ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'"
                        class="border rounded-lg px-3 py-2 text-sm font-medium" x-text="ceResultado?.msg"></div>
                </div>
                <div class="px-5 pb-5 flex flex-col gap-2">
                    <button @click="guardarCargoExtra()"
                        :disabled="ceGuardando || !ceMonto || Number(ceMonto) <= 0 || !ceDescripcion.trim()"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-white text-sm font-semibold transition-all shadow disabled:opacity-50"
                        style="background:#f97316">
                        <span x-text="ceGuardando ? 'Guardando...' : 'Guardar cargo'"></span>
                    </button>
                    <button @click="ceModal = false"
                        class="w-full px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal: Próximo pago -->
        <div x-show="ppModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm"
             @keydown.escape.window="ppModal = false">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl w-full max-w-sm mx-4 overflow-hidden" @click.stop>

                <!-- Header con gradiente -->
                <div class="bg-gradient-to-r from-sky-500 to-blue-600 px-5 pt-5 pb-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sky-100 text-xs font-medium uppercase tracking-widest mb-0.5">Próximo pago</p>
                            <h3 class="text-white font-bold text-lg leading-tight" x-text="ppCliente.nombre"></h3>
                            <p class="text-sky-200 text-xs mt-0.5">
                                #<span x-text="ppCliente.numero"></span>
                                &nbsp;·&nbsp;Tarifa: $<span x-text="Number(ppCliente.tarifa).toFixed(2)"></span>
                            </p>
                        </div>
                        <button @click="ppModal = false" class="text-sky-200 hover:text-white transition-colors mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="px-5 py-5 space-y-4">

                    <!-- Estado: cargando -->
                    <div x-show="ppDeudaLoading" class="flex flex-col items-center justify-center py-6 gap-3">
                        <svg class="animate-spin w-8 h-8 text-sky-400" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span class="text-sm text-gray-400">Consultando deuda...</span>
                    </div>

                    <!-- Estado: al corriente -->
                    <div x-show="!ppDeudaLoading && ppDeuda && ppDeuda.pendiente <= 0"
                         class="flex flex-col items-center justify-center py-6 gap-2 text-center">
                        <span class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/40 text-green-500 mb-1">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <p class="font-semibold text-gray-800 dark:text-gray-100">Al corriente</p>
                        <p class="text-xs text-gray-400">Sin pagos pendientes este mes</p>
                    </div>

                    <!-- Estado: con deuda → campo editable -->
                    <div x-show="!ppDeudaLoading && ppDeuda && ppDeuda.pendiente > 0" class="space-y-3">
                        <!-- Monto calculado (chip) -->
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-gray-500 dark:text-gray-400">Monto calculado</span>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 px-2 py-0.5 rounded-full">
                                $<span x-text="Number(ppDeuda?.pendiente || 0).toFixed(2)"></span>
                            </span>
                        </div>

                        <!-- Input grande y prominente -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                                Ajustar monto a cobrar
                            </label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold text-xl">$</span>
                                <input type="number" step="0.01" min="0" x-model="ppMontoOverride"
                                    @input="ppMontoEditado = true"
                                    class="form-input pl-10 pr-4 w-full rounded-xl border-2 border-gray-200 dark:border-gray-700 shadow-sm focus:border-sky-400 focus:ring-0 text-2xl font-bold text-gray-800 dark:text-gray-100 py-3 bg-gray-50 dark:bg-gray-800"
                                    placeholder="0.00">
                            </div>
                            <div class="flex items-center justify-between mt-1.5">
                                <p class="text-xs text-gray-400">Monto base; el recargo se aplica por separado en Pagos</p>
                                <button type="button" @click="ppMontoOverride = montoBaseProximoPago(); ppMontoEditado = true"
                                    class="text-xs text-sky-500 hover:text-sky-700 font-medium">
                                    Restablecer
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                                Descripci&oacute;n del adeudo
                            </label>
                            <input type="text" maxlength="255" x-model="ppDescripcion"
                                class="form-input w-full rounded-xl border-2 border-gray-200 dark:border-gray-700 shadow-sm focus:border-sky-400 focus:ring-0 text-sm text-gray-800 dark:text-gray-100 bg-gray-50 dark:bg-gray-800"
                                placeholder="Ej. Adeuda desde septiembre">
                        </div>
                        <div>
                            <label for="pp-modificado-por" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                                Nombre de quien modifica <span class="text-red-500">*</span>
                            </label>
                            <input id="pp-modificado-por" name="modificado_por" type="text" required maxlength="150"
                                x-model="ppModificadoPor" x-ref="ppModificadoPor"
                                class="form-input w-full rounded-xl border-2 border-gray-200 dark:border-gray-700 shadow-sm focus:border-sky-400 focus:ring-0 text-sm text-gray-800 dark:text-gray-100 bg-gray-50 dark:bg-gray-800"
                                placeholder="Escribe tu nombre">
                        </div>
                    </div>

                    <!-- Resultado -->
                    <div x-show="ppResultado" x-cloak
                        :class="ppResultado?.ok ? 'bg-green-50 border-green-200 text-green-700 dark:bg-green-900/20 dark:text-green-400' : 'bg-red-50 border-red-200 text-red-700 dark:bg-red-900/20 dark:text-red-400'"
                        class="border rounded-xl px-4 py-2.5 text-sm font-medium flex items-center gap-2">
                        <span x-show="ppResultado?.ok">✓</span>
                        <span x-show="!ppResultado?.ok">✕</span>
                        <span x-text="ppResultado?.msg"></span>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 pb-5 flex gap-2">
                    <button @click="ppModal = false"
                        class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors font-medium">
                        Cancelar
                    </button>
                    <button type="button" @click="guardarProximoPago()" :disabled="ppGuardando || ppDeudaLoading"
                        style="background-color: #0284c7; color: #ffffff;"
                        class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 text-white text-sm font-semibold hover:bg-sky-700 active:scale-95 transition-all shadow disabled:opacity-50">
                        <svg x-show="ppGuardando" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span x-text="ppGuardando ? 'Guardando...' : 'Guardar'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function clientesAdminComponent() {
            return {
                selected: null,
                isLoading: false,
                numerosDisponibles: [],
                numerosFiltrados: [],
                totalDisponibles: 0,
                ultimoNumero: 0,
                current_page: 1,
                last_page: 1,
                busquedaNumero: '',
                rangoInicio: 1000,
                rangoFin: null,
                busquedaActual: '',
                isNuevoCliente: true,
                deleteId: null,
                // --- Cargo extra ---
                ceModal: false,
                ceCliente: {},
                ceMonto: '',
                ceDescripcion: '',
                ceGuardando: false,
                ceResultado: null,
                abrirCargoExtra(data) {
                    this.ceCliente = data;
                    // El campo es el importe NUEVO a sumar, nunca el saldo que
                    // ya existe. Así un cargo de $100 sobre uno de $600 termina
                    // en $700, en vez de reemplazarlo por $100.
                    this.ceMonto = '';
                    this.ceDescripcion = '';
                    this.ceResultado = null;
                    this.ceGuardando = false;
                    this.ceModal = true;
                },
                async guardarCargoExtra() {
                    if (this.ceGuardando) return;
                    this.ceGuardando = true;
                    this.ceResultado = null;
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    try {
                        const r = await fetch(this.ceCliente.url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                            body: JSON.stringify({ monto: parseFloat(this.ceMonto) || 0, descripcion: this.ceDescripcion })
                        });
                        const j = await r.json();
                        if (r.ok && j.ok) {
                            this.ceResultado = { ok: true, msg: `✓ Cargo agregado. Total de cargos extra: $${j.monto}` };
                        } else {
                            this.ceResultado = { ok: false, msg: 'Error al guardar' };
                        }
                    } catch (_) {
                        this.ceResultado = { ok: false, msg: 'Error de conexión' };
                    }
                    this.ceGuardando = false;
                },
                // --- Próximo pago ---
                ppModal: false,
                ppCliente: {},
                ppPeriodo: '',
                ppMonto: '',
                ppDeuda: null,
                ppDeudaLoading: false,
                ppMontoOverride: '',
                ppMontoEditado: false,
                ppCargaId: 0,
                ppDescripcion: '',
                ppModificadoPor: '',
                ppGuardando: false,
                ppResultado: null,
                montoBaseProximoPago() {
                    const pendiente = Number(this.ppDeuda?.pendiente || 0);
                    const recargo = Number(this.ppDeuda?.recargo || 0);
                    return Math.max(0, Math.round((pendiente - recargo) * 100) / 100);
                },
                abrirProximoPago(data) {
                    this.ppCliente      = data;
                    this.ppPeriodo      = data.actualPeriodo || '';
                    this.ppMonto        = data.actualMonto !== '' ? data.actualMonto : data.tarifa;
                    this.ppDeuda        = null;
                    this.ppMontoOverride = '';
                    this.ppMontoEditado = false;
                    this.ppDescripcion   = data.actualDescripcion || '';
                    this.ppModificadoPor = '';
                    this.ppResultado    = null;
                    this.ppGuardando    = false;
                    this.ppModal        = true;
                    // Cargar deuda actual
                    const cargaId = ++this.ppCargaId;
                    this.ppDeudaLoading = true;
                    fetch(`{{ route('admin.pagos.deuda') }}?numero=${data.numero}`, {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(j => {
                        if (cargaId === this.ppCargaId && j.ok) {
                            this.ppDeuda = j;
                            this.ppPeriodo = j.hasta_periodo;
                            if (j.pendiente > 0 && !this.ppMontoEditado) this.ppMontoOverride = this.montoBaseProximoPago();
                            if (j.descripcion_manual) this.ppDescripcion = j.descripcion_manual;
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        if (cargaId === this.ppCargaId) this.ppDeudaLoading = false;
                    });
                },
                async guardarProximoPago() {
                    if (this.ppGuardando) return;
                    const modificadoPor = String(this.ppModificadoPor || '').trim();
                    if (!modificadoPor) {
                        this.ppResultado = { ok: false, msg: 'Escribe el nombre de quien modifica el adeudo.' };
                        this.$refs.ppModificadoPor.focus();
                        this.$refs.ppModificadoPor.reportValidity();
                        return;
                    }
                    if (!this.$refs.ppModificadoPor.reportValidity()) return;
                    this.ppGuardando = true;
                    this.ppResultado = null;
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const montoFijado = this.ppMontoOverride !== '' ? Number(this.ppMontoOverride) : null;
                    // Si fijó monto y no eligió período, aplica al mes en curso
                    // (es el pago que el cliente está por hacer).
                    let periodo = this.ppPeriodo || null;
                    if (montoFijado !== null && !periodo) {
                        const hoy = new Date();
                        periodo = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0');
                    }
                    try {
                        const r = await fetch(this.ppCliente.url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                            body: JSON.stringify({
                                proximo_pago:       periodo,
                                proximo_pago_monto: montoFijado,
                                adeudo_descripcion: this.ppDescripcion,
                                modificado_por: modificadoPor,
                            })
                        });
                        const j = await r.json();
                        if (r.ok && j?.ok) {
                            this.ppResultado = { ok: true, msg: '✓ Guardado correctamente' };
                            setTimeout(() => { this.ppModal = false; }, 900);
                        } else {
                            this.ppResultado = { ok: false, msg: j?.message || 'Error al guardar' };
                        }
                    } catch (_) {
                        this.ppResultado = { ok: false, msg: 'Error de conexión' };
                    }
                    this.ppGuardando = false;
                },
                limpiarProximoPago() {
                    this.ppPeriodo       = '';
                    this.ppMonto         = this.ppCliente.tarifa;
                    this.ppMontoOverride = this.montoBaseProximoPago() || '';
                },
                // ---
                createMegasReadonly: false,
                editMegasReadonly: false,
                form: { id: null, numero_servicio: '', nombre_cliente: '', domicilio: '', comunidad: '', telefono: '', uso: '', megas: '', tecnologia: '', dispositivo: '', tarifa: '', estado_id: '', estatus_servicio_id: '' },
                selectRow(row) {
                    this.selected = row.id;
                    this.form = {
                        id: row.id,
                        numero_servicio: row.numero_servicio ?? '',
                        nombre_cliente: row.nombre_cliente ?? '',
                        domicilio: row.domicilio ?? '',
                        comunidad: row.comunidad ?? '',
                        telefono: row.telefono ?? '',
                        uso: row.uso ?? '',
                        megas: row.megas ?? '',
                        tecnologia: row.tecnologia ?? '',
                        dispositivo: row.dispositivo ?? '',
                        tarifa: row.tarifa ?? '',
                        estado_id: row.estado_id ?? '',
                        estatus_servicio_id: row.estatus_servicio_id ?? '',
                    };
                },
                parseCost(val) {
                    if (!val) return null;
                    if (typeof val === 'string') val = parseFloat(val);
                    return Math.round(val);
                },
                assignMegas(costo, tecnologia) {
                    const c = this.parseCost(costo);
                    const t = (tecnologia || '').toUpperCase();
                    const validC = [300, 400, 500, 600];
                    const validT = ['FOD', 'FOI', 'INA'];
                    if (!validC.includes(c) || !validT.includes(t)) return null;
                    const matrix = {
                        300: { FOD: 30, FOI: 20, INA: 12 },
                        400: { FOD: 50, FOI: 30, INA: 20 },
                        500: { FOD: 70, FOI: 40, INA: 30 },
                        600: { FOD: 100, FOI: 50, INA: 40 },
                    };
                    return matrix[c][t];
                },
                updateMegasCreate() {
                    const costo = this.$refs.createTarifa?.value;
                    const tec = this.$refs.createTecnologia?.value;
                    const m = this.assignMegas(costo, tec);
                    if (m !== null && this.$refs.createMegas) {
                        this.$refs.createMegas.value = m;
                        this.createMegasReadonly = true;
                    } else {
                        this.createMegasReadonly = false;
                    }
                },
                updateMegasEdit() {
                    const m = this.assignMegas(this.form.tarifa, this.form.tecnologia);
                    if (m !== null) {
                        this.form.megas = m;
                        this.editMegasReadonly = true;
                    } else {
                        this.editMegasReadonly = false;
                    }
                },
                openEdit() {
                    if (this.form.id) this.$dispatch('open-modal', 'admin-clientes-edit')
                },
                cargarNumerosDisponibles() {
                    const url = new URL('{{ route("admin.clientes.numeros-disponibles") }}', window.location.origin);
                    if (this.rangoInicio) url.searchParams.set('rango_inicio', this.rangoInicio);
                    if (this.rangoFin) url.searchParams.set('rango_fin', this.rangoFin);

                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            this.numerosDisponibles = data.numeros;
                            this.numerosFiltrados = [...data.numeros];
                            this.totalDisponibles = data.total;
                            this.ultimoNumero = data.ultimoNumero;
                            this.rangoInicio = data.rango_inicio;
                            this.rangoFin = data.rango_fin;
                            this.current_page = data.current_page;
                            this.last_page = data.last_page;
                            this.busquedaActual = data.busqueda || '';
                        })
                        .catch(error => {
                            console.error('Error al cargar números disponibles:', error);
                        });
                },
                copiarNumero(numero) {
                    navigator.clipboard.writeText(numero).then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Copiado!',
                            text: 'Número ' + numero + ' copiado al portapapeles',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }).catch(err => {
                        console.error('Error al copiar:', err);
                    });
                },
                apartarNumero(numero) {
                    Swal.fire({
                        title: '¿Deseas apartar este número?',
                        text: "El número " + numero + " quedará reservado.",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Sí, apartar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('{{ route("admin.clientes.numeros-disponibles.apartar") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ numero: numero })
                            })
                            .then(response => response.json())
                            .then(data => {
                                this.filtrarNumeros();
                                Swal.fire('¡Apartado!', data.message, 'success');
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                Swal.fire('Error', 'No se pudo apartar el número', 'error');
                            });
                        }
                    });
                },
                liberarNumero(numero) {
                    Swal.fire({
                        title: '¿Deseas liberar este número?',
                        text: "El número " + numero + " volverá a estar disponible.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Sí, liberar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('{{ route("admin.clientes.numeros-disponibles.liberar") }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({ numero: numero })
                            })
                            .then(response => response.json())
                            .then(data => {
                                this.filtrarNumeros();
                                Swal.fire('¡Liberado!', data.message, 'success');
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                Swal.fire('Error', 'No se pudo liberar el número', 'error');
                            });
                        }
                    });
                },
                cargarPagina(page) {
                    const url = new URL('{{ route("admin.clientes.numeros-disponibles") }}', window.location.origin);
                    url.searchParams.set('page', page);
                    if (this.busquedaNumero) url.searchParams.set('busqueda', this.busquedaNumero);
                    if (this.rangoInicio) url.searchParams.set('rango_inicio', this.rangoInicio);
                    if (this.rangoFin) url.searchParams.set('rango_fin', this.rangoFin);
                    
                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            this.numerosDisponibles = data.numeros;
                            this.numerosFiltrados = [...data.numeros];
                            this.totalDisponibles = data.total;
                            this.ultimoNumero = data.ultimoNumero;
                            this.current_page = data.current_page;
                            this.last_page = data.last_page;
                            this.busquedaActual = data.busqueda || '';
                        })
                        .catch(error => {
                            console.error('Error al cargar números disponibles:', error);
                        });
                },
                filtrarNumeros() {
                    const url = new URL('{{ route("admin.clientes.numeros-disponibles") }}', window.location.origin);
                    if (this.busquedaNumero) url.searchParams.set('busqueda', this.busquedaNumero);
                    if (this.rangoInicio) url.searchParams.set('rango_inicio', this.rangoInicio);
                    if (this.rangoFin) url.searchParams.set('rango_fin', this.rangoFin);
                    url.searchParams.set('page', 1);
                    
                    fetch(url)
                        .then(response => response.json())
                        .then(data => {
                            this.numerosDisponibles = data.numeros;
                            this.numerosFiltrados = [...data.numeros];
                            this.totalDisponibles = data.total;
                            this.ultimoNumero = data.ultimoNumero;
                            this.current_page = data.current_page;
                            this.last_page = data.last_page;
                            this.busquedaActual = data.busqueda || '';
                        })
                        .catch(error => {
                            console.error('Error al filtrar números:', error);
                        });
                }
            }
        }
    </script>
</x-app-layout>
