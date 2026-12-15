<x-app-contrataciones-layout title="Nuevo contrato">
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
        #contr-contrato .cn-tipo { margin: 0 0 1rem; font-size: .875rem; color: #6b7280; }
        #contr-contrato .cn-tipo strong { color: #151615; font-weight: 600; }

        #contr-contrato .cn-contenedor { container-type: inline-size; }
        #contr-contrato .cn-cuerpo { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }

        /* Formulario */
        #contr-contrato .cn-form { display: grid; gap: 1.25rem; align-content: start; max-width: 40rem; }
        #contr-contrato fieldset { margin: 0; padding: 0; border: 0; min-width: 0; }
        #contr-contrato legend { float: none; width: auto; margin: 0 0 .5rem; padding: 0; font-size: .75rem; font-weight: 500; color: #6b7280; letter-spacing: .02em; }
        #contr-contrato .cn-campos { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .625rem .5rem; }
        #contr-contrato .cn-campo { grid-column: span 6; display: grid; gap: .25rem; min-width: 0; }
        #contr-contrato .cn-campo.m { grid-column: span 3; }
        #contr-contrato .cn-campo.s { grid-column: span 2; }
        #contr-contrato .cn-campo label, #contr-contrato .cn-etiqueta { margin: 0; font-size: .8125rem; font-weight: 500; color: #151615; }
        #contr-contrato .cn-campo input:not([type=radio]) { width: 100%; min-height: 2.5rem; padding: 0 .625rem; border: 1px solid #d1d5db; border-radius: .5rem;
                                          background: #fff; color: #151615; font-size: .875rem; }
        #contr-contrato .cn-campo input:focus { outline: none; border-color: #151615; box-shadow: 0 0 0 1px #151615; }
        #contr-contrato .cn-campo input::placeholder { color: #9ca3af; }
        #contr-contrato .cn-segmento { display: inline-grid; grid-template-columns: 1fr 1fr; padding: .1875rem; border-radius: .5rem; background: #F3F3F3; }
        #contr-contrato .cn-segmento label { position: relative; display: flex; align-items: center; justify-content: center; min-height: 2.125rem; padding: 0 .75rem;
                                             border-radius: .375rem; font-size: .8125rem; font-weight: 500; color: #6b7280; cursor: pointer; }
        #contr-contrato .cn-segmento input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; pointer-events: none; }
        #contr-contrato .cn-segmento label:has(input:checked) { background: #fff; color: #151615; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        #contr-contrato .cn-segmento label:has(input:focus-visible) { outline: 2px solid #151615; outline-offset: 1px; }
        #contr-contrato .cn-sugerencia { justify-self: start; display: inline-flex; align-items: center; gap: .375rem; min-height: 2rem; margin: 0; padding: 0;
                                         border: 0; background: none; color: #6b7280; font-size: .8125rem; text-decoration: underline; text-underline-offset: 2px; }
        #contr-contrato .cn-sugerencia:hover { color: #151615; }
        #contr-contrato .cn-sugerencia:focus-visible { outline: 2px solid #151615; outline-offset: 2px; border-radius: .25rem; }
        #contr-contrato .cn-sugerencia kbd { padding: 0 .3125rem; border: 1px solid #d1d5db; border-radius: .25rem; background: #fff; color: #6b7280;
                                             font-family: inherit; font-size: .6875rem; line-height: 1.25rem; box-shadow: none; }
        @media (hover: none) { #contr-contrato .cn-sugerencia { min-height: 2.75rem; } #contr-contrato .cn-sugerencia kbd { display: none; } }
        #contr-contrato .cn-nota { margin: 0; padding: .75rem .875rem; border-radius: .5rem; background: #F3F3F3; font-size: .8125rem; color: #6b7280; }

        /* Vista previa: la hoja mide 8.5in y se escala al ancho disponible */
        #contr-contrato .cn-vista { padding: .75rem; border-radius: .75rem; background: #F3F3F3; overflow: hidden; }

        @container (min-width: 960px) {
            #contr-contrato .cn-cuerpo { grid-template-columns: 22rem minmax(0, 1fr); align-items: start; }
            #contr-contrato .cn-vista { position: sticky; top: 1rem; max-height: calc(100vh - 2rem); overflow: auto; }
        }
        @media (min-width: 640px) { #contr-contrato { padding: 1.5rem; } }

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
        .ch-pagina { position: relative; width: 816px; height: 1054px; padding: 34px 44px 40px; overflow: hidden; background: #fff; color: #000;
                     font-family: Arial, Helvetica, sans-serif; font-size: 10px; line-height: 1.22; text-align: left;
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
        .ch-pagina .bloque td { border-color: #000; }
        .ch-pagina .banda { background: var(--banda); font-weight: 700; text-align: center; }
        .ch-pagina .etq td { background: var(--banda); font-weight: 700; text-align: center; }
        .ch-pagina .alto td { height: 19px; }
        .ch-pagina .alto2 td { height: 30px; }
        .ch-pagina .caja { display: inline-block; width: 19px; height: 10px; margin: 0 2px; border: 1px solid #000; vertical-align: -1px; }
        .ch-pagina .caja.si { background: #000; }
        .ch-pagina .ch-sino { display: block; text-align: center; }
        .ch-pagina .ch-opciones { line-height: 1.5; vertical-align: bottom; }
        .ch-pagina .ch-encabezado td { border: 1px solid #000; padding: 4px 8px; vertical-align: middle; }
        .ch-pagina .ch-encabezado td.d { font-size: 9.5px; line-height: 1.3; }
        .ch-pagina .ch-logo img { display: block; width: 260px; max-width: 100%; height: auto; }
        .ch-pagina .ch-lado { margin-top: 0; }
        .ch-pagina .ch-lado > tbody > tr > td, .ch-pagina .ch-lado > tr > td { padding: 0; border: 0; vertical-align: top; }
        .ch-pagina .ch-autoriza p + p { margin-top: 8px; }
        .ch-pagina .ch-profeco { padding: 8px 6px; }
        .ch-pagina .ch-qr { display: block; width: 76px; height: 76px; margin: 6px auto; }
        .ch-pagina .ch-firmado { margin-top: 14px; font-size: 11px; }
        .ch-pagina .ch-firmas { margin-top: 56px; }
        .ch-pagina .ch-firmas td { border: 0; text-align: center; vertical-align: top; font-size: 11px; }
        .ch-pagina .ch-linea { display: inline-block; min-width: 160px; border-bottom: 1px solid #000; }
        .ch-pagina .ch-linea.ch-ancha { min-width: 240px; margin-right: 4px; }
        .ch-pagina .ch-pagare { margin: 24px 26px 0; padding: 8px 10px 34px; border: 1px solid #000; }
        .ch-pagina .ch-pagare p + p { margin-top: 12px; }
        .ch-pagina .ch-leido { margin-top: 40px; }
        .ch-pagina .ch-firmas-pagare { margin-top: 70px; }
        .ch-pagina .ch-qr-pagare { width: 120px; height: 120px; margin: 20px 0 0 24px; }
        .ch-pagina .ch-num { position: absolute; left: 0; right: 0; bottom: 18px; text-align: center; font-size: 11px; }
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
        window.contratoForm = function (inicial, titulo) {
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

            return {
                f: inicial,
                escala: 1,
                init() {
                    const vista = this.$refs.vista;
                    const ajustar = () => {
                        const estilo = getComputedStyle(vista);
                        const ancho = vista.clientWidth - parseFloat(estilo.paddingLeft) - parseFloat(estilo.paddingRight);
                        this.escala = Math.min(1, Math.max(.2, ancho / 816));
                    };
                    ajustar();
                    new ResizeObserver(ajustar).observe(vista);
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
                // Domicilio de instalación vacío + Tab (o el botón) = el mismo domicilio del suscriptor
                usarMismoDomicilio() {
                    this.f.dom_instalacion = this.domicilio;
                    this.$nextTick(() => {
                        const campo = this.$refs.domInst;
                        campo.focus();
                        campo.setSelectionRange(campo.value.length, campo.value.length);
                    });
                },
                tabMismoDomicilio(e) {
                    if (e.shiftKey || t(this.f.dom_instalacion) || !this.domicilio) return;
                    e.preventDefault(); // se queda en el campo para agregar algo; el siguiente Tab avanza
                    this.usarMismoDomicilio();
                },
                get domicilioInstalacion() {
                    return t(this.f.dom_instalacion) || this.domicilio;
                },
                get domicilioPagare() {
                    return [this.domicilio, t(this.f.municipio), t(this.f.estado)].filter(Boolean).join(', ') || ' ';
                },
                // Imprime solo las hojas en un documento aparte (sin menú ni formulario)
                imprimir() {
                    const hojas = this.$refs.hojas.cloneNode(true);
                    hojas.style.zoom = '';
                    const css = document.getElementById('cn-estilo-hoja').textContent;
                    const marco = document.createElement('iframe');
                    marco.setAttribute('aria-hidden', 'true');
                    marco.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
                    document.body.appendChild(marco);
                    const doc = marco.contentDocument;
                    const nombre = this.nombreCompleto ? ' - ' + this.nombreCompleto : '';
                    doc.open();
                    doc.write('<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title></title><style>' + css + '</style></head><body></body></html>');
                    doc.close();
                    doc.title = titulo + nombre;
                    doc.body.appendChild(doc.importNode(hojas, true));
                    const quitar = () => setTimeout(() => marco.remove(), 500);
                    marco.contentWindow.addEventListener('afterprint', quitar);
                    const imagenes = [...doc.images].map((img) => img.complete ? null : new Promise((ok) => { img.onload = img.onerror = ok; }));
                    Promise.all(imagenes).then(() => {
                        marco.contentWindow.focus();
                        marco.contentWindow.print();
                    });
                },
            };
        };
    </script>

    @php
        $tituloImpresion = 'Contrato ' . $contrato['nombre'] . ' ' . $contrato['detalle'];
    @endphp

    <div id="contr-contrato" x-data="contratoForm(@js($datos), @js($tituloImpresion))">
        <div class="cn-barra">
            <a href="{{ route('contrataciones.contratos.index') }}" class="cn-volver">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Volver a contratos
            </a>
            <button type="button" class="btn btn-primary" x-on:click="imprimir()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Imprimir
            </button>
        </div>

        <p class="cn-tipo">Contrato de adhesión · <strong>{{ $contrato['nombre'] }}</strong> · {{ $contrato['detalle'] }}</p>

        <div class="cn-contenedor">
            <div class="cn-cuerpo">
                <div class="cn-form">
                    <fieldset>
                        <legend>Suscriptor</legend>
                        <div class="cn-campos">
                            {{-- Va en la hoja junto a "SUSCRIPTOR" (en comodato también en "CONTRATO CON NÚMERO") --}}
                            <div class="cn-campo"><label for="cn-numero">Número de servicio</label><input id="cn-numero" type="text" inputmode="numeric" x-model="f.numero" autocomplete="off"></div>
                            <div class="cn-campo"><label for="cn-nombre">Nombre</label><input id="cn-nombre" type="text" x-model="f.nombre" autocomplete="off"></div>
                            <div class="cn-campo m"><label for="cn-paterno">Apellido paterno</label><input id="cn-paterno" type="text" x-model="f.paterno" autocomplete="off"></div>
                            <div class="cn-campo m"><label for="cn-materno">Apellido materno</label><input id="cn-materno" type="text" x-model="f.materno" autocomplete="off"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Domicilio</legend>
                        <div class="cn-campos">
                            <div class="cn-campo"><label for="cn-calle">Calle</label><input id="cn-calle" type="text" x-model="f.calle" autocomplete="off"></div>
                            <div class="cn-campo m"><label for="cn-ext">#Ext.</label><input id="cn-ext" type="text" x-model="f.ext"></div>
                            <div class="cn-campo m"><label for="cn-int">#Int.</label><input id="cn-int" type="text" x-model="f.int"></div>
                            <div class="cn-campo"><label for="cn-colonia">Colonia</label><input id="cn-colonia" type="text" x-model="f.colonia" autocomplete="off"></div>
                            <div class="cn-campo"><label for="cn-municipio">Municipio</label><input id="cn-municipio" type="text" x-model="f.municipio"></div>
                            <div class="cn-campo m"><label for="cn-estado">Estado</label><input id="cn-estado" type="text" x-model="f.estado"></div>
                            <div class="cn-campo m"><label for="cn-cp">C.P.</label><input id="cn-cp" type="text" inputmode="numeric" x-model="f.cp"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Contacto</legend>
                        <div class="cn-campos">
                            <div class="cn-campo">
                                <span class="cn-etiqueta" id="cn-tipo-tel">Tipo de teléfono</span>
                                <div class="cn-segmento" role="radiogroup" aria-labelledby="cn-tipo-tel">
                                    <label><input type="radio" value="movil" x-model="f.tipo_tel">Móvil</label>
                                    <label><input type="radio" value="fijo" x-model="f.tipo_tel">Fijo</label>
                                </div>
                            </div>
                            <div class="cn-campo"><label for="cn-telefono">Teléfono</label><input id="cn-telefono" type="tel" x-model="f.telefono"></div>
                            <div class="cn-campo m"><label for="cn-whatsapp">WhatsApp</label><input id="cn-whatsapp" type="tel" x-model="f.whatsapp"></div>
                            <div class="cn-campo m"><label for="cn-rfc">RFC</label><input id="cn-rfc" type="text" x-model="f.rfc" autocapitalize="characters"></div>
                            <div class="cn-campo"><label for="cn-correo">Correo electrónico</label><input id="cn-correo" type="email" inputmode="email" autocapitalize="off" spellcheck="false" x-model="f.correo"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Equipo</legend>
                        <div class="cn-campos">
                            <div class="cn-campo m"><label for="cn-marca">Marca</label><input id="cn-marca" type="text" x-model="f.marca"></div>
                            <div class="cn-campo m"><label for="cn-modelo">Modelo</label><input id="cn-modelo" type="text" x-model="f.modelo"></div>
                            <div class="cn-campo m"><label for="cn-serie">Número de serie</label><input id="cn-serie" type="text" x-model="f.serie" autocapitalize="characters"></div>
                            <div class="cn-campo m"><label for="cn-equipos">Número de equipos</label><input id="cn-equipos" type="text" x-model="f.equipos"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Instalación</legend>
                        <div class="cn-campos">
                            <div class="cn-campo"><label for="cn-dom-inst">Domicilio de instalación</label>
                                <input id="cn-dom-inst" type="text" x-ref="domInst" x-model="f.dom_instalacion" autocomplete="off"
                                       x-bind:placeholder="domicilio || 'Igual al domicilio'" x-on:keydown.tab="tabMismoDomicilio($event)">
                                <button type="button" class="cn-sugerencia" x-show="domicilio && !f.dom_instalacion.trim()" x-on:click="usarMismoDomicilio()">
                                    Usar el mismo domicilio <kbd>Tab</kbd>
                                </button>
                            </div>
                            <div class="cn-campo m"><label for="cn-fecha-inst">Fecha</label><input id="cn-fecha-inst" type="date" x-model="f.fecha_instalacion"></div>
                            <div class="cn-campo m"><label for="cn-hora">Hora</label><input id="cn-hora" type="time" x-model="f.hora"></div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Firma</legend>
                        <div class="cn-campos">
                            <div class="cn-campo"><label for="cn-fecha">Fecha del contrato</label><input id="cn-fecha" type="date" x-model="f.fecha"></div>
                        </div>
                    </fieldset>

                    <p class="cn-nota">Método de pago, autorización de cargo a tarjeta, el SI/NO de Factura, servicios adicionales y conceptos facturables se imprimen en blanco para llenarse a mano.</p>
                </div>

                <div class="cn-vista" x-ref="vista" aria-label="Vista previa del contrato">
                    <div class="cn-escala" x-bind:style="{ zoom: escala }">
                        @include('contrataciones.contratos._hoja')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-contrataciones-layout>
