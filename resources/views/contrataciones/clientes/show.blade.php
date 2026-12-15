<x-app-contrataciones-layout title="Cliente">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ $cliente->nombre_cliente ?? 'Cliente' }}
        </h2>
    </x-slot>

    {{-- Ficha minimalista: dos bloques (Contacto y Servicio) en renglones etiqueta / valor.
         Los datos clave siempre se ven (si faltan dice "Sin …" en gris); los opcionales solo si tienen valor.
         Sin ID ni Servicio ID (internos). Medidas en CSS propio: Bootstrap pisa p-*, px-* y márgenes de dl/dd. --}}
    <style>
        #contr-ficha { padding: 1rem; max-width: 42rem; color: #151615; }
        /* Volver: botón gris suave con flecha, distinto de Editar (blanco con borde) */
        #contr-ficha .cf-volver { display: inline-flex; align-items: center; gap: .375rem; min-height: 2.5rem; margin-bottom: 1.25rem;
                                  padding: 0 .875rem 0 .625rem; border-radius: .5rem; background: #F3F3F3; color: #151615;
                                  font-size: .875rem; font-weight: 500; transition: background-color .15s; }
        #contr-ficha .cf-volver:hover { background: #E6E6E6; }
        #contr-ficha .cf-volver:focus-visible { outline: 2px solid #151615; outline-offset: 2px; }
        #contr-ficha .cf-volver svg { width: 1rem; height: 1rem; flex-shrink: 0; }
        #contr-ficha .cf-editar { display: inline-flex; align-items: center; min-height: 2.5rem; padding: 0 1rem; border: 1px solid transparent;
                                  border-radius: .5rem; background: #198754; color: #fff; font-size: .875rem; font-weight: 500; }
        #contr-ficha .cf-editar:hover { background: #157347; }
        #contr-ficha .cf-editar:focus-visible { outline: 2px solid #198754; outline-offset: 2px; }
        #contr-ficha .cf-cabeza { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1.25rem; }
        #contr-ficha .cf-resumen { display: flex; align-items: center; gap: .5rem; margin: 0; font-size: .875rem; color: #6b7280; }
        #contr-ficha .cf-resumen strong { color: #151615; font-weight: 600; font-variant-numeric: tabular-nums; }
        #contr-ficha .cf-alerta { color: #b91c1c; }
        #contr-ficha .cf-bloque + .cf-bloque { margin-top: 1.5rem; }
        #contr-ficha .cf-bloque h3 { margin: 0 0 .25rem; font-size: .75rem; font-weight: 500; color: #6b7280; letter-spacing: .02em; }
        #contr-ficha dl { margin: 0; border-top: 1px solid #E6E6E6; }
        #contr-ficha .cf-fila { display: grid; grid-template-columns: 7.5rem minmax(0, 1fr); gap: 1rem; padding: .75rem 0; border-bottom: 1px solid #E6E6E6; }
        #contr-ficha dt { margin: 0; font-size: .875rem; font-weight: 400; color: #6b7280; }
        #contr-ficha dd { margin: 0; font-size: .875rem; overflow-wrap: anywhere; }
        #contr-ficha .cf-vacio { color: #9ca3af; }
        #contr-ficha .cf-tel { color: inherit; text-decoration: underline !important; text-decoration-color: #d1d5db !important; text-underline-offset: 2px; }
        #contr-ficha .cf-pie { margin-top: 1.5rem; font-size: .75rem; color: #9ca3af; }
        @media (min-width: 640px) {
            #contr-ficha { padding: 1.5rem; }
            #contr-ficha .cf-fila { grid-template-columns: 10rem minmax(0, 1fr); }
        }
    </style>

    @php
        // "-", "—" y vacío cuentan como sin dato
        $dato = fn ($v) => in_array(trim((string) $v), ['', '-', '—'], true) ? null : trim((string) $v);
        $telLlamar = preg_replace('/[^\d+]/', '', (string) $cliente->telefono);
        $estado = optional($cliente->estado)->nombre;
        $estadoAviso = $estado && strcasecmp($estado, 'Activado') !== 0 ? $estado : null;
        $paquete = collect([
            !is_null($cliente->tarifa) ? '$' . number_format((float) $cliente->tarifa, 2) : null,
            $dato($cliente->tecnologia) ? strtoupper($cliente->tecnologia) : null,
            $dato($cliente->megas) ? $cliente->megas . ' Mb' : null,
        ])->filter()->implode(' · ');
        $opcionales = collect([
            'Comunidad' => $dato($cliente->comunidad),
            'Uso' => $dato($cliente->uso) ? ucfirst($cliente->uso) : null,
            'Dispositivo' => $dato($cliente->dispositivo) ? ucfirst($cliente->dispositivo) : null,
            'Descripción' => $dato($cliente->paquete),
        ])->filter();
    @endphp

    <div id="contr-ficha">
        <a href="{{ route('contrataciones.clientes.index') }}" class="cf-volver">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Volver a la lista de clientes
        </a>

        <div class="cf-cabeza">
            <p class="cf-resumen">
                <span>Cliente <strong>#{{ $cliente->numero_servicio ?? '—' }}</strong></span>
                @if ($estadoAviso)
                    <span aria-hidden="true">·</span><span class="cf-alerta">{{ $estadoAviso }}</span>
                @endif
            </p>
            <button type="button" class="cf-editar" x-data
                    x-on:click.prevent="$dispatch('open-modal', 'contrataciones-clientes-edit')">
                Editar
            </button>
        </div>

        <section class="cf-bloque" aria-labelledby="cf-contacto">
            <h3 id="cf-contacto">Contacto</h3>
            <dl>
                <div class="cf-fila">
                    <dt>Teléfono</dt>
                    <dd>
                        @if (strlen(ltrim($telLlamar, '+')) >= 10)
                            <a href="tel:{{ $telLlamar }}" class="cf-tel">{{ $cliente->telefono_formateado ?? $cliente->telefono }}</a>
                        @elseif ($cliente->telefono_formateado)
                            {{ $cliente->telefono_formateado }}
                        @else
                            <span class="cf-vacio">Sin teléfono</span>
                        @endif
                    </dd>
                </div>
                <div class="cf-fila">
                    <dt>Dirección</dt>
                    <dd>{!! $dato($cliente->domicilio) ? e($cliente->domicilio) : '<span class="cf-vacio">Sin dirección</span>' !!}</dd>
                </div>
                @if ($opcionales->has('Comunidad'))
                    <div class="cf-fila">
                        <dt>Comunidad</dt>
                        <dd>{{ $opcionales['Comunidad'] }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="cf-bloque" aria-labelledby="cf-servicio">
            <h3 id="cf-servicio">Servicio</h3>
            <dl>
                <div class="cf-fila">
                    <dt>Paquete</dt>
                    <dd>{!! $paquete !== '' ? e($paquete) : '<span class="cf-vacio">Sin paquete</span>' !!}</dd>
                </div>
                <div class="cf-fila">
                    <dt>Estatus</dt>
                    <dd>{!! optional($cliente->estatusServicio)->nombre ? e($cliente->estatusServicio->nombre) : '<span class="cf-vacio">Sin estatus</span>' !!}</dd>
                </div>
                <div class="cf-fila">
                    <dt>Siguiente cobro</dt>
                    <dd>
                        @if (!is_null($cliente->fecha_contratacion))
                            {{ \Carbon\Carbon::parse($cliente->fecha_contratacion)->format('d/m/Y') }}
                        @else
                            <span class="cf-vacio">Sin fecha</span>
                        @endif
                    </dd>
                </div>
                @foreach ($opcionales->except('Comunidad') as $etiqueta => $valor)
                    <div class="cf-fila">
                        <dt>{{ $etiqueta }}</dt>
                        <dd>{{ $valor }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <p class="cf-pie">
            Alta {{ optional($cliente->created_at)->format('d/m/Y') ?? '—' }}
            · Última actualización {{ optional($cliente->updated_at)->format('d/m/Y H:i') ?? '—' }}
        </p>
    </div>

    <x-modal name="contrataciones-clientes-edit" :show="$errors->clienteEdit->isNotEmpty()" maxWidth="lg" focusable>
        <form id="contrataciones-clientes-edit-form" method="POST" action="{{ route('contrataciones.clientes.edit') }}" class="p-6"
              x-data="{
                editMegasReadonly: false,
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
                updateMegasEdit() {
                    const costo = this.$refs.editTarifa?.value;
                    const tec = this.$refs.editTecnologia?.value;
                    const m = this.assignMegas(costo, tec);
                    if (m !== null && this.$refs.editMegas) {
                        this.$refs.editMegas.value = m;
                        this.editMegasReadonly = true;
                    } else {
                        this.editMegasReadonly = false;
                    }
                },
                updateEstado() {
                    const estatus = this.$refs.editEstatusServicio?.value;
                    const estadoSelect = this.$refs.editEstado;
                    
                    if (!estatus || !estadoSelect) return;

                    // 1: Pagado, 4: Pendiente de pago -> 1: Activado
                    if (['1', '4'].includes(estatus)) {
                        estadoSelect.value = '1';
                    } 
                    // 2: Suspendido, 3: Cancelado -> 2: Desactivado
                    else if (['2', '3'].includes(estatus)) {
                        estadoSelect.value = '2';
                    }
                }
              }"
        >
            @csrf
            <input type="hidden" name="id" value="{{ $cliente->id }}">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                Editar cliente
            </h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Actualiza los datos del cliente.
            </p>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="edit_numero_servicio" value="Número de Cliente" />
                    <x-text-input id="edit_numero_servicio" name="numero_servicio" type="number" class="mt-1 block w-full" value="{{ old('numero_servicio', $cliente->numero_servicio) }}" required />
                    <x-input-error :messages="$errors->clienteEdit->get('numero_servicio')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_nombre_cliente" value="Nombre" />
                    <x-text-input id="edit_nombre_cliente" name="nombre_cliente" type="text" class="mt-1 block w-full" value="{{ old('nombre_cliente', $cliente->nombre_cliente) }}" required />
                    <x-input-error :messages="$errors->clienteEdit->get('nombre_cliente')" class="mt-2" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="edit_domicilio" value="Dirección" />
                    <x-text-input id="edit_domicilio" name="domicilio" type="text" class="mt-1 block w-full" value="{{ old('domicilio', $cliente->domicilio) }}" />
                    <x-input-error :messages="$errors->clienteEdit->get('domicilio')" class="mt-2" />
                </div>
                <input type="hidden" id="edit_comunidad" name="comunidad" value="{{ old('comunidad', $cliente->comunidad) }}" />
                <div>
                    <x-input-label for="edit_telefono" value="Número Telefónico" />
                    <x-text-input id="edit_telefono" name="telefono" type="text" class="mt-1 block w-full" value="{{ old('telefono', $cliente->telefono) }}" />
                    <x-input-error :messages="$errors->clienteEdit->get('telefono')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_uso" value="Uso" />
                    <select id="edit_uso" name="uso" class="form-select mt-1 w-full">
                        <option value="">Selecciona una opción</option>
                        <option value="hogar" {{ old('uso', $cliente->uso) === 'hogar' ? 'selected' : '' }}>Hogar</option>
                        <option value="empresarial" {{ old('uso', $cliente->uso) === 'empresarial' ? 'selected' : '' }}>Empresarial</option>
                        <option value="escolar" {{ old('uso', $cliente->uso) === 'escolar' ? 'selected' : '' }}>Escolar</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('uso')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_dispositivo" value="Dispositivo" />
                    <select id="edit_dispositivo" name="dispositivo" class="form-select mt-1 w-full">
                        <option value="">Selecciona una opción</option>
                        <option value="permanencia voluntaria" {{ old('dispositivo', $cliente->dispositivo) === 'permanencia voluntaria' ? 'selected' : '' }}>Permanencia voluntaria</option>
                        <option value="como dato" {{ old('dispositivo', $cliente->dispositivo) === 'como dato' ? 'selected' : '' }}>Como dato</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('dispositivo')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_tecnologia" value="Tecnología" />
                    <select id="edit_tecnologia" name="tecnologia" class="form-select mt-1 w-full" x-ref="editTecnologia" x-on:change="updateMegasEdit()">
                        <option value="">Selecciona una opción</option>
                        <option value="ina" {{ old('tecnologia', $cliente->tecnologia) === 'ina' ? 'selected' : '' }}>INA (Inalámbrico)</option>
                        <option value="foi" {{ old('tecnologia', $cliente->tecnologia) === 'foi' ? 'selected' : '' }}>FOI (Fibra óptica indirecta)</option>
                        <option value="fod" {{ old('tecnologia', $cliente->tecnologia) === 'fod' ? 'selected' : '' }}>FOD (Fibra óptica directa)</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('tecnologia')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_tarifa" value="Costo de paquete" />
                    <select id="edit_tarifa" name="tarifa" class="form-select mt-1 w-full" x-ref="editTarifa" x-on:change="updateMegasEdit()">
                        <option value="">Selecciona una opción</option>
                        <option value="300.00" {{ in_array(old('tarifa', (string) $cliente->tarifa), ['300', '300.00']) ? 'selected' : '' }}>$300</option>
                        <option value="400.00" {{ in_array(old('tarifa', (string) $cliente->tarifa), ['400', '400.00']) ? 'selected' : '' }}>$400</option>
                        <option value="500.00" {{ in_array(old('tarifa', (string) $cliente->tarifa), ['500', '500.00']) ? 'selected' : '' }}>$500</option>
                        <option value="600.00" {{ in_array(old('tarifa', (string) $cliente->tarifa), ['600', '600.00']) ? 'selected' : '' }}>$600</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('tarifa')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_megas" value="Megas" />
                    <x-text-input id="edit_megas" name="megas" type="number" class="mt-1 block w-full" x-ref="editMegas" value="{{ old('megas', $cliente->megas) }}" x-bind:readonly="editMegasReadonly" />
                    <x-input-error :messages="$errors->clienteEdit->get('megas')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_estado" value="Estado" />
                    <select id="edit_estado" name="estado_id" class="form-select mt-1 w-full" x-ref="editEstado">
                        <option value="">Selecciona una opción</option>
                        <option value="1" {{ old('estado_id', $cliente->estado_id) == 1 ? 'selected' : '' }}>Activado</option>
                        <option value="2" {{ old('estado_id', $cliente->estado_id) == 2 ? 'selected' : '' }}>Desactivado</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('estado_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_estatus_servicio" value="Estatus de servicio" />
                    <select id="edit_estatus_servicio" name="estatus_servicio_id" class="form-select mt-1 w-full" x-ref="editEstatusServicio" x-on:change="updateEstado()">
                        <option value="">Selecciona una opción</option>
                        <option value="1" {{ old('estatus_servicio_id', $cliente->estatus_servicio_id) == 1 ? 'selected' : '' }}>Pagado</option>
                        <option value="2" {{ old('estatus_servicio_id', $cliente->estatus_servicio_id) == 2 ? 'selected' : '' }}>Suspendido</option>
                        <option value="3" {{ old('estatus_servicio_id', $cliente->estatus_servicio_id) == 3 ? 'selected' : '' }}>Cancelado</option>
                        <option value="4" {{ old('estatus_servicio_id', $cliente->estatus_servicio_id) == 4 ? 'selected' : '' }}>Pendiente de pago</option>
                    </select>
                    <x-input-error :messages="$errors->clienteEdit->get('estatus_servicio_id')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Cancelar
                </x-secondary-button>
                <button type="submit" class="ms-3 btn btn-success">
                    Actualizar
                </button>
            </div>
        </form>
    </x-modal>
</x-app-contrataciones-layout>
