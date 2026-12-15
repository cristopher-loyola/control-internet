<x-app-contrataciones-layout title="Clientes">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Clientes') }}
        </h2>
    </x-slot>

    <div id="contr-clientes" x-data="{
        selected: null,
        createMegasReadonly: false,
        editMegasReadonly: false,
        isNuevoCliente: true,
        isLoading: false,
        form: { id: null, numero_servicio: '', nombre_cliente: '', domicilio: '', comunidad: '', telefono: '', uso: '', megas: '', tecnologia: '', dispositivo: '', tarifa: '', estado_id: '', estatus_servicio_id: '' },
        selectRow(row) {
            this.selected = row.id;
            this.form = {
                id: row.id ?? null,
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
        assignMegas(costo, tecnologia) {
            let c = costo;
            if (c && typeof c === 'string') c = parseFloat(c);
            c = c ? Math.round(c) : null;
            
            const t = (tecnologia || '').toUpperCase();
            const validC = [300, 400, 500, 600];
            const validT = ['FOD', 'FOI', 'INA'];
            
            if (!validC.includes(c) || !validT.includes(t)) return null;
            
            const matrix = {
                300: { FOD: 30, FOI: 20, INA: 10 },
                400: { FOD: 30, FOI: 20, INA: 12 },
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
        }
    }" x-init="Alpine.store('contrataciones', { isNuevoCliente: true })">
        <style>
            /* ===== Clientes de Contrataciones: tarjetas en celular/tablet, tabla en escritorio (xl) =====
               Medidas en CSS propio: Bootstrap define p-*, px-*, gap-* y márgenes de ul/dl/dd con
               !important u otros valores y pisan a Tailwind. */
            #contr-clientes { padding: 1rem; }
            #contr-clientes .cc-barra { display: flex; flex-direction: column; gap: .75rem; margin-bottom: 1rem; }
            #contr-clientes .cc-buscar { display: grid; grid-template-columns: 1fr auto auto; gap: .5rem; margin: 0; }
            #contr-clientes .cc-buscar .cc-q { grid-column: 1 / -1; }
            #contr-clientes .cc-campo { width: 100%; min-height: 2.5rem; border-radius: .5rem; border-color: #d1d5db; }
            #contr-clientes .cc-acciones { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; }
            #contr-clientes .cc-acciones .btn, #contr-clientes .cc-buscar .btn { min-height: 2.5rem; white-space: nowrap; }
            #contr-clientes .cc-aviso { margin-bottom: 1rem; padding: .625rem .875rem; border-radius: .5rem; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: .875rem; }

            /* Tarjetas */
            #contr-clientes .cc-tarjetas { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: 1fr; gap: .75rem; }
            #contr-clientes .cc-tarjeta { padding: .875rem 1rem; border: 1px solid #E6E6E6; border-radius: .75rem; background: #fff; }
            #contr-clientes .cc-tarjeta-cabeza { display: flex; align-items: flex-start; gap: .5rem; }
            #contr-clientes .cc-tarjeta-cabeza .punto-pago { margin-top: .4375rem; }
            #contr-clientes .cc-nombre { flex: 1; min-width: 0; color: #151615; font-weight: 600; font-size: .9375rem; line-height: 1.35; text-decoration: none; }
            #contr-clientes .cc-numero { flex-shrink: 0; color: #6b7280; font-size: .8125rem; font-variant-numeric: tabular-nums; }
            #contr-clientes .cc-datos { display: grid; grid-template-columns: 4.75rem 1fr; gap: .25rem .75rem; margin: .625rem 0 0; font-size: .8125rem; }
            #contr-clientes .cc-datos dt { margin: 0; color: #6b7280; font-weight: 400; }
            #contr-clientes .cc-datos dd { margin: 0; color: #151615; min-width: 0; overflow-wrap: anywhere; }
            #contr-clientes .cc-tarjeta-acciones { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .75rem; }
            #contr-clientes .cc-tarjeta-acciones .btn { min-height: 2.5rem; display: inline-flex; align-items: center; justify-content: center; }
            #contr-clientes .cc-tel { color: inherit; text-decoration: underline !important; text-decoration-color: #d1d5db !important; text-underline-offset: 2px; }
            #contr-clientes .cc-vacio { padding: 2rem 1rem; text-align: center; color: #6b7280; font-size: .875rem; }

            /* Tabla */
            #contr-clientes .cc-tabla th, #contr-clientes .cc-tabla td { padding: .625rem .75rem !important; vertical-align: middle; }
            #contr-clientes .cc-tabla th { font-size: .6875rem; font-weight: 500; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
            #contr-clientes .cc-nombre-celda { display: flex; align-items: center; gap: .5rem; max-width: 16rem; }
            #contr-clientes .cc-sub { margin-top: .125rem; font-size: .75rem; color: #6b7280; }
            #contr-clientes .cc-fila-acciones { display: flex; gap: .375rem; justify-content: flex-end; }

            .skel{position:relative;overflow:hidden;background-color:rgba(229,231,235,var(--tw-bg-opacity,1));border-radius:4px}
            .skel::after{content:"";position:absolute;inset:0;transform:translateX(-100%);background:linear-gradient(90deg,transparent,rgba(255,255,255,.5),transparent);animation:skel-shimmer 1.4s infinite}
            @keyframes skel-shimmer{100%{transform:translateX(100%)}}
            @media (prefers-reduced-motion:reduce){.skel::after{animation:none}}

            /* El acomodo depende del ancho del panel (no de la pantalla): con el menú lateral abierto
               una tablet deja poco espacio. Sin soporte de container queries queda en una columna, usable. */
            #contr-clientes .cc-contenedor { container-type: inline-size; }
            #contr-clientes .cc-solo-escritorio { display: none; }
            @media (min-width: 640px) { #contr-clientes { padding: 1.5rem; } }
            @container (min-width: 560px) {
                #contr-clientes .cc-buscar { grid-template-columns: minmax(0, 1fr) 12rem auto auto; }
                #contr-clientes .cc-buscar .cc-q { grid-column: auto; }
                #contr-clientes .cc-acciones { display: flex; justify-content: flex-end; }
            }
            @container (min-width: 680px) {
                #contr-clientes .cc-tarjetas { grid-template-columns: 1fr 1fr; }
            }
            @container (min-width: 880px) {
                #contr-clientes .cc-solo-movil { display: none !important; }
                #contr-clientes .cc-solo-escritorio { display: block; }
                #contr-clientes .cc-barra { flex-direction: row; align-items: center; justify-content: space-between; }
                #contr-clientes .cc-buscar { display: flex; align-items: center; }
                #contr-clientes .cc-buscar .cc-q { width: 18rem; }
                #contr-clientes .cc-buscar .cc-rango { width: 13rem; }
            }
        </style>

        @php
            $hayFiltro = request()->filled('q') || request()->filled('tec');
            $etiquetaTec = fn ($c) => collect([
                $c->tecnologia ? strtoupper($c->tecnologia) : null,
                $c->megas ? $c->megas . ' Mb' : null,
            ])->filter()->implode(' · ');
            $telLlamar = function ($c) {
                $digitos = preg_replace('/[^\d+]/', '', (string) $c->telefono);
                return strlen(ltrim($digitos, '+')) >= 10 ? $digitos : null;
            };
        @endphp

        <div class="cc-contenedor">
        @if (session('status') === 'cliente-creado')
            <div class="cc-aviso" role="status">Cliente creado correctamente.</div>
        @endif
        @if (session('status') === 'cliente-actualizado')
            <div class="cc-aviso" role="status">Cliente actualizado correctamente.</div>
        @endif

        {{-- Búsqueda y acciones --}}
        <div class="cc-barra">
            <form action="{{ route('contrataciones.clientes.index') }}" method="GET" class="cc-buscar" role="search" x-on:submit="isLoading = true">
                <input type="search" name="q" value="{{ request('q') }}"
                       placeholder="Nombre, número o teléfono" aria-label="Buscar cliente por nombre, número o teléfono"
                       class="form-input cc-campo cc-q text-sm">
                <select name="tec" class="form-select cc-campo cc-rango text-sm" aria-label="Filtrar por rango o clave">
                    <option value="">Todos los rangos</option>
                    <option value="ina" {{ request('tec') === 'ina' ? 'selected' : '' }}>INA (1000–4200)</option>
                    <option value="foi" {{ request('tec') === 'foi' ? 'selected' : '' }}>FOI (4800–5400, 5500–5999)</option>
                    <option value="fod" {{ request('tec') === 'fod' ? 'selected' : '' }}>FOD (5401–5499, 6000–{{ $fodMax ?? 7414 }})</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Buscar</button>
                @if ($hayFiltro)
                    <a href="{{ route('contrataciones.clientes.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center">Limpiar</a>
                @endif
            </form>
            <div class="cc-acciones">
                <button type="button" class="btn btn-primary"
                        x-on:click.prevent="$dispatch('open-modal', 'contrataciones-clientes-add-confirm')">
                    Añadir
                </button>
                <button type="button" class="btn btn-secondary"
                        x-on:click.prevent="$dispatch('open-modal', 'contrataciones-clientes-historial-buscar')"
                        title="Buscar historial por número o nombre">
                    Buscar historial
                </button>
            </div>
        </div>

        {{-- Celular y tablet: tarjetas (con esqueleto mientras carga la búsqueda) --}}
        <ul class="cc-tarjetas cc-solo-movil" x-show="isLoading" aria-busy="true" x-cloak>
            @foreach (range(1, 4) as $i)
                <li class="cc-tarjeta">
                    <div class="skel h-4 w-40"></div>
                    <div class="skel h-3 w-28 mt-3"></div>
                    <div class="skel h-3 w-24 mt-2"></div>
                    <div class="skel h-9 w-full mt-3"></div>
                </li>
            @endforeach
        </ul>
        <ul class="cc-tarjetas cc-solo-movil" x-show="!isLoading">
            @forelse ($clientes as $c)
                <li class="cc-tarjeta">
                    <div class="cc-tarjeta-cabeza">
                        <x-punto-pago :estado="$c->punto_pago" />
                        <a href="{{ route('contrataciones.clientes.show', $c->id) }}" class="cc-nombre">{{ $c->nombre_cliente }}</a>
                        <span class="cc-numero">#{{ $c->numero_servicio }}</span>
                    </div>
                    <dl class="cc-datos">
                        <dt>Dirección</dt>
                        <dd>{{ $c->domicilio ?: '—' }}</dd>
                        <dt>Teléfono</dt>
                        <dd>
                            @if ($tel = $telLlamar($c))
                                <a href="tel:{{ $tel }}" class="cc-tel">{{ $c->telefono_formateado ?? $c->telefono }}</a>
                            @else
                                {{ $c->telefono_formateado ?? '—' }}
                            @endif
                        </dd>
                        <dt>Paquete</dt>
                        <dd>
                            {{ !is_null($c->tarifa) ? '$' . number_format((float) $c->tarifa, 2) : '—' }}
                            @if ($etiquetaTec($c) !== '')
                                <span class="text-gray-500"> · {{ $etiquetaTec($c) }}</span>
                            @endif
                        </dd>
                        <dt>Estatus</dt>
                        <dd>{{ optional($c->estatusServicio)->nombre ?? '—' }} · {{ optional($c->estado)->nombre ?? '—' }}</dd>
                    </dl>
                    <div class="cc-tarjeta-acciones">
                        <a href="{{ route('contrataciones.clientes.show', $c->id) }}" class="btn btn-warning btn-sm">Ver</a>
                        @if (!is_null($c->numero_servicio))
                            <a href="{{ route('contrataciones.clientes.historial', $c->numero_servicio) }}" class="btn btn-outline-secondary btn-sm">Historial</a>
                        @endif
                    </div>
                </li>
            @empty
                <li class="cc-vacio">{{ $hayFiltro ? 'No hay clientes que coincidan con la búsqueda.' : 'No hay clientes registrados.' }}</li>
            @endforelse
        </ul>

        {{-- Escritorio: tabla --}}
        <div class="cc-solo-escritorio bg-white border border-gray-200 rounded-lg overflow-x-auto">
            <table class="cc-tabla min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left">Número</th>
                        <th class="text-left">Nombre</th>
                        <th class="text-left">Dirección</th>
                        <th class="text-left">Teléfono</th>
                        <th class="text-left">Paquete</th>
                        <th class="text-left">Estatus</th>
                        <th class="text-right"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody x-show="isLoading" aria-busy="true" class="bg-white divide-y divide-gray-200" x-cloak>
                    @foreach (range(1, 8) as $i)
                        <tr>
                            <td><div class="skel h-4 w-12"></div></td>
                            <td><div class="skel h-4 w-40"></div></td>
                            <td><div class="skel h-4 w-28"></div></td>
                            <td><div class="skel h-4 w-24"></div></td>
                            <td><div class="skel h-4 w-16"></div></td>
                            <td><div class="skel h-4 w-28"></div></td>
                            <td><div class="skel h-7 w-28 ml-auto"></div></td>
                        </tr>
                    @endforeach
                </tbody>
                <tbody x-show="!isLoading" class="bg-white divide-y divide-gray-200">
                    @forelse ($clientes as $c)
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap text-sm text-gray-900 tabular-nums">{{ $c->numero_servicio }}</td>
                            <td class="text-sm text-gray-900">
                                <div class="cc-nombre-celda">
                                    <x-punto-pago :estado="$c->punto_pago" />
                                    <span>{{ $c->nombre_cliente }}</span>
                                </div>
                            </td>
                            <td class="text-sm text-gray-700">{{ $c->domicilio ?: '—' }}</td>
                            <td class="whitespace-nowrap text-sm text-gray-700 tabular-nums">{{ $c->telefono_formateado ?? '—' }}</td>
                            <td class="whitespace-nowrap text-sm text-gray-700">
                                {{ !is_null($c->tarifa) ? '$' . number_format((float) $c->tarifa, 2) : '—' }}
                                @if ($etiquetaTec($c) !== '')
                                    <div class="cc-sub">{{ $etiquetaTec($c) }}</div>
                                @endif
                            </td>
                            <td class="text-sm text-gray-700">
                                {{ optional($c->estatusServicio)->nombre ?? '—' }}
                                <div class="cc-sub">{{ optional($c->estado)->nombre ?? '—' }}</div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="cc-fila-acciones">
                                    <a href="{{ route('contrataciones.clientes.show', $c->id) }}" class="btn btn-warning btn-sm">Ver</a>
                                    @if (!is_null($c->numero_servicio))
                                        <a href="{{ route('contrataciones.clientes.historial', $c->numero_servicio) }}" class="btn btn-outline-secondary btn-sm">Historial</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="cc-vacio">{{ $hayFiltro ? 'No hay clientes que coincidan con la búsqueda.' : 'No hay clientes registrados.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Paginación (en celular: Anterior / Siguiente e "Ir a la página") --}}
        @if ($clientes->hasPages() || ($hayFiltro && $clientes->total() > 0))
            <div class="mt-6 flex flex-col items-center gap-2">
                <div class="text-sm text-gray-600">
                    Mostrando {{ $clientes->firstItem() }} a {{ $clientes->lastItem() }}
                    @if ($hayFiltro)
                        de {{ number_format($clientes->total()) }} {{ $clientes->total() === 1 ? 'resultado' : 'resultados' }}
                    @endif
                </div>
                {{ $clientes->links('pagination::tailwind') }}
            </div>
        @endif
        </div>
    </div>

    <x-modal name="contrataciones-clientes-historial-buscar" maxWidth="sm" focusable>
        <form method="GET" action="{{ route('contrataciones.clientes.historial.buscar') }}" class="p-6">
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

    <x-modal name="contrataciones-clientes-edit" :show="$errors->clienteEdit->isNotEmpty()" maxWidth="lg" focusable>
        <form id="contrataciones-clientes-edit-form" method="POST" action="{{ route('contrataciones.clientes.edit') }}" class="p-6">
            @csrf
            <input type="hidden" name="id" x-model="form.id" value="{{ old('id') }}">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Editar cliente
            </h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Actualiza los datos del cliente seleccionado.
            </p>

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
                    <x-input-label for="edit_estado" value="Estado" type="readonly" />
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
                <button type="button" class="ms-3 btn btn-success" x-on:click.prevent="$dispatch('open-modal', 'contrataciones-clientes-edit-confirm')">
                    Actualizar
                </button>
            </div>
        </form>
    </x-modal>

    <x-modal name="contrataciones-clientes-edit-confirm" maxWidth="sm" focusable>
        <div class="p-5">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Confirmar actualización</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-4">¿Estás seguro de actualizar estos datos?</p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-danger" x-on:click="$dispatch('close')">Cancelar</button>
                <button type="button" class="btn btn-primary" x-on:click="document.getElementById('contrataciones-clientes-edit-form').submit()">Aceptar cambios</button>
            </div>
        </div>
    </x-modal>
    <x-modal name="contrataciones-clientes-add" :show="$errors->clienteCreate->isNotEmpty()" maxWidth="lg" focusable>
        <form
            method="POST"
            action="{{ route('contrataciones.clientes.store') }}"
            class="p-6"
            x-data="{
                createMegasReadonly: false,
                assignMegas(costo, tecnologia) {
                    const parseCost = (val) => { if (!val) return null; if (typeof val === 'string') val = parseFloat(val); return Math.round(val); };
                    const c = parseCost(costo);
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
                }
            }"
        >
            @csrf
            <h3
                class="text-lg font-medium text-gray-900 dark:text-gray-100"
                x-text="$store.contrataciones.isNuevoCliente ? 'Añadir nuevo cliente' : 'Añadir cliente'"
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
                        list="contrataciones-clientes-direcciones" autocomplete="off" placeholder="Ej. Pozo Hondo" />
                    <datalist id="contrataciones-clientes-direcciones">
                        @foreach(($direcciones ?? []) as $direccion)
                            <option value="{{ $direccion }}"></option>
                        @endforeach
                    </datalist>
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
                <div class="sm:col-span-2" x-show="$store.contrataciones.isNuevoCliente">
                    <x-input-label for="fecha_contratacion" value="Fecha del siguiente cobro" />
                    <x-text-input id="fecha_contratacion" name="fecha_contratacion" type="date" class="mt-1 block w-full" :value="old('fecha_contratacion')" />
                    <x-input-error :messages="$errors->clienteCreate->get('fecha_contratacion')" class="mt-2" />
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

    <x-modal name="contrataciones-clientes-add-confirm" maxWidth="sm" focusable>
        <div class="p-5">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2 text-center">Registrar cliente</h3>
            <p class="text-sm text-gray-700 dark:text-gray-300 mb-4 text-center">¿Es un nuevo cliente?</p>
            <div class="flex justify-center gap-3">
                <button
                    type="button"
                    class="btn btn-primary"
                    x-on:click="$store.contrataciones.isNuevoCliente = true; $dispatch('close'); $dispatch('open-modal', 'contrataciones-clientes-add')"
                >
                    Sí, es nuevo cliente
                </button>
                <button
                    type="button"
                    class="btn btn-danger"
                    x-on:click="$store.contrataciones.isNuevoCliente = false; $dispatch('close'); $dispatch('open-modal', 'contrataciones-clientes-add')"
                >
                    No
                </button>
            </div>
        </div>
    </x-modal>
</x-app-contrataciones-layout>
