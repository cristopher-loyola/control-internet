{{-- IP del cliente como enlace para abrir su equipo (igual que en Cortes).
     Solo se enlaza si es una IPv4 válida; en la BD muchos clientes tienen "-" como IP vacía.
     $vacio: texto cuando no hay IP (por defecto «—»). --}}
@php
    $ipTexto = trim((string) ($ip ?? ''));
    $ipTexto = in_array($ipTexto, ['', '-'], true) ? null : $ipTexto;
    $ipValida = $ipTexto !== null && filter_var($ipTexto, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
@endphp
@if ($ipValida)
    <a href="http://{{ $ipTexto }}" target="_blank" rel="noopener noreferrer" x-on:click.stop
       class="text-indigo-600 hover:text-indigo-800 hover:underline dark:text-indigo-400 dark:hover:text-indigo-300">{{ $ipTexto }}</a>
@else
    {{ $ipTexto ?? ($vacio ?? '—') }}
@endif
