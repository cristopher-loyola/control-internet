{{-- Estado de corte de un cliente (vista de Cortes de Soporte Técnico): solo texto en color.
     $noCortar = true cuando el cliente no debe cortarse este mes. --}}
<span class="estado-corte {{ $noCortar ? 'ok' : 'pendiente' }}">{{ $noCortar ? 'No cortar' : 'Por cortar' }}</span>
