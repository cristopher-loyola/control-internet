{{-- Punto de color según la regla de Cortes ($estado viene del controlador):
     al-corriente = verde, mes-actual = amarillo (solo debe el mes en curso, aún no se corta),
     corte = rojo (debe meses anteriores: por cortar). Estilos en la vista de Clientes. --}}
@php
    $textoPunto = [
        'al-corriente' => 'Al corriente',
        'mes-actual' => 'Debe solo el mes en curso',
        'corte' => 'Debe meses anteriores: por cortar',
    ][$estado] ?? 'Al corriente';
@endphp
<span class="punto-pago {{ $estado }}" role="img" aria-label="{{ $textoPunto }}" title="{{ $textoPunto }}"></span>
