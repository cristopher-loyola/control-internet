{{-- Misma página en Contrataciones y en Soporte Técnico: cambia el menú (layout) y las rutas --}}
<x-dynamic-component :component="'app-' . $perfil . '-layout'" title="Contratos">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Contratos</h2>
    </x-slot>

    {{-- Medidas en CSS propio: Bootstrap pisa p-*, px-* y márgenes --}}
    <style>
        #contr-contratos { padding: 1rem; color: #151615; }
        #contr-contratos .ct-barra { display: grid; grid-template-columns: minmax(0, 1fr); gap: .75rem; margin-bottom: 1rem; }
        #contr-contratos .ct-titulo { margin: 0; font-size: 1.25rem; font-weight: 600; color: #111827; }
        #contr-contratos .ct-barra .btn { min-height: 2.5rem; white-space: nowrap; }
        #contr-contratos .ct-vacio { max-width: 28rem; margin: 2rem auto; padding: 2rem 1.25rem; border: 1px dashed #E6E6E6; border-radius: .75rem; text-align: center; }
        #contr-contratos .ct-vacio svg { width: 2rem; height: 2rem; margin: 0 auto .75rem; color: #9ca3af; }
        #contr-contratos .ct-vacio h3 { margin: 0 0 .375rem; font-size: 1rem; font-weight: 600; }
        #contr-contratos .ct-vacio p { margin: 0; font-size: .875rem; color: #6b7280; }
        @media (min-width: 640px) {
            #contr-contratos { padding: 1.5rem; }
            #contr-contratos .ct-barra { display: flex; align-items: center; justify-content: flex-end; }
            #contr-contratos .ct-titulo { margin-right: auto; font-size: 1.5rem; }
        }

        /* Modal para elegir el tipo (fuera de #contr-contratos: el modal se dibuja aparte) */
        .ct-tipos { list-style: none; margin: 1rem 0 0; padding: 0; display: grid; gap: .5rem; }
        .ct-tipo { display: flex; align-items: center; gap: .75rem; min-height: 3.5rem; padding: .625rem .875rem; border: 1px solid #E6E6E6;
                   border-radius: .75rem; color: #151615 !important; text-decoration: none !important; transition: background-color .15s, border-color .15s; }
        .ct-tipo:hover { background: #F3F3F3; border-color: #d1d5db; }
        .ct-tipo:focus-visible { outline: 2px solid #151615; outline-offset: 2px; }
        .ct-tipo-texto { flex: 1; min-width: 0; }
        .ct-tipo-nombre { display: block; font-size: .9375rem; font-weight: 600; }
        .ct-tipo-detalle { display: block; font-size: .8125rem; color: #6b7280; }
        .ct-tipo svg { width: 1rem; height: 1rem; flex-shrink: 0; color: #9ca3af; }
        .ct-cancelar { display: flex; justify-content: flex-end; margin-top: 1rem; }
        .ct-cancelar button { min-height: 2.5rem; padding: 0 1rem; border: 0; border-radius: .5rem; background: none; color: #6b7280; font-size: .875rem; }
        .ct-cancelar button:hover { background: #F3F3F3; color: #151615; }
    </style>

    <div id="contr-contratos">
        <div class="ct-barra">
            {{-- Soporte Técnico no muestra el encabezado del layout: el título va en la página, como en sus otras secciones --}}
            @if ($perfil === 'tecnico')
                <h1 class="ct-titulo">Contratos</h1>
            @endif
            <button type="button" class="btn btn-primary"
                    x-data x-on:click.prevent="$dispatch('open-modal', 'contratos-nuevo')">
                Nuevo contrato
            </button>
        </div>

        <div class="ct-vacio">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3>Llena e imprime contratos</h3>
            <p>Usa <strong>Nuevo contrato</strong> y elige el tipo para empezar.</p>
        </div>
    </div>

    <x-modal name="contratos-nuevo" maxWidth="md" focusable>
        <div class="p-6">
            <h3 class="text-lg font-medium text-gray-900">Nuevo contrato</h3>
            <p class="mt-1 text-sm text-gray-600">Elige el tipo de contrato de adhesión.</p>

            <ul class="ct-tipos">
                @foreach ($tipos as $clave => $t)
                    <li>
                        <a href="{{ route($perfil . '.contratos.crear', $clave) }}" class="ct-tipo">
                            <span class="ct-tipo-texto">
                                <span class="ct-tipo-nombre">{{ $t['nombre'] }}</span>
                                <span class="ct-tipo-detalle">{{ $t['detalle'] }}</span>
                            </span>
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="ct-cancelar">
                <button type="button" x-on:click="$dispatch('close')">Cancelar</button>
            </div>
        </div>
    </x-modal>
</x-dynamic-component>
