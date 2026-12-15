<x-app-contrataciones-layout title="Buscar historial">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            Resultados de búsqueda de historial
        </h2>
    </x-slot>

    {{-- Medidas en CSS propio: Bootstrap pisa p-*, px-* y márgenes de ul/dl/dd --}}
    <style>
        #contr-hbuscar { padding: 1rem; color: #151615; }
        #contr-hbuscar .hb-barra { display: flex; flex-direction: column; gap: .75rem; margin-bottom: 1rem; }
        #contr-hbuscar .hb-volver { color: #151615; font-size: .875rem; font-weight: 500; }
        #contr-hbuscar .hb-form { display: flex; gap: .5rem; margin: 0; }
        #contr-hbuscar .hb-form input { flex: 1; min-width: 0; min-height: 2.5rem; border-radius: .5rem; border-color: #d1d5db; }
        #contr-hbuscar .hb-form .btn { min-height: 2.5rem; }
        #contr-hbuscar .hb-estado { display: inline-flex; align-items: center; padding: .125rem .5rem; border-radius: .375rem; font-size: .75rem; font-weight: 500; background: #ecfdf5; color: #065f46; }
        #contr-hbuscar .hb-estado.eliminado { background: #fef2f2; color: #991b1b; }
        #contr-hbuscar .hb-lista { list-style: none; padding: 0; margin: 0; display: grid; gap: .75rem; }
        #contr-hbuscar .hb-item { display: flex; align-items: center; gap: .75rem; padding: .875rem 1rem; border: 1px solid #E6E6E6; border-radius: .75rem; }
        #contr-hbuscar .hb-item-texto { flex: 1; min-width: 0; }
        #contr-hbuscar .hb-nombre { font-weight: 600; font-size: .9375rem; overflow-wrap: anywhere; }
        #contr-hbuscar .hb-sub { margin-top: .125rem; font-size: .8125rem; color: #6b7280; display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .5rem; }
        #contr-hbuscar .hb-item .btn { min-height: 2.5rem; display: inline-flex; align-items: center; flex-shrink: 0; }
        #contr-hbuscar .hb-tabla th, #contr-hbuscar .hb-tabla td { padding: .625rem .75rem !important; white-space: nowrap; font-size: .875rem; vertical-align: middle; }
        #contr-hbuscar .hb-tabla th { font-size: .6875rem; font-weight: 500; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; }
        #contr-hbuscar .hb-vacio { font-size: .875rem; color: #6b7280; }
        #contr-hbuscar .hb-solo-escritorio { display: none; }
        @media (min-width: 640px) {
            #contr-hbuscar { padding: 1.5rem; }
            #contr-hbuscar .hb-barra { flex-direction: row; align-items: center; justify-content: space-between; }
            #contr-hbuscar .hb-form input { width: 18rem; flex: none; }
        }
        @media (min-width: 1024px) {
            #contr-hbuscar .hb-solo-movil { display: none !important; }
            #contr-hbuscar .hb-solo-escritorio { display: block; }
        }
    </style>

    @php
        $items = isset($resultados) ? $resultados : (isset($usuarios) ? $usuarios->map(fn($u) => (object)[
            'numero_servicio' => $u->numero_servicio,
            'nombre_cliente' => $u->nombre_cliente,
            'telefono' => $u->telefono,
            'estado' => 'Activo',
        ]) : collect());
        $telefonoBonito = fn ($u) => \App\Models\Usuario::formatearTelefono($u->telefono) ?? ($u->telefono ?: '—');
    @endphp

    <div id="contr-hbuscar">
        <div class="hb-barra">
            <a href="{{ route('contrataciones.clientes.index') }}" class="hb-volver">← Clientes</a>
            <form method="GET" action="{{ route('contrataciones.clientes.historial.buscar') }}" class="hb-form" role="search">
                <input
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    class="form-input text-sm"
                    placeholder="Número o nombre de cliente"
                    aria-label="Buscar historial"
                />
                <button type="submit" class="btn btn-primary">Buscar</button>
            </form>
        </div>

        @if ($items->isEmpty())
            <p class="hb-vacio">No se encontraron clientes que coincidan con "{{ $q }}".</p>
        @else
            {{-- Celular y tablet: tarjetas --}}
            <ul class="hb-lista hb-solo-movil">
                @foreach ($items as $u)
                    <li class="hb-item">
                        <div class="hb-item-texto">
                            <div class="hb-nombre">{{ $u->nombre_cliente }}</div>
                            <div class="hb-sub">
                                <span>#{{ $u->numero_servicio ?? '—' }}</span>
                                <span>{{ $telefonoBonito($u) }}</span>
                                <span class="hb-estado {{ ($u->estado ?? 'Activo') === 'Eliminado' ? 'eliminado' : '' }}">{{ $u->estado ?? 'Activo' }}</span>
                            </div>
                        </div>
                        @if (!is_null($u->numero_servicio))
                            <a href="{{ route('contrataciones.clientes.historial', $u->numero_servicio) }}" class="btn btn-outline-secondary btn-sm">Historial</a>
                        @endif
                    </li>
                @endforeach
            </ul>

            {{-- Escritorio: tabla --}}
            <div class="hb-solo-escritorio overflow-x-auto border border-gray-200 rounded-lg">
                <table class="hb-tabla min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left">Número de Cliente</th>
                            <th class="text-left">Nombre</th>
                            <th class="text-left">Teléfono</th>
                            <th class="text-left">Estado</th>
                            <th class="text-right"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($items as $u)
                            <tr>
                                <td class="tabular-nums">{{ $u->numero_servicio ?? '—' }}</td>
                                <td>{{ $u->nombre_cliente }}</td>
                                <td class="tabular-nums">{{ $telefonoBonito($u) }}</td>
                                <td><span class="hb-estado {{ ($u->estado ?? 'Activo') === 'Eliminado' ? 'eliminado' : '' }}">{{ $u->estado ?? 'Activo' }}</span></td>
                                <td class="text-right">
                                    @if (!is_null($u->numero_servicio))
                                        <a href="{{ route('contrataciones.clientes.historial', $u->numero_servicio) }}" class="btn btn-outline-secondary btn-sm">Ver historial</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-contrataciones-layout>
