{{--
    Ventana "Números disponibles" (Clientes de Admin y de Pagos).

    Usa el estado y las funciones del componente Alpine de la página que la incluye:
    numerosFiltrados, totalDisponibles, ultimoNumero, rangoInicio, rangoFin,
    busquedaNumero, current_page, last_page, numeroCopiado, cargandoNumeros,
    copiandoLista, listaCopiada,
    filtrarNumeros(), cargarPagina(), paginasVisibles(), copiarNumero(),
    copiarLista(), apartarNumero(), liberarNumero().

    Uso: <x-numeros-disponibles-modal name="admin-clientes-numeros-disponibles"
                                      :export-url="route('admin.clientes.numeros-disponibles.export')" />
--}}
@props(['name', 'exportUrl'])

{{-- Sin "focusable": el primer botón ahora es "Copiar lista"; al abrir, el cursor va directo a "Buscar número" --}}
<x-modal :name="$name" maxWidth="2xl">
    <div class="nd" :class="{ 'nd--cargando': cargandoNumeros }"
         x-on:open-modal.window="if ($event.detail === '{{ $name }}') setTimeout(() => $refs.buscarNumero.focus(), 100)">
        <style>
            .nd {
                --nd-tinta: #0f172a;
                --nd-texto: #334155;
                --nd-suave: #64748b;
                --nd-borde: #e2e8f0;
                --nd-borde-fuerte: #cbd5e1;
                --nd-fondo: #f8fafc;
                --nd-azul: #2563eb;
                --nd-verde: #15803d;
                --nd-ambar-fondo: #fffbeb;
                --nd-ambar-borde: #fcd34d;
                --nd-ambar-texto: #92400e;
                position: relative;
                padding: 1.5rem;
                color: var(--nd-texto);
            }

            /* Encabezado */
            .nd-titulo { margin: 0; padding-right: 2.5rem; font-size: 1.125rem; font-weight: 600; color: var(--nd-tinta); line-height: 1.3; }
            .nd-resumen-fila { display: flex; flex-wrap: wrap; align-items: center; gap: 0 0.5rem; margin-top: 0.125rem; }
            .nd-resumen { margin: 0; font-size: 0.875rem; color: var(--nd-suave); font-variant-numeric: tabular-nums; }
            .nd-resumen strong { font-weight: 600; color: var(--nd-tinta); }
            .nd .nd-copiar-lista { display: inline-flex; align-items: center; gap: 0.375rem; font-variant-numeric: tabular-nums; }
            .nd .nd-copiar-lista:disabled { color: #94a3b8; background: transparent; cursor: not-allowed; }
            .nd-cerrar { position: absolute; top: 1.125rem; right: 1.125rem; display: inline-flex; align-items: center; justify-content: center;
                width: 2.25rem; height: 2.25rem; border: 0; border-radius: 0.5rem; background: transparent; color: var(--nd-suave); }
            .nd-cerrar:hover { background: #f1f5f9; color: var(--nd-tinta); }

            /* Filtros */
            .nd-filtros { display: grid; grid-template-columns: 1fr 6.5rem 6.5rem; gap: 0.75rem; margin-top: 1.25rem; align-items: end; }
            .nd-campo { display: flex; flex-direction: column; gap: 0.375rem; margin: 0; }
            .nd-etiqueta { font-size: 0.8125rem; font-weight: 500; color: var(--nd-texto); }
            .nd-control { position: relative; }
            .nd-control svg { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
            .nd .nd-input { width: 100%; height: 2.5rem; padding: 0 0.75rem; border: 1px solid var(--nd-borde-fuerte); border-radius: 0.5rem;
                background: #fff; color: var(--nd-tinta); font-size: 0.9375rem; font-variant-numeric: tabular-nums; box-shadow: none; }
            .nd .nd-input--icono { padding-left: 2.25rem; }
            .nd .nd-input::placeholder { color: #94a3b8; }
            .nd .nd-input:focus { outline: none; border-color: var(--nd-azul); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15); }
            .nd .nd-input::-webkit-outer-spin-button,
            .nd .nd-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
            .nd .nd-input[type=number] { -moz-appearance: textfield; }
            .nd-limpiar { display: flex; justify-content: flex-end; margin-top: 0.5rem; }

            /* Botones de texto (Limpiar, Copiar, Apartar, Liberar) */
            .nd-texto-boton { padding: 0.25rem 0.5rem; border: 0; border-radius: 0.375rem; background: transparent; font-size: 0.8125rem; font-weight: 500; line-height: 1.25; }
            .nd-limpiar .nd-texto-boton { color: var(--nd-suave); }
            .nd-limpiar .nd-texto-boton:hover { color: var(--nd-tinta); background: #f1f5f9; }

            /* Tablero de números */
            .nd-tablero { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.5rem; margin-top: 1rem; min-height: 21rem; align-content: start; transition: opacity 0.15s ease; }
            .nd--cargando .nd-tablero { opacity: 0.45; pointer-events: none; }
            .nd-numero { display: flex; flex-direction: column; justify-content: space-between; gap: 0.5rem; min-height: 4rem; padding: 0.625rem 0.5rem 0.5rem 0.75rem;
                border: 1px solid var(--nd-borde); border-radius: 0.5rem; background: #fff; transition: border-color 0.15s ease; }
            .nd-numero:hover { border-color: var(--nd-borde-fuerte); }
            .nd-numero-fila { display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem; }
            .nd-numero-valor { font-size: 1.125rem; font-weight: 600; color: var(--nd-tinta); font-variant-numeric: tabular-nums; letter-spacing: 0.01em; }
            .nd-numero-estado { font-size: 0.6875rem; font-weight: 600; color: var(--nd-ambar-texto); }
            .nd-numero--apartado { background: var(--nd-ambar-fondo); border-color: var(--nd-ambar-borde); }
            .nd-numero--apartado .nd-numero-valor { color: var(--nd-ambar-texto); }
            .nd-acciones { display: flex; gap: 0.125rem; margin-left: -0.5rem; }
            .nd-copiar { color: var(--nd-azul); }
            .nd-copiar:hover { background: #eff6ff; }
            .nd-copiar.nd-hecho { color: var(--nd-verde); }
            .nd-apartar { color: var(--nd-suave); }
            .nd-apartar:hover { color: var(--nd-tinta); background: #f1f5f9; }
            .nd-liberar { color: #b91c1c; }
            .nd-liberar:hover { background: #fef2f2; }

            /* Vacío */
            .nd-vacio { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem;
                min-height: 21rem; padding: 2rem 1rem; text-align: center; border: 1px dashed var(--nd-borde-fuerte); border-radius: 0.5rem; background: var(--nd-fondo); }
            .nd-vacio p { margin: 0; font-size: 0.9375rem; color: var(--nd-texto); }

            /* Pie: sacar la lista (copiar / Excel) y páginas */
            .nd-pie { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--nd-borde); }
            .nd-boton { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; height: 2.25rem; padding: 0 0.875rem; border: 1px solid var(--nd-borde-fuerte); border-radius: 0.5rem;
                background: #fff; color: var(--nd-tinta); font-size: 0.875rem; font-weight: 500; line-height: 1; text-decoration: none; white-space: nowrap; font-variant-numeric: tabular-nums; }
            .nd-boton:hover { background: #f1f5f9; color: var(--nd-tinta); text-decoration: none; }
            .nd-exportar svg { color: var(--nd-verde); }
            .nd-paginas { display: flex; align-items: center; gap: 0.25rem; }
            .nd-paginas-texto { margin-right: 0.5rem; font-size: 0.8125rem; color: var(--nd-suave); font-variant-numeric: tabular-nums; }
            .nd-pagina { min-width: 2.25rem; height: 2.25rem; padding: 0 0.5rem; border: 1px solid transparent; border-radius: 0.5rem; background: transparent;
                color: var(--nd-texto); font-size: 0.875rem; font-weight: 500; font-variant-numeric: tabular-nums; }
            .nd-pagina:hover:not(:disabled) { background: #f1f5f9; }
            .nd-pagina[aria-current="page"] { border-color: var(--nd-borde-fuerte); background: #fff; color: var(--nd-tinta); font-weight: 600; }
            .nd-pagina:disabled { color: #cbd5e1; cursor: not-allowed; }

            /* Foco visible con teclado */
            .nd button:focus-visible, .nd a:focus-visible { outline: 2px solid var(--nd-azul); outline-offset: 2px; }

            /* Solo para lectores de pantalla */
            .nd-solo-lector { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

            @media (max-width: 640px) {
                .nd { padding: 1.25rem 1rem; }
                .nd-filtros { grid-template-columns: 1fr 1fr; }
                .nd-campo--buscar { grid-column: 1 / -1; }
                .nd-tablero { grid-template-columns: repeat(2, minmax(0, 1fr)); min-height: 0; }
                .nd-vacio { min-height: 12rem; }
                .nd-pie { flex-direction: column-reverse; align-items: stretch; }
                .nd-paginas { justify-content: center; flex-wrap: wrap; }
                .nd-exportar { justify-content: center; }
            }
            @media (prefers-reduced-motion: reduce) {
                .nd *, .nd { transition: none !important; }
            }
        </style>

        {{-- Encabezado --}}
        <h3 class="nd-titulo">Números disponibles</h3>
        <div class="nd-resumen-fila">
            <p class="nd-resumen" x-show="!busquedaNumero">
                <strong x-text="Number(totalDisponibles || 0).toLocaleString('es-MX')"></strong>
                <span x-text="Number(totalDisponibles) === 1 ? 'libre' : 'libres'"></span>
                del <span x-text="rangoInicio || 1000"></span> al <span x-text="rangoFin || ultimoNumero"></span>
            </p>
            <p class="nd-resumen" x-show="busquedaNumero" x-cloak>
                Buscando el número <strong x-text="busquedaNumero"></strong>
            </p>
            {{-- Copia todos los libres del rango (todas las páginas, sin los apartados) como texto para mandarlo por mensaje --}}
            <button type="button" class="nd-texto-boton nd-copiar nd-copiar-lista" :class="{ 'nd-hecho': listaCopiada }"
                    x-on:click="copiarLista()" :disabled="copiandoLista || numerosFiltrados.length === 0"
                    title="Copia como texto todos los números libres del rango, de todas las páginas, sin los apartados">
                <svg x-show="!listaCopiada" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg>
                <svg x-show="listaCopiada" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5 10 17l9-10"/></svg>
                <span x-text="copiandoLista ? 'Copiando…' : (listaCopiada ? listaCopiada.toLocaleString('es-MX') + ' copiados' : 'Copiar lista')">Copiar lista</span>
            </button>
        </div>

        {{-- Filtros --}}
        <div class="nd-filtros">
            <label class="nd-campo nd-campo--buscar">
                <span class="nd-etiqueta">Buscar número</span>
                <span class="nd-control">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                    <input type="number" inputmode="numeric" min="1000" class="nd-input nd-input--icono" placeholder="Ej. 1250"
                           x-ref="buscarNumero" x-model="busquedaNumero" x-on:input.debounce.300ms="filtrarNumeros()">
                </span>
            </label>
            <label class="nd-campo">
                <span class="nd-etiqueta">Desde</span>
                <input type="number" inputmode="numeric" min="1000" class="nd-input"
                       x-model="rangoInicio" x-on:input.debounce.500ms="filtrarNumeros()">
            </label>
            <label class="nd-campo">
                <span class="nd-etiqueta">Hasta</span>
                <input type="number" inputmode="numeric" class="nd-input" :placeholder="ultimoNumero"
                       x-model="rangoFin" x-on:input.debounce.500ms="filtrarNumeros()">
            </label>
        </div>
        <div class="nd-limpiar" x-show="busquedaNumero || rangoInicio != 1000 || (rangoFin && rangoFin != ultimoNumero)" x-cloak>
            <button type="button" class="nd-texto-boton"
                    x-on:click="busquedaNumero = ''; rangoInicio = 1000; rangoFin = ultimoNumero; filtrarNumeros()">Limpiar filtros</button>
        </div>

        {{-- Tablero de números --}}
        <div class="nd-tablero" role="list" aria-label="Números disponibles">
            <template x-for="item in numerosFiltrados" :key="item.numero">
                <div class="nd-numero" role="listitem" :class="{ 'nd-numero--apartado': item.esta_apartado }">
                    <div class="nd-numero-fila">
                        <span class="nd-numero-valor" x-text="item.numero"></span>
                        <span class="nd-numero-estado" x-show="item.esta_apartado">Apartado</span>
                    </div>
                    <div class="nd-acciones">
                        <button type="button" class="nd-texto-boton nd-copiar" :class="{ 'nd-hecho': numeroCopiado === item.numero }"
                                x-on:click="copiarNumero(item.numero)"
                                x-text="numeroCopiado === item.numero ? 'Copiado' : 'Copiar'"
                                :title="'Copiar ' + item.numero"></button>
                        <button type="button" class="nd-texto-boton nd-apartar" x-show="!item.esta_apartado"
                                x-on:click="apartarNumero(item.numero)" :title="'Apartar ' + item.numero">Apartar</button>
                        <button type="button" class="nd-texto-boton nd-liberar" x-show="item.esta_apartado"
                                x-on:click="liberarNumero(item.numero)" :title="'Liberar ' + item.numero">Liberar</button>
                    </div>
                </div>
            </template>

            <div class="nd-vacio" x-show="!cargandoNumeros && numerosFiltrados.length === 0" x-cloak>
                <p x-show="busquedaNumero">El número <strong x-text="busquedaNumero"></strong> no está disponible.</p>
                <p x-show="!busquedaNumero">No hay números libres en este rango.</p>
                <button type="button" class="nd-texto-boton nd-copiar"
                        x-show="busquedaNumero || rangoInicio != 1000 || (rangoFin && rangoFin != ultimoNumero)"
                        x-on:click="busquedaNumero = ''; rangoInicio = 1000; rangoFin = ultimoNumero; filtrarNumeros()">Limpiar filtros</button>
            </div>
        </div>

        {{-- Aviso para lectores de pantalla al copiar --}}
        <p class="nd-solo-lector" aria-live="polite"
           x-text="listaCopiada ? listaCopiada + ' números copiados como texto' : (numeroCopiado ? 'Número ' + numeroCopiado + ' copiado' : '')"></p>

        {{-- Pie: exportar y páginas --}}
        <div class="nd-pie">
            <a class="nd-boton nd-exportar"
               :href="`{{ $exportUrl }}?rango_inicio=${rangoInicio || 1000}&rango_fin=${rangoFin || ultimoNumero}`">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                Exportar a Excel
            </a>
            <nav class="nd-paginas" x-show="last_page > 1" aria-label="Páginas">
                <span class="nd-paginas-texto">Página <span x-text="current_page"></span> de <span x-text="last_page"></span></span>
                {{-- current_page llega como texto desde el servidor ("5"): se convierte a número
                     para que "5" + 1 sea 6 y no "51" --}}
                <button type="button" class="nd-pagina" x-on:click="cargarPagina(Number(current_page) - 1)" :disabled="Number(current_page) <= 1" aria-label="Página anterior">&lsaquo;</button>
                <template x-for="page in paginasVisibles()" :key="page">
                    <button type="button" class="nd-pagina" x-on:click="cargarPagina(page)" x-text="page"
                            :aria-current="page === Number(current_page) ? 'page' : null"></button>
                </template>
                <button type="button" class="nd-pagina" x-on:click="cargarPagina(Number(current_page) + 1)" :disabled="Number(current_page) >= Number(last_page)" aria-label="Página siguiente">&rsaquo;</button>
            </nav>
        </div>

        {{-- Cerrar: va al final del código para que con Tab se llegue después de todo lo demás --}}
        <button type="button" class="nd-cerrar" x-on:click="$dispatch('close')" aria-label="Cerrar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
</x-modal>
