<x-app-tecnico-layout title="Clientes">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Clientes') }}
        </h2>
    </x-slot>

    <div class="py-5 sm:py-8" id="clientes-view" x-data="{
        selected: null,
        isLoading: false,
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
        // Tarjeta Editar (el técnico solo cambia IP y MAC)
        editar: @js($errors->clienteEdit->isNotEmpty()
            ? ['id' => old('id'), 'numero_servicio' => old('ref_numero', ''), 'nombre_cliente' => old('ref_nombre', ''), 'telefono' => old('ref_telefono', ''), 'ip' => old('ip', ''), 'mac' => old('mac', '')]
            : ['id' => null, 'numero_servicio' => '', 'nombre_cliente' => '', 'telefono' => '', 'ip' => '', 'mac' => '']),
        abrirEditar(row) {
            this.editar = {
                id: row.id,
                numero_servicio: row.numero_servicio ?? '',
                nombre_cliente: row.nombre_cliente ?? '',
                telefono: row.telefono ?? '',
                ip: row.ip ?? '',
                mac: row.mac ?? '',
            };
            this.$dispatch('open-modal', 'tecnico-clientes-editar');
        },
        formatearMac(valor) {
            const limpio = String(valor || '').replace(/[^0-9a-fA-F]/g, '').slice(0, 12);
            return limpio.match(/.{1,2}/g)?.join(':') || limpio;
        }
    }">
        @if (session('status') === 'cliente-actualizado')
            <div x-data x-init="Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cliente actualizado correctamente.' })"></div>
        @endif
        <div class="max-w-none w-full mx-auto px-3 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <div class="mb-4 sm:mb-5">
                <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 mb-0">Clientes</h1>
                <p class="text-sm text-gray-500 mt-1 mb-0">
                    Busca un cliente para ver sus datos o actualizar su IP y MAC.
                    @if ($clientes->total() > 0)
                        <span class="whitespace-nowrap">· {{ number_format($clientes->total()) }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}</span>
                    @endif
                </p>
            </div>

            <div class="mb-4">
                <form action="{{ route('tecnico.clientes.index') }}" method="GET" role="search"
                      class="flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-2 m-0" x-on:submit="isLoading = true">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Nombre, número o teléfono" aria-label="Buscar por nombre, número o teléfono" class="form-input rounded-md border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600 text-sm py-1 w-full lg:w-auto lg:flex-1 lg:min-w-[14rem]">
                    <select name="tec" aria-label="Filtrar por rango" class="form-select rounded-md border-gray-300 text-sm py-1 px-2 w-full lg:!w-52 lg:flex-none">
                        <option value="">Filtrar por rango</option>
                        <option value="ina" {{ request('tec') === 'ina' ? 'selected' : '' }}>INA (1000–4200)</option>
                        <option value="foi" {{ request('tec') === 'foi' ? 'selected' : '' }}>FOI (4800–5999)</option>
                        <option value="fod" {{ request('tec') === 'fod' ? 'selected' : '' }}>FOD (6000+)</option>
                    </select>
                    {{-- Filtro por dirección (domicilio, comunidad o zona), con sugerencias de lo ya capturado --}}
                    <input type="text" name="dir" value="{{ request('dir') }}" list="tecnico-clientes-direcciones" autocomplete="off"
                        placeholder="Dirección, comunidad o zona"
                        aria-label="Filtrar por dirección, comunidad o zona"
                        title="Ej. Pozo Hondo: muestra todos los clientes con esa dirección"
                        class="form-input rounded-md border-gray-300 shadow-sm focus:border-green-600 focus:ring-green-600 text-sm py-1 w-full lg:w-auto lg:flex-1 lg:min-w-[14rem]">
                    <datalist id="tecnico-clientes-direcciones">
                        @foreach(($direcciones ?? []) as $direccion)
                            <option value="{{ $direccion }}"></option>
                        @endforeach
                    </datalist>
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-success btn-sm flex-1 lg:flex-none lg:px-4">Buscar</button>
                        @if(request('q') || request('tec') || request('dir'))
                            <a href="{{ route('tecnico.clientes.index') }}" class="btn btn-outline-secondary btn-sm flex-1 lg:flex-none lg:px-4" style="text-decoration: none;">Limpiar</a>
                        @endif
                    </div>
                </form>

                {{-- Botones "Buscar historial" e "Historial" ocultos para el técnico
                <button type="button" class="btn btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'tecnico-clientes-historial-buscar')">Buscar historial</button>
                <a :href="selected ? '{{ route('tecnico.clientes.historial', ['numero' => '__NUM__']) }}'.replace('__NUM__', form.numero_servicio ?? '') : '#'" :class="selected ? 'btn btn-info' : 'btn btn-secondary opacity-50'" :aria-disabled="!selected">Historial</a>
                --}}
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm rounded-lg border border-gray-200/70">
                <div class="p-3 sm:p-6 text-gray-900 dark:text-gray-100">
                    <style>.skel{position:relative;overflow:hidden;background-color:rgba(229,231,235,1);border-radius:4px}.skel::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(255,255,255,.5),transparent);animation:skel-shimmer 1.4s infinite}@keyframes skel-shimmer{100%{transform:translateX(100%)}}
                        /* Targets grandes para uso vía AnyDesk (mouse impreciso/lag remoto) */
                        #clientes-view input.form-input,
                        #clientes-view select.form-select {
                            min-height: 2.75rem;
                            font-size: 0.95rem;
                            padding-top: 0.5rem;
                            padding-bottom: 0.5rem;
                        }
                        #clientes-view .btn { min-height: 2.75rem; }
                        #clientes-view table td.h-10,
                        #clientes-view table th.h-10 { height: auto; min-height: 3rem; padding-top: 0.85rem; padding-bottom: 0.85rem; }
                        /* .px-4 de Bootstrap (1.5rem !important) pisa al de Tailwind (1rem): se deja en 1rem para que la tabla quepa en laptops (1440 px) */
                        #clientes-view table td.h-10,
                        #clientes-view table th.h-10 { padding-left: 1rem !important; padding-right: 1rem !important; }

                        /* Punto de pago con la regla de Cortes: verde al corriente, amarillo solo el mes en curso, rojo por cortar */
                        #clientes-view .cliente-con-punto { display: flex; align-items: flex-start; gap: 0.5rem; }
                        #clientes-view .punto-pago { flex-shrink: 0; width: 0.5rem; height: 0.5rem; margin-top: 0.375rem; border-radius: 9999px; }
                        #clientes-view .punto-pago.al-corriente { background-color: #16a34a; }
                        #clientes-view .punto-pago.mes-actual { background-color: #f59e0b; }
                        #clientes-view .punto-pago.corte { background-color: #dc2626; }

                        /* En celular: texto de 16px en campos para que iOS no haga zoom al escribir */
                        @media (max-width: 640px) {
                            #clientes-view input.form-input,
                            #clientes-view select.form-select { font-size: 1rem; }
                            #clientes-view .btn { font-size: 0.875rem; padding: 0.5rem 0.75rem; }
                        }
                    </style>

                    {{-- Tarjetas: solo móvil --}}
                    <div class="sm:hidden space-y-3" x-show="!isLoading">
                        @forelse ($clientes as $c)
                            <div x-on:click="selectRow(@js(['id' => $c->id, 'numero_servicio' => $c->numero_servicio, 'nombre_cliente' => $c->nombre_cliente, 'domicilio' => $c->domicilio, 'comunidad' => $c->comunidad, 'telefono' => $c->telefono, 'uso' => $c->uso, 'tecnologia' => $c->tecnologia, 'dispositivo' => $c->dispositivo, 'megas' => $c->megas, 'tarifa' => $c->tarifa, 'estado_id' => $c->estado_id, 'estatus_servicio_id' => $c->estatus_servicio_id]))"
                                 :class="selected === {{ $c->id }} ? 'ring-2 ring-indigo-400 bg-indigo-50 dark:bg-gray-700/40' : 'bg-white dark:bg-gray-800'"
                                 class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 shadow-sm cursor-pointer">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="cliente-con-punto">
                                        @include('tecnico.partials.punto-pago', ['estado' => $c->punto_pago])
                                        <div>
                                            <div class="font-semibold text-sm">{{ $c->nombre_cliente }}</div>
                                            @include('tecnico.partials.estado-pago', ['u' => $c])
                                        </div>
                                    </div>
                                    <span class="text-xs font-medium text-gray-500">#{{ $c->numero_servicio }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs text-gray-600 dark:text-gray-300 mb-3">
                                    <div><span class="text-gray-400">Tel:</span> {{ $c->telefono ?? '—' }}</div>
                                    <div><span class="text-gray-400">Paquete:</span> {{ $c->tarifa ? '$' . number_format((float) $c->tarifa, 2) : '—' }}</div>
                                    <div class="col-span-2"><span class="text-gray-400">IP:</span> <span class="font-mono">@include('tecnico.partials.ip-enlace', ['ip' => $c->ip])</span></div>
                                    <div class="col-span-2"><span class="text-gray-400">MAC:</span> <span class="font-mono">{{ $c->mac ?: '—' }}</span></div>
                                    <div class="col-span-2"><span class="text-gray-400">Dirección:</span> {{ $c->domicilio ?? '—' }}</div>
                                </div>
                                <div class="flex items-center justify-end">
                                    <button type="button" class="btn btn-success btn-sm"
                                        x-on:click.stop="abrirEditar(@js(['id' => $c->id, 'numero_servicio' => $c->numero_servicio, 'nombre_cliente' => $c->nombre_cliente, 'telefono' => $c->telefono, 'ip' => $c->ip, 'mac' => $c->mac]))">Editar</button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-sm text-gray-500 py-6">No hay clientes.</div>
                        @endforelse
                    </div>

                    {{-- Tabla: tablet/desktop --}}
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700/40">
                                <tr>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Número</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nombre</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Dirección</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Teléfono</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">MAC / IP</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Paquete</th>
                                    <th class="h-10 px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Editar</th>
                                </tr>
                            </thead>
                            <tbody x-show="isLoading" class="bg-white dark:bg-gray-800 divide-y divide-gray-200" x-cloak>
                                @foreach(range(1,8) as $i)
                                <tr>@foreach(range(1,7) as $j)<td class="h-10 px-4 py-2"><div class="skel h-4 w-full"></div></td>@endforeach</tr>
                                @endforeach
                            </tbody>
                            <tbody x-show="!isLoading" class="bg-white dark:bg-gray-800 divide-y divide-gray-200">
                                @forelse ($clientes as $c)
                                    <tr x-on:click="selectRow(@js(['id' => $c->id, 'numero_servicio' => $c->numero_servicio, 'nombre_cliente' => $c->nombre_cliente, 'domicilio' => $c->domicilio, 'comunidad' => $c->comunidad, 'telefono' => $c->telefono, 'uso' => $c->uso, 'tecnologia' => $c->tecnologia, 'dispositivo' => $c->dispositivo, 'megas' => $c->megas, 'tarifa' => $c->tarifa, 'estado_id' => $c->estado_id, 'estatus_servicio_id' => $c->estatus_servicio_id]))" :class="selected === {{ $c->id }} ? 'bg-indigo-50 dark:bg-gray-700/40' : ''" class="cursor-pointer hover:bg-gray-50">
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm">{{ $c->numero_servicio }}</td>
                                        <td class="h-10 px-4 py-2 text-sm min-w-[15rem]">
                                            <div class="cliente-con-punto">
                                                @include('tecnico.partials.punto-pago', ['estado' => $c->punto_pago])
                                                <div>
                                                    <div class="font-medium text-gray-900">{{ $c->nombre_cliente }}</div>
                                                    @include('tecnico.partials.estado-pago', ['u' => $c])
                                                </div>
                                            </div>
                                        </td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm">{{ $c->domicilio ?? '—' }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm">{{ $c->telefono ?? '—' }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm font-mono">
                                            <div>{{ $c->mac ?: '—' }}</div>
                                            <div class="text-xs text-gray-500 mt-0.5">@include('tecnico.partials.ip-enlace', ['ip' => $c->ip, 'vacio' => 'Sin IP'])</div>
                                        </td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm">{{ $c->tarifa ? '$' . number_format((float) $c->tarifa, 2) : '—' }}</td>
                                        <td class="h-10 px-4 py-2 whitespace-nowrap text-sm text-center">
                                            <button type="button" class="btn btn-success btn-sm"
                                                x-on:click.stop="abrirEditar(@js(['id' => $c->id, 'numero_servicio' => $c->numero_servicio, 'nombre_cliente' => $c->nombre_cliente, 'telefono' => $c->telefono, 'ip' => $c->ip, 'mac' => $c->mac]))">Editar</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">No hay clientes.</td></tr>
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

        {{-- Modal Editar: el técnico solo puede cambiar IP y MAC --}}
        <x-modal name="tecnico-clientes-editar" :show="$errors->clienteEdit->isNotEmpty()" maxWidth="lg" focusable>
            <form method="POST" action="{{ route('tecnico.clientes.edit') }}" class="p-6">
                @csrf
                <input type="hidden" name="id" :value="editar.id">
                {{-- Solo para volver a mostrar número y nombre si hubiera un error; el servidor los ignora --}}
                <input type="hidden" name="ref_numero" :value="editar.numero_servicio">
                <input type="hidden" name="ref_nombre" :value="editar.nombre_cliente">
                <input type="hidden" name="ref_telefono" :value="editar.telefono">

                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-1">Editar cliente</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Solo puedes actualizar la IP y la MAC del cliente.</p>
                @if ($errors->clienteEdit->any())
                    <div class="mt-3 mb-4 p-3 rounded bg-red-600 text-white text-sm">{{ $errors->clienteEdit->first() }}</div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label value="Número de Cliente" />
                        <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="editar.numero_servicio"></p>
                    </div>
                    <div>
                        <x-input-label value="Nombre" />
                        <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="editar.nombre_cliente"></p>
                    </div>
                    {{-- Teléfono: solo lectura, igual que número y nombre (no se envía al guardar) --}}
                    <div class="sm:col-span-2">
                        <x-input-label value="Número Telefónico" />
                        <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="editar.telefono || '—'"></p>
                    </div>
                    <div>
                        <x-input-label for="lista_edit_ip" value="IP" />
                        <x-text-input id="lista_edit_ip" name="ip" type="text" class="mt-1 block w-full" x-model="editar.ip" />
                    </div>
                    <div>
                        <x-input-label for="lista_edit_mac" value="MAC" />
                        <x-text-input id="lista_edit_mac" name="mac" type="text" class="mt-1 block w-full" maxlength="17" placeholder="AA:BB:CC:DD:EE:FF"
                            x-bind:value="editar.mac"
                            x-on:input="editar.mac = formatearMac($event.target.value); $event.target.value = editar.mac" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                    <button type="submit" class="btn btn-success">Guardar cambios</button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Buscar Historial --}}
        <x-modal name="tecnico-clientes-historial-buscar" maxWidth="sm" focusable>
            <form method="GET" action="{{ route('tecnico.clientes.historial.buscar') }}" class="p-6">
                <h3 class="text-lg font-medium">Buscar historial</h3>
                <x-input-label for="historial_q" value="Número o nombre" />
                <x-text-input id="historial_q" name="q" type="text" class="mt-1 block w-full" placeholder="Ej. 122" required />
                <div class="mt-6 flex justify-end">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                    <button type="submit" class="ms-3 btn btn-primary">Buscar</button>
                </div>
            </form>
        </x-modal>
    </div>
</x-app-tecnico-layout>
