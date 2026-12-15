<x-app-contrataciones-layout title="Historial del número {{ $numero }}">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            Historial del número de cliente {{ $numero }}
        </h2>
    </x-slot>

    {{-- Medidas en CSS propio: Bootstrap pisa p-*, px-* y márgenes de ul/dl/dd --}}
    <style>
        #contr-historial { padding: 1rem; color: #151615; }
        #contr-historial .ch-barra { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem .75rem; margin-bottom: 1rem; }
        #contr-historial .ch-volver { color: #151615; font-size: .875rem; font-weight: 500; }
        #contr-historial .ch-asignado { font-size: .8125rem; color: #6b7280; }
        #contr-historial .ch-asignado strong { color: #151615; font-weight: 600; }
        #contr-historial .ch-accion { display: inline-flex; align-items: center; padding: .125rem .5rem; border-radius: .375rem; font-size: .6875rem; font-weight: 600; letter-spacing: .03em; }
        #contr-historial .ch-accion.create { background: #ecfdf5; color: #065f46; }
        #contr-historial .ch-accion.update { background: #fffbeb; color: #92400e; }
        #contr-historial .ch-accion.delete { background: #fef2f2; color: #991b1b; }
        #contr-historial .ch-lista { list-style: none; padding: 0; margin: 0; display: grid; gap: .75rem; }
        #contr-historial .ch-item { padding: .875rem 1rem; border: 1px solid #E6E6E6; border-radius: .75rem; }
        #contr-historial .ch-item-cabeza { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        #contr-historial .ch-fecha { font-size: .8125rem; color: #6b7280; font-variant-numeric: tabular-nums; }
        #contr-historial .ch-nombre { margin-top: .5rem; font-weight: 600; font-size: .9375rem; }
        #contr-historial .ch-datos { display: grid; grid-template-columns: 5.5rem 1fr; gap: .25rem .75rem; margin: .5rem 0 0; font-size: .8125rem; }
        #contr-historial .ch-datos dt { margin: 0; color: #6b7280; font-weight: 400; }
        #contr-historial .ch-datos dd { margin: 0; overflow-wrap: anywhere; }
        #contr-historial .ch-tabla th, #contr-historial .ch-tabla td { padding: .625rem .75rem !important; white-space: nowrap; font-size: .875rem; }
        #contr-historial .ch-tabla th { font-size: .6875rem; font-weight: 500; color: #6b7280; text-transform: uppercase; letter-spacing: .04em; }
        #contr-historial .ch-vacio { padding: 2rem 1rem; text-align: center; color: #6b7280; font-size: .875rem; }
        #contr-historial .ch-solo-escritorio { display: none; }
        @media (min-width: 640px) { #contr-historial { padding: 1.5rem; } }
        @media (min-width: 1024px) {
            #contr-historial .ch-solo-movil { display: none !important; }
            #contr-historial .ch-solo-escritorio { display: block; }
        }
    </style>

    @php
        $fechaHistorial = fn ($h) => optional($h->captured_at)->format('d/m/Y H:i') ?? $h->created_at->format('d/m/Y H:i');
        // Hay registros viejos con la acción en español ("Actualizado"): mismo color que su equivalente
        $claseAccion = fn ($h) => match (strtolower((string) $h->accion)) {
            'update', 'actualizado' => 'update',
            'delete', 'eliminado' => 'delete',
            default => 'create',
        };
        $paqueteHistorial = fn ($h) => !is_null($h->tarifa) ? '$' . number_format((float) $h->tarifa, 2) : '—';
    @endphp

    <div id="contr-historial">
        <div class="ch-barra">
            <a href="{{ route('contrataciones.clientes.index') }}" class="ch-volver">← Clientes</a>
            @if ($actual)
                <span class="ch-asignado">Asignado a <strong>{{ $actual->nombre_cliente }}</strong></span>
            @else
                <span class="ch-asignado">No asignado actualmente</span>
            @endif
        </div>

        {{-- Celular y tablet: tarjetas --}}
        <ul class="ch-lista ch-solo-movil">
            @forelse ($historial as $h)
                <li class="ch-item">
                    <div class="ch-item-cabeza">
                        <span class="ch-fecha">{{ $fechaHistorial($h) }}</span>
                        <span class="ch-accion {{ $claseAccion($h) }}">{{ strtoupper($h->accion) }}</span>
                    </div>
                    <div class="ch-nombre">{{ $h->nombre_cliente ?? '—' }}</div>
                    <dl class="ch-datos">
                        <dt>Paquete</dt>
                        <dd>
                            {{ $paqueteHistorial($h) }}
                            @if ($h->tecnologia || $h->megas)
                                <span class="text-gray-500"> · {{ collect([$h->tecnologia ? strtoupper($h->tecnologia) : null, $h->megas ? $h->megas . ' Mb' : null])->filter()->implode(' · ') }}</span>
                            @endif
                        </dd>
                        <dt>Uso</dt>
                        <dd>{{ $h->uso ?? '—' }}</dd>
                        <dt>Estatus</dt>
                        <dd>{{ optional($h->estatusServicio)->nombre ?? '—' }} · {{ optional($h->estado)->nombre ?? '—' }}</dd>
                    </dl>
                </li>
            @empty
                <li class="ch-vacio">Aún no hay historial registrado para este número.</li>
            @endforelse
        </ul>

        {{-- Escritorio: tabla --}}
        <div class="ch-solo-escritorio overflow-x-auto border border-gray-200 rounded-lg">
            <table class="ch-tabla min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left">Fecha</th>
                        <th class="text-left">Acción</th>
                        <th class="text-left">Nombre</th>
                        <th class="text-left">Uso</th>
                        <th class="text-left">Tecnología</th>
                        <th class="text-left">Megas</th>
                        <th class="text-left">Paquete</th>
                        <th class="text-left">Estado</th>
                        <th class="text-left">Estatus</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($historial as $h)
                        <tr>
                            <td class="tabular-nums">{{ $fechaHistorial($h) }}</td>
                            <td><span class="ch-accion {{ $claseAccion($h) }}">{{ strtoupper($h->accion) }}</span></td>
                            <td>{{ $h->nombre_cliente ?? '—' }}</td>
                            <td>{{ $h->uso ?? '—' }}</td>
                            <td>{{ $h->tecnologia ? strtoupper($h->tecnologia) : '—' }}</td>
                            <td>{{ $h->megas ?? '—' }}</td>
                            <td>{{ $paqueteHistorial($h) }}</td>
                            <td>{{ optional($h->estado)->nombre ?? '—' }}</td>
                            <td>{{ optional($h->estatusServicio)->nombre ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="ch-vacio">Aún no hay historial registrado para este número.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-contrataciones-layout>
