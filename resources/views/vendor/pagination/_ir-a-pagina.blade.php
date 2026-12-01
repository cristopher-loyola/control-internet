{{--
    Atajo "Ir a la página N" para la paginación.
    Conserva los filtros de la URL (búsqueda, rango, etc.) y solo cambia el número de página.
    Si escriben un número fuera de rango se ajusta a la primera o la última página.
--}}
@php($idIrPagina = 'ir-pagina-' . $paginator->getPageName() . '-' . uniqid())
<form
    class="inline-flex items-center gap-2"
    data-page-name="{{ $paginator->getPageName() }}"
    data-last="{{ $paginator->lastPage() }}"
    onsubmit="event.preventDefault();
        var n = parseInt(this.elements.pagina.value, 10);
        if (isNaN(n)) { return; }
        n = Math.min(Math.max(n, 1), parseInt(this.dataset.last, 10));
        var u = new window.URL(window.location.href);
        u.searchParams.set(this.dataset.pageName, n);
        window.location.href = u.toString();"
>
    <label for="{{ $idIrPagina }}" class="text-sm text-gray-600 whitespace-nowrap mb-0">Ir a la página</label>
    <input
        id="{{ $idIrPagina }}"
        type="number"
        name="pagina"
        min="1"
        placeholder="{{ $paginator->currentPage() }}"
        title="Escribe un número del 1 al {{ $paginator->lastPage() }} y presiona Enter"
        class="w-20 px-2 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-md leading-5 text-center"
        required
    >
    <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md leading-5 hover:bg-gray-100">
        Ir
    </button>
</form>
