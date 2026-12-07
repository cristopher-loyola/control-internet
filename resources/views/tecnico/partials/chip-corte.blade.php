{{-- Etiqueta del estado de corte de un cliente en la vista de Cortes de Soporte Técnico.
     $noCortar = true cuando el cliente no debe cortarse este mes (antes se pintaba la fila en verde). --}}
@if ($noCortar)
    <span class="chip-corte ok">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
        </svg>
        No cortar
    </span>
@else
    <span class="chip-corte pendiente">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.121 14.121L19 19m-7-7l7 7m-7-7l-2.879 2.879M12 12L9.121 9.121m0 0L5 5m4.121 4.121L5 19m10.879-10.879L19 5m-4.121 4.121l-2.879-2.879M12 12l2.879-2.879"/>
        </svg>
        Por cortar
    </span>
@endif
