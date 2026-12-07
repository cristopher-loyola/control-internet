<x-app-tecnico-layout title="CORTES">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight uppercase">
            {{ __('CORTES - ') }} {{ now()->locale('es')->monthName }} {{ now()->year }}
        </h2>
    </x-slot>

    <div class="py-6" id="cortes-view" x-data="cortesManager()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                
                <!-- Buscador y Filtros -->
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                    <div class="flex items-center gap-4">
                        <form action="{{ route('tecnico.cortes.index') }}" method="GET" class="flex gap-2">
                            <input type="text" name="q" value="{{ request('q') }}" placeholder="Buscar por ID, nombre o zona..."
                                class="form-input w-64 rounded-lg border-gray-300 dark:border-gray-600 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <button type="submit" class="btn btn-primary">Buscar</button>
                        </form>
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input type="checkbox" x-model="soloPorCortar" class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Solo por cortar</span>
                        </label>
                    </div>
                    
                    <div class="flex gap-2">
                        <a href="{{ route('tecnico.cortes.export.pdf') }}?{{ http_build_query(request()->only(['q', 'zona', 'estado'])) }}" class="btn btn-danger flex items-center gap-2" title="Exportar a PDF los usuarios por cortar">
                            📄 PDF
                        </a>
                        <a href="{{ route('tecnico.cortes.export.csv') }}?{{ http_build_query(request()->only(['q', 'zona', 'estado'])) }}" class="btn btn-success flex items-center gap-2" title="Exportar a Excel los usuarios por cortar">
                            📊 Excel
                        </a>
                        <button @click="openConfigModal = true" class="btn btn-secondary flex items-center gap-2">
                            ⚙️ Configurar Cortadores
                        </button>
                    </div>
                </div>

                <!-- Tarjetas de Cortes: solo móvil -->
                <div class="sm:hidden space-y-3">
                    @foreach ($usuarios as $u)
                    <div class="fila-corte {{ $u->pagado_mes ? 'corte-ok' : 'corte-pendiente' }} rounded-lg border border-gray-200 dark:border-gray-700 p-4"
                        data-pagado="{{ $u->pagado_mes ? '1' : '0' }}"
                        :class="soloPorCortar && $el.dataset.pagado === '1' ? 'hidden' : ''">
                        <div class="flex items-center justify-between mb-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-bold text-sm">{{ $u->numero_servicio }}</span>
                                    @include('tecnico.partials.estado-corte', ['noCortar' => $u->pagado_mes])
                                </div>
                                <div class="text-xs opacity-70">{{ $u->nombre_cliente }}</div>
                                @include('tecnico.partials.estado-pago', ['u' => $u])
                            </div>
                            <div class="text-xs opacity-70">{{ $u->zona ?? '-' }}</div>
                        </div>
                        <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs mb-3">
                            <div>
                                <span class="opacity-60">IP:</span>
                                @if($u->ip)
                                    <a href="http://{{ $u->ip }}" target="_blank" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $u->ip }}</a>
                                @else
                                    -
                                @endif
                            </div>
                            <div><span class="opacity-60">MAC:</span> {{ $u->mac ?? '-' }}</div>
                        </div>
                        <div class="grid grid-cols-1 gap-2">
                            <div>
                                <label class="block text-[10px] uppercase opacity-60 mb-1">¿Quién cortó?</label>
                                <select @change="updateUser({{ $u->id }}, $event.target.value, 'cortador_id')"
                                    class="form-select text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 w-full"
                                    {{ $u->pagado_mes ? 'disabled' : '' }}>
                                    <option value="">Selecciona...</option>
                                    @foreach ($cortadores as $c)
                                    <option value="{{ $c->id }}" {{ $u->cortador_id == $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] uppercase opacity-60 mb-1">Estado</label>
                                <select @change="updateUser({{ $u->id }}, $event.target.value, 'estado_corte')"
                                    class="form-select text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 w-full"
                                    {{ $u->pagado_mes ? 'disabled' : '' }}>
                                    <option value="">Selecciona...</option>
                                    <option value="Cortado" {{ $u->estado_corte === 'Cortado' ? 'selected' : '' }}>Cortado</option>
                                    <option value="Offline" {{ $u->estado_corte === 'Offline' ? 'selected' : '' }}>Offline</option>
                                    <option value="Ya cortado" {{ $u->estado_corte === 'Ya cortado' ? 'selected' : '' }}>Ya cortado</option>
                                    <option value="NO_ESTABA" {{ $u->estado_corte === 'NO_ESTABA' ? 'selected' : '' }}>NO_ESTABA</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Tabla de Cortes: tablet/desktop -->
                <div class="hidden sm:block overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ID / Cliente</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Zona</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">IP</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">MAC</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">¿Quién cortó?</th>
                                <th class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
                            @foreach ($usuarios as $u)
                            <tr class="transition-colors fila-corte {{ $u->pagado_mes ? 'corte-ok' : 'corte-pendiente' }}"
                                data-pagado="{{ $u->pagado_mes ? '1' : '0' }}"
                                :class="soloPorCortar && $el.dataset.pagado === '1' ? 'hidden' : ''">
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-bold">{{ $u->numero_servicio }}</span>
                                        @include('tecnico.partials.estado-corte', ['noCortar' => $u->pagado_mes])
                                    </div>
                                    <div class="text-xs opacity-70">{{ $u->nombre_cliente }}</div>
                                    @include('tecnico.partials.estado-pago', ['u' => $u])
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm">{{ $u->zona ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm">
                                    @if($u->ip)
                                        <a href="http://{{ $u->ip }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 hover:underline dark:text-indigo-400 dark:hover:text-indigo-300">
                                            {{ $u->ip }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm">{{ $u->mac ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <select @change="updateUser({{ $u->id }}, $event.target.value, 'cortador_id')"
                                        class="form-select text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 w-full"
                                        {{ $u->pagado_mes ? 'disabled' : '' }}>
                                        <option value="">Selecciona...</option>
                                        @foreach ($cortadores as $c)
                                        <option value="{{ $c->id }}" {{ $u->cortador_id == $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <select @change="updateUser({{ $u->id }}, $event.target.value, 'estado_corte')"
                                        class="form-select text-xs rounded border-gray-300 dark:border-gray-600 dark:bg-gray-700 w-full"
                                        {{ $u->pagado_mes ? 'disabled' : '' }}>
                                        <option value="">Selecciona...</option>
                                        <option value="Cortado" {{ $u->estado_corte === 'Cortado' ? 'selected' : '' }}>Cortado</option>
                                        <option value="Offline" {{ $u->estado_corte === 'Offline' ? 'selected' : '' }}>Offline</option>
                                        <option value="Ya cortado" {{ $u->estado_corte === 'Ya cortado' ? 'selected' : '' }}>Ya cortado</option>
                                        <option value="NO_ESTABA" {{ $u->estado_corte === 'NO_ESTABA' ? 'selected' : '' }}>NO_ESTABA</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="mt-6">
                    {{ $usuarios->links() }}
                </div>
            </div>
        </div>

        <!-- Modal de Configuración de Cortadores -->
        {{-- Se cierra con Esc, con la X o tocando fuera. z-index 70: queda por encima del menú lateral (60). --}}
        <div x-show="openConfigModal" x-cloak x-transition.opacity
             x-on:click.self="openConfigModal = false"
             x-on:keydown.escape.window="openConfigModal = false"
             x-init="$watch('openConfigModal', abierto => abierto && $nextTick(() => $refs.nuevoCortador.focus()))"
             class="modal-cortadores">
            <div class="modal-cortadores-panel" role="dialog" aria-modal="true" aria-labelledby="cortadores-titulo">
                <div class="mc-header">
                    <div>
                        <h3 id="cortadores-titulo" class="mc-titulo">Cortadores</h3>
                        <p class="mc-sub">Personas que aparecen en «¿Quién cortó?».</p>
                    </div>
                    <button type="button" @click="openConfigModal = false" class="mc-cerrar" aria-label="Cerrar">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="mc-body">
                    <label for="nuevo-cortador" class="mc-label">Agregar cortador</label>
                    <form class="mc-form" x-on:submit.prevent="addCortador()">
                        <input id="nuevo-cortador" type="text" x-model="nuevoNombre" x-ref="nuevoCortador" placeholder="Nombre" autocomplete="off"
                            class="form-input rounded-lg border-gray-300 focus:border-green-600 focus:ring-green-600">
                        <button type="submit" class="btn btn-primary">Añadir</button>
                    </form>

                    <div class="mc-lista">
                        <template x-for="c in cortadores" :key="c.id">
                            <div class="mc-item">
                                <span x-text="c.nombre"></span>
                                <button type="button" @click="removeCortador(c.id)" class="mc-eliminar"
                                    :title="'Eliminar ' + c.nombre" :aria-label="'Eliminar ' + c.nombre">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </template>
                        <p x-show="cortadores.length === 0" class="mc-vacio">Aún no hay cortadores. Agrega el primero arriba.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast de Notificación eliminado para usar SweetAlert2 -->
    </div>

    <script>
        function cortesManager() {
            return {
                openConfigModal: false,
                nuevoNombre: '',
                soloPorCortar: false,
                cortadores: @json($cortadores),

                filterRows() {
                    const rows = document.querySelectorAll('.fila-corte');
                    rows.forEach(row => {
                        if (this.soloPorCortar && row.dataset.pagado === '1') {
                            row.classList.add('hidden');
                        } else {
                            row.classList.remove('hidden');
                        }
                    });
                },
                
                async updateUser(id, value, field) {
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const body = {};
                        body[field] = value;
                        
                        const r = await fetch(`{{ url('/tecnico/cortes') }}/${id}/update`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify(body)
                        });
                        
                        if(r.ok) {
                            this.triggerToast('✅ Cambios guardados');
                        }
                    } catch(e) {
                        console.error(e);
                    }
                },

                async addCortador() {
                    if(!this.nuevoNombre) return;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const r = await fetch("{{ route('tecnico.cortes.cortadores.store') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({ nombre: this.nuevoNombre })
                        });
                        const j = await r.json();
                        if(j.ok) {
                            this.cortadores.push(j.cortador);
                            this.nuevoNombre = '';
                            this.triggerToast('✅ Cortador añadido');
                            setTimeout(() => window.location.reload(), 1000);
                        }
                    } catch(e) {
                        console.error(e);
                    }
                },

                async removeCortador(id) {
                    const result = await Swal.fire({
                        title: '¿Estás seguro?',
                        text: "Se eliminará este cortador permanentemente",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar',
                        background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                        color: document.documentElement.classList.contains('dark') ? '#fff' : '#000'
                    });

                    if (!result.isConfirmed) return;

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const url = "{{ route('tecnico.cortes.cortadores.destroy', ['id' => 'PLACEHOLDER']) }}".replace('PLACEHOLDER', id);
                        const r = await fetch(url, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': token
                            }
                        });
                        if(r.ok) {
                            this.cortadores = this.cortadores.filter(c => c.id !== id);
                            this.triggerToast('✅ Cortador eliminado');
                        }
                    } catch(e) {
                        console.error(e);
                    }
                },

                triggerToast(title) {
                    Swal.fire({
                        toast: true,
                        position: 'bottom-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                        icon: 'success',
                        title: title,
                        background: document.documentElement.classList.contains('dark') ? '#1f2937' : '#fff',
                        color: document.documentElement.classList.contains('dark') ? '#fff' : '#000'
                    });
                }
            }
        }
    </script>

    <style>
        /* Targets grandes para uso vía AnyDesk (mouse impreciso/lag remoto) */
        #cortes-view .btn,
        #cortes-view select.form-select,
        #cortes-view input.form-input {
            min-height: 2.75rem;
            font-size: 0.95rem;
        }
        #cortes-view select.form-select { padding: 0.5rem 0.75rem; min-width: 150px; }
        #cortes-view input[type="checkbox"] { width: 1.375rem; height: 1.375rem; }
        #cortes-view label.flex.items-center.gap-2 { padding: 0.5rem 0.75rem; }
        #cortes-view table td, #cortes-view table th { padding-top: 1rem; padding-bottom: 1rem; }
        #cortes-view .fila-corte a { display: inline-block; padding: 0.15rem 0; }

        /* Estado de corte por fila: verde suave = no cortar este mes, barra roja = por cortar */
        #cortes-view .corte-ok { background-color: #f0fdf4; }
        #cortes-view tr.corte-ok > td:first-child { box-shadow: inset 4px 0 0 #22c55e; }
        #cortes-view tr.corte-pendiente > td:first-child { box-shadow: inset 4px 0 0 #ef4444; }
        /* Tarjetas (celular): sombra interior en vez de border-left, porque .border de Bootstrap lleva !important */
        #cortes-view div.corte-ok { box-shadow: inset 4px 0 0 #22c55e; }
        #cortes-view div.corte-pendiente { box-shadow: inset 4px 0 0 #ef4444; }
        /* Ventana de cortadores (medidas propias: las utilidades p-*, gap-* de Bootstrap pisan a Tailwind) */
        #cortes-view .modal-cortadores { position: fixed; inset: 0; z-index: 70; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(17, 24, 39, 0.45); }
        #cortes-view .modal-cortadores-panel { width: 100%; max-width: 28rem; background: #fff; border-radius: 0.75rem; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18); overflow: hidden; }
        #cortes-view .mc-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.25rem 1rem; border-bottom: 1px solid #f3f4f6; }
        #cortes-view .mc-titulo { margin: 0; font-size: 1rem; font-weight: 600; color: #111827; }
        #cortes-view .mc-sub { margin: 0.25rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #cortes-view .mc-cerrar,
        #cortes-view .mc-eliminar { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; flex-shrink: 0; border: 0; border-radius: 0.5rem; background: transparent; color: #9ca3af; transition: background-color .15s, color .15s; }
        #cortes-view .mc-cerrar:hover { background: #f3f4f6; color: #374151; }
        #cortes-view .mc-eliminar:hover { background: #fef2f2; color: #dc2626; }
        #cortes-view .mc-cerrar svg,
        #cortes-view .mc-eliminar svg { width: 1.125rem; height: 1.125rem; }
        #cortes-view .mc-body { padding: 1rem 1.25rem 1.25rem; }
        #cortes-view .mc-label { display: block; margin-bottom: 0.375rem; font-size: 0.8125rem; font-weight: 500; color: #374151; }
        #cortes-view .mc-form { display: flex; gap: 0.5rem; margin: 0 0 1rem; }
        #cortes-view .mc-form .form-input { flex: 1 1 auto; min-width: 0; }
        #cortes-view .mc-lista { max-height: 15rem; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
        #cortes-view .mc-item { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.375rem 0.375rem 0.375rem 0.875rem; font-size: 0.875rem; color: #111827; }
        #cortes-view .mc-item + .mc-item { border-top: 1px solid #f3f4f6; }
        #cortes-view .mc-vacio { margin: 0; padding: 1.5rem 1rem; text-align: center; font-size: 0.875rem; color: #6b7280; }

        /* Estado y pago en texto plano: sin pastillas ni iconos, el color lleva la información */
        #cortes-view .estado-corte { font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; white-space: nowrap; }
        #cortes-view .estado-corte.ok { color: #15803d; }
        #cortes-view .estado-corte.pendiente { color: #dc2626; }
        #cortes-view .estado-pago { margin-top: 0.25rem; font-size: 0.75rem; color: #6b7280; font-variant-numeric: tabular-nums; white-space: nowrap; }
        #cortes-view .estado-pago.ok { color: #15803d; }
        #cortes-view .estado-pago .sep { margin: 0 0.375rem; color: #d1d5db; }
        #cortes-view .estado-pago .monto { color: #b91c1c; font-weight: 600; }

        @media (max-width: 640px) {
            .max-w-7xl { padding-left: 0.75rem; padding-right: 0.75rem; }
            .max-w-7xl .p-6 { padding: 0.75rem; }
            /* Buscador y filtros */
            .max-w-7xl .flex.flex-col.md\:flex-row { flex-direction: column; align-items: stretch; gap: 0.75rem; }
            .max-w-7xl .flex.items-center.gap-4 { flex-direction: column; align-items: stretch; gap: 0.75rem; }
            .max-w-7xl form.flex.gap-2 { flex-direction: column; }
            .max-w-7xl form.flex.gap-2 .form-input { width: 100%; max-width: none; }
            .max-w-7xl .btn { padding: 0.5rem 0.75rem; font-size: 0.875rem; }
            .max-w-7xl label.flex.items-center.gap-2 { flex-direction: row; justify-content: center; padding: 0.5rem; background: #f9fafb; border-radius: 0.375rem; }
            /* Botones de acción */
            .max-w-7xl .flex.gap-2 { flex-wrap: wrap; }
            .max-w-7xl .flex.gap-2 > * { flex: 1 1 100%; }
            /* Modal */
            .max-w-7xl .max-w-xs { max-width: 90vw; }
        }
    </style>
</x-app-tecnico-layout>
