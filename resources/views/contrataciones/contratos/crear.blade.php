{{-- Misma página en Contrataciones y en Soporte Técnico: cambia el menú (layout) y las rutas --}}
<x-dynamic-component :component="'app-' . $perfil . '-layout'" title="Nuevo contrato">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Nuevo contrato</h2>
    </x-slot>

    {{-- Pantalla: formulario + vista previa. Medidas en CSS propio: Bootstrap pisa p-*, px-* y márgenes --}}
    <style>
        #contr-contrato { padding: 1rem; color: #151615; }
        #contr-contrato .cn-barra { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        #contr-contrato .cn-volver { display: inline-flex; align-items: center; gap: .375rem; min-height: 2.5rem; padding: 0 .875rem 0 .625rem;
                                     border-radius: .5rem; background: #F3F3F3; color: #151615 !important; font-size: .875rem; font-weight: 500;
                                     text-decoration: none !important; transition: background-color .15s; white-space: nowrap; }
        #contr-contrato .cn-volver:hover { background: #E6E6E6; }
        #contr-contrato .cn-volver:focus-visible { outline: 2px solid #151615; outline-offset: 2px; }
        #contr-contrato .cn-volver svg { width: 1rem; height: 1rem; flex-shrink: 0; }
        #contr-contrato .cn-barra .btn { min-height: 2.5rem; display: inline-flex; align-items: center; gap: .375rem; white-space: nowrap; }
        #contr-contrato .cn-barra .btn svg { width: 1rem; height: 1rem; }
        #contr-contrato .cn-acciones { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: .5rem; }
        #contr-contrato .cn-error { font-size: .8125rem; font-weight: 500; color: #b91c1c; }
        #contr-contrato .cn-tipo { margin: 0 0 1rem; font-size: .875rem; color: #6b7280; }
        #contr-contrato .cn-tipo strong { color: #151615; font-weight: 600; }

        #contr-contrato .cn-contenedor { container-type: inline-size; }
        #contr-contrato .cn-cuerpo { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }

        /* Formulario */
        /* El formulario se mide a sí mismo: si es ancho, varios campos por renglón (clases aN = N de 12 columnas) */
        #contr-contrato .cn-form { container-type: inline-size; display: grid; grid-template-columns: repeat(12, minmax(0, 1fr));
                                   gap: 1.25rem; align-content: start; max-width: 46rem; }
        #contr-contrato .cn-form > * { grid-column: 1 / -1; }
        #contr-contrato fieldset { margin: 0; padding: 0; border: 0; min-width: 0; }
        #contr-contrato legend { float: none; width: auto; margin: 0 0 .5rem; padding: 0; font-size: .75rem; font-weight: 500; color: #6b7280; letter-spacing: .02em; }
        #contr-contrato .cn-campos { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .625rem .5rem; }
        #contr-contrato .cn-campo { grid-column: span 6; display: grid; grid-template-columns: minmax(0, 1fr); gap: .25rem; align-content: start; min-width: 0; }
        #contr-contrato .cn-campo.m { grid-column: span 3; }
        #contr-contrato .cn-campo.s { grid-column: span 2; }
        #contr-contrato .cn-campo label, #contr-contrato .cn-etiqueta { margin: 0; font-size: .8125rem; font-weight: 500; color: #151615; }
        #contr-contrato .cn-campo input:not([type=radio]):not([type=checkbox]),
        #contr-contrato .cn-campo select { width: 100%; min-height: 2.5rem; padding: 0 .625rem; border: 1px solid #d1d5db; border-radius: .5rem;
                                          background-color: #fff; color: #151615; font-size: .875rem; }
        #contr-contrato .cn-campo select { padding-right: 2.25rem; }
        #contr-contrato .cn-campo input:focus, #contr-contrato .cn-campo select:focus { outline: none; border-color: #151615; box-shadow: 0 0 0 1px #151615; }
        #contr-contrato .cn-check { grid-column: 1 / -1; justify-self: start; display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; margin: 0;
                                    font-size: .875rem; color: #151615; cursor: pointer; }
        #contr-contrato .cn-check input { width: 1.125rem; height: 1.125rem; margin: 0; border-color: #9ca3af; border-radius: .25rem; color: #151615; cursor: pointer; }
        #contr-contrato .cn-check input:focus { box-shadow: none; }
        #contr-contrato .cn-check input:focus-visible { outline: 2px solid #151615; outline-offset: 2px; }
        #contr-contrato .cn-campo .cn-check { min-height: 1.75rem; font-size: .8125rem; font-weight: 400; white-space: nowrap; }
        #contr-contrato .cn-campo input[readonly]:not([type=radio]):not([type=checkbox]) { background-color: #F3F3F3; color: #6b7280; }
        #contr-contrato .cn-campo input::placeholder { color: #9ca3af; }
        #contr-contrato .cn-segmento { display: inline-grid; grid-template-columns: 1fr 1fr; padding: .1875rem; border-radius: .5rem; background: #F3F3F3; }
        #contr-contrato .cn-segmento label { position: relative; display: flex; align-items: center; justify-content: center; min-height: 2.125rem; padding: 0 .75rem;
                                             border-radius: .375rem; font-size: .8125rem; font-weight: 500; color: #6b7280; cursor: pointer; }
        #contr-contrato .cn-segmento input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; pointer-events: none; }
        #contr-contrato .cn-segmento label:has(input:checked) { background: #fff; color: #151615; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        #contr-contrato .cn-segmento label:has(input:focus-visible) { outline: 2px solid #151615; outline-offset: 1px; }

        /* Vista previa: la hoja mide 8.5in y se escala al ancho disponible */
        #contr-contrato .cn-vista { padding: .75rem; border-radius: .75rem; background: #F3F3F3; overflow: hidden; }
        #contr-contrato .cn-escala { width: fit-content; margin-inline: auto; }
        /* El panel de Contrataciones (overflow:hidden) y el main de Soporte Técnico (overflow-y:auto) impiden
           que la vista previa se quede fija (sticky) al bajar. clip recorta igual sin ese efecto. Solo en esta página.
           En Soporte Técnico va con !important porque la clase overflow-y-auto de Bootstrap también lo lleva. */
        .cs-panel:has(#contr-contrato) { overflow: clip; }
        main:has(#contr-contrato) { overflow: clip !important; }
        /* Dato en el que se está escribiendo, marcado en la hoja (solo en pantalla, no se imprime) */
        @media screen {
            #contr-contrato .ch-foco { outline: 2px solid #f59f00; outline-offset: -2px; }
            #contr-contrato td.ch-foco { background-color: #fff3bf; }
        }

        @container (min-width: 960px) {
            /* Al formulario le toca lo que deja la vista previa (42rem, la hoja a ~80%), entre 22rem y 46rem */
            #contr-contrato .cn-cuerpo { grid-template-columns: clamp(22rem, 100% - 42rem, 46rem) minmax(0, 1fr); align-items: start; }
            #contr-contrato .cn-vista { position: sticky; top: 1rem; max-height: calc(100vh - 3.5rem); overflow: auto; overscroll-behavior: contain; }
        }
        /* Formulario ancho: los campos que caben van en el mismo renglón */
        @container (min-width: 34rem) {
            #contr-contrato .cn-campos { grid-template-columns: repeat(12, minmax(0, 1fr)); }
            #contr-contrato .cn-campo { grid-column: span 12; }
            #contr-contrato .cn-campo.m { grid-column: span 6; }
            #contr-contrato .cn-campo.a2 { grid-column: span 2; }
            #contr-contrato .cn-campo.a3 { grid-column: span 3; }
            #contr-contrato .cn-campo.a4 { grid-column: span 4; }
            #contr-contrato .cn-campo.a6 { grid-column: span 6; }
            #contr-contrato .cn-campo.a8 { grid-column: span 8; }
        }
        @media (min-width: 640px) { #contr-contrato { padding: 1.5rem; } }

        /* Modal de doble cara manual (mismo estilo que los modales del inventario) */
        #contr-contrato .cn-modal { width: min(30rem, calc(100% - 2rem)); max-width: none; max-height: calc(100dvh - 2rem); padding: 0; border: 0; border-radius: .75rem;
                                    background: #fff; color: #151615; box-shadow: 0 20px 45px -12px rgba(0,0,0,.3); overflow: hidden; }
        #contr-contrato .cn-modal[open] { display: flex; flex-direction: column; }
        #contr-contrato .cn-modal::backdrop { background: rgba(17,24,39,.45); }
        #contr-contrato .cn-modal-cabeza { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .875rem 1.25rem; border-bottom: 1px solid #f3f4f6; }
        #contr-contrato .cn-modal-cabeza h2 { margin: 0; font-size: 1.0625rem; font-weight: 600; }
        #contr-contrato .cn-modal-cerrar { display: flex; flex: none; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; margin: -.375rem -.5rem -.375rem 0;
                                           padding: 0; border: 0; border-radius: .375rem; background: none; color: #6b7280; }
        #contr-contrato .cn-modal-cerrar:hover { background: #F3F3F3; color: #151615; }
        #contr-contrato .cn-modal-cerrar:focus-visible { outline: 2px solid #151615; outline-offset: 0; }
        #contr-contrato .cn-modal-cerrar svg { width: 1.25rem; height: 1.25rem; }
        #contr-contrato .cn-modal .btn { min-height: 2.5rem; }
        #contr-contrato .cn-pasos { display: grid; gap: 1.25rem; margin: 0; padding: 1rem 1.25rem 1.25rem; list-style: none; overflow-y: auto; }
        #contr-contrato .cn-paso { display: grid; grid-template-columns: 1.75rem minmax(0, 1fr); gap: .75rem; }
        #contr-contrato .cn-paso-num { display: flex; align-items: center; justify-content: center; width: 1.75rem; height: 1.75rem; border-radius: 999px;
                                       background: #F3F3F3; color: #6b7280; font-size: .8125rem; font-weight: 600; }
        #contr-contrato .cn-paso.actual .cn-paso-num { background: #151615; color: #fff; }
        #contr-contrato .cn-paso p { margin: 0 0 .625rem; font-size: .875rem; color: #374151; }
        #contr-contrato .cn-paso .cn-paso-titulo { margin: .25rem 0 .25rem; font-weight: 600; color: #151615; }
        #contr-contrato .cn-modal-pie { display: flex; justify-content: flex-end; padding: .75rem 1.25rem; border-top: 1px solid #f3f4f6; background: #f9fafb; }

        /* Ctrl+P en esta página: solo las hojas (el botón Imprimir usa un documento aparte) */
        @media print {
            body * { visibility: hidden !important; }
            #cn-hojas, #cn-hojas * { visibility: visible !important; }
            #cn-hojas { position: absolute; left: 0; top: 0; }
            #contr-contrato .cn-escala { zoom: 1 !important; }
        }
    </style>

    {{-- Estilo de la hoja: también se copia al documento que se imprime, por eso es autosuficiente --}}
    <style id="cn-estilo-hoja">
        .ch-hojas { display: flex; flex-direction: column; gap: 16px; width: 816px; }
        .ch-pagina td.correo { overflow-wrap: anywhere; } /* correos largos parten en la celda */
        /* --extra: px que rellenarHojas() suma a filas y espacios para que el contenido llene la carta completa */
        .ch-pagina { --extra: 0px; position: relative; box-sizing: border-box; width: 816px; height: 1054px; padding: 24px 28px 36px; overflow: hidden; background: #fff; color: #000;
                     font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.22; text-align: left;
                     box-shadow: 0 1px 3px rgba(0,0,0,.12); }
        .ch-pagina *, .ch-pagina *::before, .ch-pagina *::after { box-sizing: border-box; }
        .ch-pagina p { margin: 0; }
        .ch-pagina a { color: #0563c1; text-decoration: underline; }
        .ch-pagina b, .ch-pagina .b { font-weight: 700; }
        .ch-pagina .n { font-weight: 400; }
        .ch-pagina .c { text-align: center; }
        .ch-pagina .d { text-align: right; }
        .ch-pagina table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; }
        .ch-pagina td { padding: 2px 5px; border: 1px solid #000; vertical-align: middle; overflow-wrap: anywhere; }
        .ch-pagina .bloque { margin-top: 6px; border: 3px double #000; }
        .ch-pagina .bloque table + table { margin-top: -1px; }
        .ch-pagina .bloque td { padding-top: calc(3px + var(--extra)); padding-bottom: calc(3px + var(--extra)); border-color: #000; }
        .ch-pagina .banda { background: var(--banda); font-weight: 700; text-align: center; }
        .ch-pagina .etq td { background: var(--banda); font-weight: 700; text-align: center; }
        .ch-pagina .alto td { height: calc(20px + 2 * var(--extra)); }
        .ch-pagina .alto2 td { height: calc(32px + 2 * var(--extra)); }
        .ch-pagina .caja { display: inline-block; width: 19px; height: 10px; margin: 0 2px; border: 1px solid #000; vertical-align: -1px; }
        .ch-pagina .caja.si { background: #000; }
        .ch-pagina .ch-sino { display: block; text-align: center; }
        .ch-pagina .ch-opciones { line-height: 1.5; vertical-align: bottom; }
        .ch-pagina .ch-encabezado td { border: 1px solid #000; padding: 4px 8px; vertical-align: middle; }
        .ch-pagina .ch-encabezado td.d { font-size: 10.5px; line-height: 1.3; }
        /* aspect-ratio: el alto del logo se conoce antes de que cargue (rellenarHojas mide la hoja) */
        .ch-pagina .ch-logo img { display: block; width: 270px; max-width: 100%; height: auto; aspect-ratio: 517 / 173; }
        .ch-pagina .ch-lado { margin-top: 0; }
        .ch-pagina .ch-lado > tbody > tr > td, .ch-pagina .ch-lado > tr > td { padding: 0; border: 0; vertical-align: top; }
        .ch-pagina .ch-autoriza p + p { margin-top: calc(8px + var(--extra)); }
        .ch-pagina .bloque td.ch-profeco { padding: calc(8px + var(--extra)) 6px; }
        .ch-pagina .ch-qr { display: block; width: 80px; height: 80px; margin: calc(6px + var(--extra)) auto; }
        .ch-pagina .ch-firmado { margin-top: calc(14px + 2 * var(--extra)); font-size: 12px; }
        .ch-pagina .ch-firmas { margin-top: calc(56px + 4 * var(--extra)); }
        .ch-pagina .ch-firmas td { border: 0; text-align: center; vertical-align: top; font-size: 12px; }
        .ch-pagina .ch-linea { display: inline-block; min-width: 160px; border-bottom: 1px solid #000; }
        .ch-pagina .ch-linea.ch-ancha { min-width: 240px; margin-right: 4px; }
        .ch-pagina .ch-firma-pagare { display: flex; align-items: flex-end; white-space: nowrap; }
        .ch-pagina .ch-firma-pagare .ch-raya { flex: 1; min-width: 80px; margin: 0 8px 0 4px; border-bottom: 1px solid #000; }
        .ch-pagina .ch-firma-pagare .ch-linea { min-width: 0; }
        .ch-pagina .ch-pagare { margin: calc(24px + var(--extra)) 26px 0; padding: calc(8px + var(--extra)) 10px calc(34px + 2 * var(--extra)); border: 1px solid #000; }
        .ch-pagina .ch-pagare, .ch-pagina .ch-leido { font-size: 12px; }
        .ch-pagina .ch-pagare p + p { margin-top: calc(12px + 2 * var(--extra)); }
        .ch-pagina .ch-leido { margin-top: calc(40px + 3 * var(--extra)); }
        .ch-pagina .ch-firmas-pagare { margin-top: calc(70px + 4 * var(--extra)); }
        .ch-pagina .ch-qr-pagare { width: 120px; height: 120px; margin: calc(20px + 2 * var(--extra)) 0 0 24px; }
        .ch-pagina .ch-num { position: absolute; left: 0; right: 0; bottom: 16px; text-align: center; font-size: 11px; }
        @media print {
            @page { size: letter; margin: 0; }
            html, body { margin: 0; padding: 0; background: #fff; }
            .ch-hojas { gap: 0; }
            .ch-pagina { box-shadow: none; break-after: page; page-break-after: always; }
            .ch-pagina:last-child { break-after: auto; page-break-after: auto; }
            .ch-pagina, .ch-pagina * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>

    <script>
        // Datos del contrato en Alpine: el formulario edita f.* y la hoja los muestra al instante
        // catalogo: paquetes (IPV/FCS) y redes (antena/fibra) de config/contratos.php
        window.contratoForm = function (inicial, titulo, catalogo) {
            const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
            const UNIDADES = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce', 'trece', 'catorce', 'quince',
                'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco',
                'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
            const DECENAS = { 3: 'treinta', 4: 'cuarenta', 5: 'cincuenta', 6: 'sesenta', 7: 'setenta', 8: 'ochenta', 9: 'noventa' };
            const menorCien = (n) => n < 30 ? UNIDADES[n] : DECENAS[Math.floor(n / 10)] + (n % 10 ? ' y ' + UNIDADES[n % 10] : '');
            // 2026 -> "dos mil veintiséis" (contratos de este siglo)
            const anioEnLetras = (a) => 'dos mil' + (a % 100 ? ' ' + menorCien(a % 100) : '');
            const partes = (iso) => {
                const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
                return m ? { a: +m[1], m: +m[2], d: +m[3] } : null;
            };
            const t = (v) => String(v ?? '').trim();

            // Cada hoja llena la carta completa, sin hueco abajo: busca el --extra (px que crecen filas y espacios)
            // con el que el contenido toca el margen inferior. Se mide en la vista previa y otra vez en el marco de impresión.
            // Campos cuyo dato sale en la hoja con otro nombre (getter); los demás salen como f.<campo>
            const EN_HOJA = { dom_instalacion: 'domicilioInstalacion', mismo_domicilio: 'domicilioInstalacion', precio: 'precioTexto', whatsapp_igual: 'f.whatsapp', correo_igual: 'f.correo' };
            const ALTO_HOJA = 1054, MARGEN_ABAJO = 36;
            const rellenarHojas = (raiz) => {
                raiz.querySelectorAll('.ch-pagina').forEach((hoja) => {
                    const flujo = [...hoja.children].filter((e) => !e.classList.contains('ch-num'));
                    const ultimo = flujo[flujo.length - 1];
                    const escala = hoja.getBoundingClientRect().height / ALTO_HOJA; // la vista previa va reducida con zoom
                    if (!ultimo || !escala) return;
                    const libre = (extra) => {
                        hoja.style.setProperty('--extra', extra + 'px');
                        return (hoja.getBoundingClientRect().bottom - ultimo.getBoundingClientRect().bottom) / escala - MARGEN_ABAJO;
                    };
                    const libre0 = libre(0);
                    const crece = libre0 - libre(1); // px que crece la hoja por cada px de --extra
                    if (crece <= 0) return void libre(0);
                    let extra = Math.max(-2, Math.floor((libre0 / crece) * 10) / 10);
                    while (libre(extra) < 0 && extra > -2) extra = Math.round((extra - 0.1) * 10) / 10;
                });
            };

            return {
                f: inicial,
                escala: 1,
                otroMunicipio: false, // "Otro (escribir)" en la lista de municipios
                init() {
                    const vista = this.$refs.vista;
                    const ajustar = () => {
                        const estilo = getComputedStyle(vista);
                        const ancho = vista.clientWidth - parseFloat(estilo.paddingLeft) - parseFloat(estilo.paddingRight);
                        this.escala = Math.min(1, Math.max(.2, ancho / 816));
                    };
                    ajustar();
                    new ResizeObserver(ajustar).observe(vista);

                    // Al pasar de antena a fibra (o al revés) cambian marca y modelo del equipo
                    this.$watch('f.paquete', (nuevo, viejo) => {
                        const antes = catalogo.paquetes[viejo], ahora = catalogo.paquetes[nuevo];
                        if (!ahora || (antes && antes.red === ahora.red)) return;
                        this.f.marca = catalogo.redes[ahora.red].marca;
                        this.f.modelo = catalogo.redes[ahora.red].modelos[0];
                    });

                    // "También es WhatsApp": el WhatsApp es el mismo número del teléfono
                    this.$watch('f.telefono', (numero) => { if (this.f.whatsapp_igual) this.f.whatsapp = numero; });
                    this.$watch('f.whatsapp_igual', (igual) => { this.f.whatsapp = igual ? this.f.telefono : ''; });
                    // "También es correo electrónico": en CORREO ELECTRÓNICO AUTORIZADO va el mismo número del teléfono
                    this.$watch('f.telefono', (numero) => { if (this.f.correo_igual) this.f.correo = numero; });
                    this.$watch('f.correo_igual', (igual) => { this.f.correo = igual ? this.f.telefono : ''; });

                    // Rellenar otra vez cuando cambia lo capturado (puede partir renglones)
                    let cuadro = 0;
                    const rellenar = () => {
                        cancelAnimationFrame(cuadro);
                        cuadro = requestAnimationFrame(() => rellenarHojas(this.$refs.hojas));
                    };
                    this.$nextTick(rellenar);
                    this.$watch('f', () => this.$nextTick(rellenar));
                    this.$refs.hojas.querySelectorAll('img').forEach((img) => img.complete || img.addEventListener('load', rellenar));

                    // La hoja sigue al formulario: al entrar a un campo (o al bajar de sección) la vista previa
                    // se mueve a donde ese dato sale en el contrato; el campo con foco se marca en la hoja.
                    const forma = this.$refs.forma;
                    const suave = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
                    const claveDe = (el) => el?.dataset?.campo || (/^f\.(\w+)$/.exec(el?.getAttribute('x-model') || '') || [])[1];
                    const destinos = (clave) => {
                        const expr = EN_HOJA[clave] || 'f.' + clave;
                        // Aparece la expresión y no sigue una letra: f.numero no es f.numero_x
                        const usa = (texto) => {
                            const i = texto.indexOf(expr);
                            return i >= 0 && !/\w/.test(texto.charAt(i + expr.length));
                        };
                        return [...this.$refs.hojas.querySelectorAll('[x-text], span.caja')]
                            .filter((el) => usa(el.getAttribute('x-text') || el.getAttribute(':class') || ''))
                            .map((el) => el.closest('td') || el);
                    };
                    const mostrar = (els) => {
                        const vista = this.$refs.vista;
                        if (!els.length || vista.scrollHeight <= vista.clientHeight + 1) return; // en una columna no se desplaza sola
                        const caja = els[0].getBoundingClientRect(), marco = vista.getBoundingClientRect();
                        vista.scrollTo({ top: Math.max(0, vista.scrollTop + caja.top - marco.top - (vista.clientHeight - caja.height) / 2), behavior: suave });
                    };
                    let marcados = [], seccion = null, focoHasta = 0;
                    forma.addEventListener('focusin', (e) => {
                        const clave = claveDe(e.target);
                        if (!clave) return;
                        marcados.forEach((el) => el.classList.remove('ch-foco'));
                        marcados = destinos(clave);
                        marcados.forEach((el) => el.classList.add('ch-foco'));
                        seccion = e.target.closest('fieldset');
                        focoHasta = Date.now() + 800; // el navegador desplaza la página al enfocar: no seguir la sección
                        mostrar(marcados);
                    });
                    forma.addEventListener('focusout', () => {
                        marcados.forEach((el) => el.classList.remove('ch-foco'));
                        marcados = [];
                    });
                    let cuadroScroll = 0;
                    window.addEventListener('scroll', () => {
                        cancelAnimationFrame(cuadroScroll);
                        cuadroScroll = requestAnimationFrame(() => {
                            if (Date.now() < focoHasta) return;
                            const secciones = [...forma.querySelectorAll('fieldset')];
                            const alFinal = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
                            const actual = alFinal ? secciones[secciones.length - 1]
                                : secciones.filter((s) => s.getBoundingClientRect().top <= window.innerHeight * 0.35).pop() || secciones[0];
                            if (actual === seccion) return;
                            seccion = actual;
                            const clave = claveDe(actual.querySelector('[x-model]'));
                            if (clave) mostrar(destinos(clave));
                        });
                    }, { passive: true });

                    // Ctrl+P: se imprime sin el zoom de la vista previa; medir a tamaño real
                    const escalaEl = this.$refs.hojas.parentElement;
                    window.addEventListener('beforeprint', () => { escalaEl.style.zoom = 1; rellenarHojas(this.$refs.hojas); });
                    window.addEventListener('afterprint', () => { escalaEl.style.zoom = this.escala; rellenar(); });
                },
                // "1600" -> "$1600.00" como en el Word; vacío se queda en blanco para llenarse a mano
                get precioTexto() {
                    const limpio = t(this.f.precio).replace(/[$,\s]/g, '');
                    if (!limpio) return '';
                    const n = Number(limpio);
                    return Number.isFinite(n) ? '$' + n.toFixed(2) : '$' + limpio;
                },
                get paquete() {
                    return catalogo.paquetes[this.f.paquete] || Object.values(catalogo.paquetes)[0];
                },
                get red() {
                    return catalogo.redes[this.paquete.red];
                },
                fechaTexto(iso) {
                    const p = partes(iso);
                    return p ? `${p.d} de ${MESES[p.m - 1]} de ${p.a}` : '';
                },
                get fechaLeido() {
                    const p = partes(this.f.fecha);
                    return p ? `${p.d} de ${MESES[p.m - 1]} del año ${anioEnLetras(p.a)}` : '';
                },
                get nombreCompleto() {
                    return [this.f.nombre, this.f.paterno, this.f.materno].map(t).filter(Boolean).join(' ');
                },
                get domicilio() {
                    let d = t(this.f.calle);
                    const ext = t(this.f.ext).replace(/^#+\s*/, '');
                    if (ext) d += ' #' + ext;
                    if (t(this.f.int)) d += ' Int. ' + t(this.f.int);
                    if (t(this.f.colonia)) d += (d ? ', ' : '') + t(this.f.colonia);
                    return d;
                },
                // Instalación y pagaré: "Hidalgo #12, Centro, Dolores Hidalgo, Gto."
                get domicilioCompleto() {
                    return [this.domicilio, t(this.f.municipio), t(this.f.estado)].filter(Boolean).join(', ');
                },
                // Municipio de la lista: pone el C.P. de su cabecera, salvo que ya hayan escrito otro.
                // "Otro (escribir)": se escribe a mano en el campo que aparece abajo, con su C.P.
                cambiarMunicipio(select) {
                    const cps = [...select.options].map((o) => o.dataset.cp).filter(Boolean);
                    const cpDeLista = !t(this.f.cp) || cps.includes(t(this.f.cp));
                    if (select.value === '__otro') {
                        this.otroMunicipio = true;
                        this.f.municipio = '';
                        if (cpDeLista) this.f.cp = '';
                        this.$nextTick(() => this.$refs.municipioOtro.focus());
                        return;
                    }
                    if (cpDeLista || this.otroMunicipio) this.f.cp = select.selectedOptions[0].dataset.cp;
                    this.otroMunicipio = false;
                    this.f.municipio = select.value;
                },
                // Domicilio de instalación vacío + Tab = copia el del suscriptor para agregarle algo
                usarMismoDomicilio() {
                    this.f.dom_instalacion = this.domicilioCompleto;
                    this.$nextTick(() => {
                        const campo = this.$refs.domInst;
                        campo.focus();
                        campo.setSelectionRange(campo.value.length, campo.value.length);
                    });
                },
                tabMismoDomicilio(e) {
                    if (e.shiftKey || this.f.mismo_domicilio || t(this.f.dom_instalacion) || !this.domicilio) return;
                    e.preventDefault(); // se queda en el campo para agregar algo; el siguiente Tab avanza
                    this.usarMismoDomicilio();
                },
                // Con la palomita es el del suscriptor; sin ella, lo escrito (vacío = se llena a mano)
                get domicilioInstalacion() {
                    return this.f.mismo_domicilio ? this.domicilioCompleto : t(this.f.dom_instalacion);
                },
                get domicilioPagare() {
                    return this.domicilioCompleto || ' ';
                },
                // Nombre del PDF (y título al imprimir): tipo de contrato, número de servicio y nombre, lo que esté capturado.
                // "Contrato Permanencia voluntaria Antena - 1234 - Ana López Ruiz"
                get nombreArchivo() {
                    return [titulo, t(this.f.numero), this.nombreCompleto].filter(Boolean).join(' - ');
                },
                generandoPdf: false,
                errorPdf: '',
                // Descarga el contrato llenado en PDF (carta). Las hojas se copian fuera de pantalla a tamaño real
                // (la vista previa va reducida con zoom), se rellenan a la carta y de ahí se dibuja cada página.
                async descargarPdf() {
                    if (this.generandoPdf) return;
                    this.generandoPdf = true;
                    this.errorPdf = '';
                    const marco = document.createElement('div');
                    marco.setAttribute('x-ignore', ''); // la copia trae x-text: que Alpine no la toque
                    marco.setAttribute('aria-hidden', 'true');
                    marco.style.cssText = 'position:fixed;left:-10000px;top:0;pointer-events:none';
                    const hojas = this.$refs.hojas.cloneNode(true);
                    hojas.style.zoom = '';
                    hojas.querySelectorAll('.ch-foco').forEach((el) => el.classList.remove('ch-foco'));
                    hojas.querySelectorAll('.ch-pagina').forEach((p) => { p.style.boxShadow = 'none'; });
                    marco.appendChild(hojas);
                    document.body.appendChild(marco);
                    try {
                        await Promise.all([...hojas.querySelectorAll('img')].map((img) => img.complete ? null : new Promise((ok) => { img.onload = img.onerror = ok; })));
                        rellenarHojas(hojas);
                        await window.contratoPdf(hojas, this.nombreArchivo);
                    } catch (e) {
                        console.error(e);
                        this.errorPdf = 'No se pudo generar el PDF. Intenta de nuevo.';
                    } finally {
                        marco.remove();
                        this.generandoPdf = false;
                    }
                },
                // Imprime solo las hojas en un documento aparte (sin menú ni formulario).
                // paginas: números de hoja a imprimir, p. ej. [1, 3]; sin nada, todas.
                imprimir(paginas = null) {
                    const hojas = this.$refs.hojas.cloneNode(true);
                    hojas.style.zoom = '';
                    if (paginas) hojas.querySelectorAll('.ch-pagina').forEach((hoja, i) => paginas.includes(i + 1) || hoja.remove());
                    const css = document.getElementById('cn-estilo-hoja').textContent;
                    const marco = document.createElement('iframe');
                    marco.setAttribute('aria-hidden', 'true');
                    marco.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
                    document.body.appendChild(marco);
                    const doc = marco.contentDocument;
                    doc.open();
                    doc.write('<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title></title><style>' + css + '</style></head><body></body></html>');
                    doc.close();
                    doc.title = this.nombreArchivo;
                    doc.body.appendChild(doc.importNode(hojas, true));
                    const quitar = () => setTimeout(() => marco.remove(), 500);
                    marco.contentWindow.addEventListener('afterprint', quitar);
                    const imagenes = [...doc.images].map((img) => img.complete ? null : new Promise((ok) => { img.onload = img.onerror = ok; }));
                    Promise.all(imagenes).then(() => {
                        rellenarHojas(doc); // medido en el propio marco: lo impreso llena la hoja exacta
                        marco.contentWindow.focus();
                        marco.contentWindow.print();
                    });
                },
                // Doble cara manual, para impresoras que no voltean la hoja solas:
                // paso 1 el frente (hoja 1 y, si hay, la 3, que va sola); paso 2 la vuelta (hoja 2 atrás de la 1).
                // Con "Imprimir" normal y una impresora que voltea sola, basta marcar "Imprimir en ambas caras".
                pasoManual: 1,
                abrirManual() {
                    this.pasoManual = 1;
                    this.$refs.modalManual.showModal();
                },
                imprimirFrente() {
                    const total = this.$refs.hojas.querySelectorAll('.ch-pagina').length;
                    this.imprimir(total > 2 ? [1, 3] : [1]);
                    this.pasoManual = 2;
                },
                imprimirVuelta() {
                    this.imprimir([2]);
                    this.pasoManual = 3;
                },
            };
        };
    </script>

    @php
        $tituloImpresion = 'Contrato ' . $contrato['nombre'] . ' ' . $contrato['detalle'];
    @endphp

    <div id="contr-contrato" x-data="contratoForm(@js($datos), @js($tituloImpresion), @js($catalogo))">
        <div class="cn-barra">
            <a href="{{ route($perfil . '.contratos.index') }}" class="cn-volver">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Volver a contratos
            </a>
            <div class="cn-acciones">
                <span class="cn-error" role="alert" x-show="errorPdf" x-text="errorPdf"></span>
                <button type="button" class="btn btn-outline-primary" x-on:click="descargarPdf()" x-bind:disabled="generandoPdf" x-bind:aria-busy="generandoPdf">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v11m0 0l-4-4m4 4l4-4"/>
                    </svg>
                    <span x-text="generandoPdf ? 'Generando PDF…' : 'Descargar PDF'">Descargar PDF</span>
                </button>
                <button type="button" class="btn btn-outline-primary" x-on:click="abrirManual()" aria-haspopup="dialog">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>
                    </svg>
                    Doble cara manual
                </button>
                <button type="button" class="btn btn-primary" x-on:click="imprimir()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Imprimir
                </button>
            </div>
        </div>

        {{-- Doble cara manual: para impresoras que no voltean la hoja solas (Esc, la X o Cerrar lo cierran) --}}
        <dialog class="cn-modal" x-ref="modalManual" aria-labelledby="cn-manual-titulo">
            <div class="cn-modal-cabeza">
                <h2 id="cn-manual-titulo">Doble cara manual</h2>
                <button type="button" class="cn-modal-cerrar" aria-label="Cerrar" x-on:click="$refs.modalManual.close()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <ol class="cn-pasos">
                <li class="cn-paso" x-bind:class="{ 'actual': pasoManual === 1 }">
                    <span class="cn-paso-num" aria-hidden="true">1</span>
                    <div>
                        <p class="cn-paso-titulo">Frente</p>
                        <p>Se imprime la hoja 1{{ $contrato['pagare'] ? ' y la hoja 3, el pagaré, que va sola' : '' }}.</p>
                        <button type="button" class="btn" x-bind:class="pasoManual === 1 ? 'btn-primary' : 'btn-outline-primary'" x-on:click="imprimirFrente()">Imprimir frente</button>
                    </div>
                </li>
                <li class="cn-paso" x-bind:class="{ 'actual': pasoManual === 2 }">
                    <span class="cn-paso-num" aria-hidden="true">2</span>
                    <div>
                        <p class="cn-paso-titulo">Vuelta</p>
                        <p>Toma la hoja 1 (la que lleva el 1 al pie), voltéala y regrésala a la bandeja, encima del papel. Luego imprime la hoja 2.</p>
                        <button type="button" class="btn" x-bind:class="pasoManual === 2 ? 'btn-primary' : 'btn-outline-primary'" x-on:click="imprimirVuelta()">Imprimir hoja 2</button>
                    </div>
                </li>
            </ol>
            <div class="cn-modal-pie">
                <button type="button" class="btn" x-bind:class="pasoManual === 3 ? 'btn-primary' : 'btn-outline-secondary'" x-on:click="$refs.modalManual.close()"
                        x-text="pasoManual === 3 ? 'Listo' : 'Cerrar'">Cerrar</button>
            </div>
        </dialog>

        <p class="cn-tipo">Contrato de adhesión · <strong>{{ $contrato['nombre'] }}</strong> · {{ $contrato['detalle'] }}</p>

        <div class="cn-contenedor">
            <div class="cn-cuerpo">
                {{-- Los campos van en el mismo orden en que salen en el contrato --}}
                <div class="cn-form" x-ref="forma">
                    <fieldset>
                        <legend>Suscriptor</legend>
                        <div class="cn-campos">
                            {{-- Va en la hoja junto a "SUSCRIPTOR" (en comodato también en "CONTRATO CON NÚMERO") --}}
                            <div class="cn-campo a3"><label for="cn-numero">Número de servicio</label><input id="cn-numero" type="text" inputmode="numeric" x-model="f.numero" autocomplete="off"></div>
                            <div class="cn-campo a3"><label for="cn-nombre">Nombre</label><input id="cn-nombre" type="text" x-model="f.nombre" autocomplete="off"></div>
                            <div class="cn-campo m a3"><label for="cn-paterno">Apellido paterno</label><input id="cn-paterno" type="text" x-model="f.paterno" autocomplete="off"></div>
                            <div class="cn-campo m a3"><label for="cn-materno">Apellido materno</label><input id="cn-materno" type="text" x-model="f.materno" autocomplete="off"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Domicilio</legend>
                        <div class="cn-campos">
                            <div class="cn-campo a6"><label for="cn-calle">Calle</label><input id="cn-calle" type="text" x-model="f.calle" autocomplete="off"></div>
                            <div class="cn-campo m a3"><label for="cn-ext">#Ext.</label><input id="cn-ext" type="text" x-model="f.ext"></div>
                            <div class="cn-campo m a3"><label for="cn-int">#Int.</label><input id="cn-int" type="text" x-model="f.int"></div>
                            <div class="cn-campo a4"><label for="cn-colonia">Colonia</label><input id="cn-colonia" type="text" x-model="f.colonia" autocomplete="off"></div>
                            <div class="cn-campo a4"><label for="cn-municipio">Municipio</label>
                                <select id="cn-municipio" data-campo="municipio" x-bind:value="otroMunicipio ? '__otro' : f.municipio" x-on:change="cambiarMunicipio($event.target)">
                                    @foreach ($municipios as $nombre => $cp)
                                        <option value="{{ $nombre }}" data-cp="{{ $cp }}">{{ $nombre }}</option>
                                    @endforeach
                                    <option value="__otro">Otro (escribir)</option>
                                </select>
                                <input id="cn-municipio-otro" type="text" x-ref="municipioOtro" hidden x-bind:hidden="!otroMunicipio" x-model="f.municipio"
                                       autocomplete="off" placeholder="Escribe el municipio" aria-label="Otro municipio">
                            </div>
                            <div class="cn-campo m a2"><label for="cn-estado">Estado</label><input id="cn-estado" type="text" x-model="f.estado"></div>
                            <div class="cn-campo m a2"><label for="cn-cp">C.P.</label><input id="cn-cp" type="text" inputmode="numeric" x-model="f.cp"></div>
                            <label class="cn-check"><input type="checkbox" x-model="f.mismo_domicilio"> Es también el domicilio de instalación</label>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Contacto</legend>
                        <div class="cn-campos">
                            <div class="cn-campo a3">
                                <span class="cn-etiqueta" id="cn-tipo-tel">Tipo de teléfono</span>
                                <div class="cn-segmento" role="radiogroup" aria-labelledby="cn-tipo-tel">
                                    <label><input type="radio" value="movil" x-model="f.tipo_tel">Móvil</label>
                                    <label><input type="radio" value="fijo" x-model="f.tipo_tel">Fijo</label>
                                </div>
                            </div>
                            <div class="cn-campo a3"><label for="cn-telefono">Teléfono</label><input id="cn-telefono" type="tel" x-model="f.telefono">
                                <label class="cn-check"><input type="checkbox" x-model="f.whatsapp_igual"> También es WhatsApp</label>
                                <label class="cn-check"><input type="checkbox" x-model="f.correo_igual"> También es correo electrónico</label>
                            </div>
                            <div class="cn-campo m a3"><label for="cn-whatsapp">WhatsApp</label><input id="cn-whatsapp" type="tel" x-model="f.whatsapp" x-bind:readonly="f.whatsapp_igual"></div>
                            <div class="cn-campo m a3"><label for="cn-rfc">RFC</label><input id="cn-rfc" type="text" x-model="f.rfc" autocapitalize="characters"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Servicio</legend>
                        <div class="cn-campos">
                            {{-- IPV = antena (Ubiquiti), FCS = fibra (V-Sol). Cuota, folio IFT y megas salen del paquete --}}
                            <div class="cn-campo a6"><label for="cn-paquete">Paquete</label>
                                <select id="cn-paquete" x-model="f.paquete">
                                    @foreach ($catalogo['redes'] as $clave => $red)
                                        <optgroup label="{{ $red['nombre'] }}">
                                            @foreach ($catalogo['paquetes'] as $codigo => $p)
                                                @continue($p['red'] !== $clave)
                                                <option value="{{ $codigo }}">{{ $codigo }} · {{ $p['descarga'] }} Mb · ${{ (int) $p['cuota'] }} al mes</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </fieldset>

                    {{-- Permanencia voluntaria: número de serie fijo (no se captura); quedan 3 campos por renglón --}}
                    @php($serieFija = filled($contrato['serie'] ?? null))
                    @php($ancho = $serieFija ? 'a4' : 'a3')
                    <fieldset>
                        <legend>Equipo</legend>
                        <div class="cn-campos">
                            <div class="cn-campo m {{ $ancho }}"><label for="cn-marca">Marca</label><input id="cn-marca" type="text" x-model="f.marca"></div>
                            {{-- Red con varios modelos (antena, permanencia voluntaria): lista con una opción en blanco; con uno (fibra): se escribe --}}
                            <div class="cn-campo m {{ $ancho }}"><label for="cn-modelo">Modelo</label>
                                @foreach ($catalogo['redes'] as $clave => $red)
                                    <template x-if="paquete.red === @js($clave)">
                                        @if (count($red['modelos']) > 1)
                                            <select id="cn-modelo" x-model="f.modelo">
                                                @foreach ($red['modelos'] as $modelo)
                                                    <option value="{{ $modelo }}">{{ $modelo }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input id="cn-modelo" type="text" x-model="f.modelo">
                                        @endif
                                    </template>
                                @endforeach
                            </div>
                            @unless ($serieFija)
                                <div class="cn-campo m a3"><label for="cn-serie">Número de serie</label><input id="cn-serie" type="text" x-model="f.serie" autocapitalize="characters"></div>
                            @endunless
                            <div class="cn-campo m {{ $ancho }}"><label for="cn-equipos">Número de equipos</label><input id="cn-equipos" type="text" x-model="f.equipos"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Instalación</legend>
                        <div class="cn-campos">
                            {{-- Con la palomita de Domicilio no se pide: la hoja usa el del suscriptor --}}
                            <div class="cn-campo" x-show="!f.mismo_domicilio"><label for="cn-dom-inst">Domicilio de instalación</label>
                                <input id="cn-dom-inst" type="text" x-ref="domInst" x-model="f.dom_instalacion" autocomplete="off" x-on:keydown.tab="tabMismoDomicilio($event)">
                            </div>
                            {{-- Una sola fecha: la del contrato es también la de instalación, del pagaré y de las firmas --}}
                            <div class="cn-campo m a4"><label for="cn-fecha">Fecha</label><input id="cn-fecha" type="date" x-model="f.fecha"></div>
                            @if ($contrato['costo_instalacion'])
                                {{-- Costo de la instalación editable (permanencia voluntaria, comunidad y alámbrico); compra-venta queda fija --}}
                                <div class="cn-campo m a4"><label for="cn-precio">Costo de la instalación</label>
                                    <input id="cn-precio" type="text" inputmode="decimal" x-model="f.precio" autocomplete="off">
                                </div>
                            @endif
                        </div>
                    </fieldset>

                    {{-- Va en la segunda hoja, por eso al final --}}
                    <fieldset>
                        <legend>Envío por correo</legend>
                        <div class="cn-campos">
                            <div class="cn-campo a8"><label for="cn-correo">Correo electrónico</label><input id="cn-correo" type="email" inputmode="email" autocapitalize="off" spellcheck="false" x-model="f.correo" x-bind:readonly="f.correo_igual"></div>
                        </div>
                    </fieldset>
                </div>

                <div class="cn-vista" x-ref="vista" aria-label="Vista previa del contrato">
                    <div class="cn-escala" x-bind:style="{ zoom: escala }">
                        @include('contrataciones.contratos._hoja')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>
