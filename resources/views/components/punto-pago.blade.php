{{-- Semáforo de pago con la regla de Cortes ($estado sale de MorosidadService::puntoPago):
     al-corriente = verde, mes-actual = amarillo (solo debe el mes en curso, aún no se corta),
     corte = rojo (debe el mes en curso y el mes pasado), moroso = negro (debe dos meses
     anteriores o más). Colores en línea para que no dependan del build de Tailwind ni choquen con Bootstrap. --}}
@props(['estado' => 'al-corriente'])
@php
    [$colorPunto, $textoPunto] = [
        'al-corriente' => ['#16a34a', 'Al corriente'],
        'mes-actual' => ['#f59e0b', 'Debe solo el mes en curso'],
        'corte' => ['#dc2626', 'Debe el mes en curso y el mes pasado'],
        'moroso' => ['#000000', 'Debe dos meses anteriores o más'],
    ][$estado] ?? ['#16a34a', 'Al corriente'];
@endphp
<span {{ $attributes->merge(['class' => "punto-pago {$estado}"]) }}
      style="display:inline-block;flex-shrink:0;width:.5rem;height:.5rem;border-radius:9999px;background-color:{{ $colorPunto }}"
      role="img" aria-label="{{ $textoPunto }}" title="{{ $textoPunto }}"></span>
