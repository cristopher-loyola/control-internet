{{-- Situación de pago en texto plano. pago_label viene del controlador como
     "Adeuda desde Agosto · $1,500.00" o "Al corriente"; aquí solo se separa el monto para resaltarlo. --}}
@php
    [$pagoTexto, $pagoMonto] = array_pad(explode(' · ', (string) $u->pago_label, 2), 2, null);
@endphp
<div class="estado-pago {{ $u->pago_al_corriente ? 'ok' : '' }}">
    @if ($u->pago_al_corriente)
        Al corriente
    @else
        {{ $pagoTexto }}@if ($pagoMonto)<span class="sep">·</span><span class="monto">{{ $pagoMonto }}</span>@endif
    @endif
</div>
