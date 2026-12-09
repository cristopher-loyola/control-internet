<x-app-tecnico-layout title="Cliente">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            Vista completa de datos del usuario seleccionado
        </h2>
    </x-slot>

    <div class="py-6" id="show-view">
        @if (session('status') === 'cliente-actualizado')
            <div x-data x-init="Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cliente actualizado correctamente.' })"></div>
        @endif
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="mb-4 flex items-center justify-between">
                        <a href="{{ route('tecnico.clientes.index') }}" class="btn btn-primary">
                            Volver a la lista de clientes
                        </a>
                        <button
                            type="button"
                            class="btn btn-success btn-sm"
                            x-data
                            x-on:click="$dispatch('open-modal', 'tecnico-clientes-show-edit')"
                        >
                            Editar
                        </button>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">ID</dt>
                            <dd class="text-sm">{{ $cliente->id }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Número de Cliente</dt>
                            <dd class="text-sm">{{ $cliente->numero_servicio ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Nombre</dt>
                            <dd class="text-sm">{{ $cliente->nombre_cliente ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Dirección</dt>
                            <dd class="text-sm">{{ $cliente->domicilio ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Comunidad</dt>
                            <dd class="text-sm">{{ $cliente->comunidad ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Número Telefónico</dt>
                            <dd class="text-sm">{{ $cliente->telefono_formateado ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Zona</dt>
                            <dd class="text-sm">{{ $cliente->zona ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">IP</dt>
                            <dd class="text-sm">{{ $cliente->ip ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">MAC</dt>
                            <dd class="text-sm">{{ $cliente->mac ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Uso</dt>
                            <dd class="text-sm">{{ $cliente->uso ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Tecnología</dt>
                            <dd class="text-sm">{{ $cliente->tecnologia ? strtoupper($cliente->tecnologia) : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Dispositivo</dt>
                            <dd class="text-sm">{{ $cliente->dispositivo ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Megas</dt>
                            <dd class="text-sm">{{ $cliente->megas ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Costo de paquete</dt>
                            <dd class="text-sm">
                                @if(!is_null($cliente->tarifa))
                                    ${{ number_format((float) $cliente->tarifa, 2) }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Fecha del siguiente cobro</dt>
                            <dd class="text-sm">
                                @if(!is_null($cliente->fecha_contratacion))
                                    {{ \Carbon\Carbon::parse($cliente->fecha_contratacion)->format('d/m/Y') }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Paquete (texto completo)</dt>
                            <dd class="text-sm">{{ $cliente->paquete ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">ESTATUS</dt>
                            <dd class="text-sm">
                                {{ optional($cliente->estatusServicio)->nombre ?? '—' }}/{{ optional($cliente->estado)->nombre ?? '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Creado en</dt>
                            <dd class="text-sm">{{ optional($cliente->created_at)->format('d/m/Y H:i') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actualizado en</dt>
                            <dd class="text-sm">{{ optional($cliente->updated_at)->format('d/m/Y H:i') ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="tecnico-clientes-show-edit" :show="$errors->clienteEdit->isNotEmpty()" maxWidth="lg" focusable>
        <form method="POST" action="{{ route('tecnico.clientes.edit') }}" class="p-6" id="cliente-edit-form"
              x-data="{
                formatMac(el) {
                    const clean = el.value.replace(/[^0-9a-fA-F]/g, '').slice(0, 12);
                    el.value = clean.match(/.{1,2}/g)?.join(':') || clean;
                }
              }"
        >
            @csrf
            <input type="hidden" name="id" value="{{ $cliente->id }}">
            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-1">Editar cliente</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Solo puedes actualizar la IP y la MAC del cliente.</p>
            @if ($errors->clienteEdit->any())
                <div class="mt-3 mb-4 p-3 rounded bg-red-600 text-white text-sm">{{ $errors->clienteEdit->first() }}</div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Datos del cliente: solo lectura (el técnico no puede cambiarlos) --}}
                <div>
                    <x-input-label value="Número de Cliente" />
                    <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $cliente->numero_servicio }}</p>
                </div>
                <div>
                    <x-input-label value="Nombre" />
                    <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $cliente->nombre_cliente }}</p>
                </div>
                {{-- Teléfono: solo lectura, igual que número y nombre (no se envía al guardar) --}}
                <div class="sm:col-span-2">
                    <x-input-label value="Número Telefónico" />
                    <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $cliente->telefono_formateado ?? '—' }}</p>
                </div>

                {{-- Campos que el técnico sí puede editar --}}
                <div>
                    <x-input-label for="edit_ip" value="IP" />
                    <x-text-input id="edit_ip" name="ip" type="text" class="mt-1 block w-full" value="{{ old('ip', $cliente->ip) }}" />
                    <x-input-error :messages="$errors->clienteEdit->get('ip')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="edit_mac" value="MAC" />
                    <x-text-input id="edit_mac" name="mac" type="text" class="mt-1 block w-full" maxlength="17" placeholder="AA:BB:CC:DD:EE:FF" value="{{ old('mac', $cliente->mac) }}" x-on:input="formatMac($event.target)" />
                    <x-input-error :messages="$errors->clienteEdit->get('mac')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <button type="submit" class="btn btn-success">Guardar cambios</button>
            </div>
        </form>
    </x-modal>

    <style>
        /* Targets grandes para uso vía AnyDesk (mouse impreciso/lag remoto) */
        #show-view .btn { min-height: 2.75rem; }
        #cliente-edit-form select.form-select,
        #cliente-edit-form input:not([type="hidden"]),
        #cliente-edit-form button {
            min-height: 2.75rem;
            font-size: 0.95rem;
        }
    </style>
</x-app-tecnico-layout>
