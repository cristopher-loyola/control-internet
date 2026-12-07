<x-app-tecnico-layout title="Instalaciones">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Instalaciones') }}
        </h2>
    </x-slot>

    <div class="py-5 sm:py-8" id="instalaciones-view">
        <div class="max-w-none w-full mx-auto px-3 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <div class="mb-4 sm:mb-5">
                <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 mb-0">Instalaciones</h1>
                <p class="text-sm text-gray-500 mt-1 mb-0">Registra una instalación terminada. La MAC y la IP también se actualizan en Clientes.</p>
            </div>

            @if (session('instalacion_registrada'))
                <div class="inst-aviso" role="status">
                    <strong>Instalación registrada</strong> · {{ session('instalacion_registrada') }}
                </div>
            @endif

            <form method="POST" action="{{ route('tecnico.instalaciones.store') }}" class="inst-card" novalidate
                  x-data="instalacionForm(@js([
                      'numero' => old('numero_servicio', ''),
                      'coordenadas' => old('coordenadas', ''),
                      'urlCliente' => route('tecnico.instalaciones.cliente'),
                      'errorNumero' => $errors->has('numero_servicio'),
                  ]))"
                  x-on:input="$event.target.classList.remove('is-invalid')"
                  x-on:change="$event.target.classList.remove('is-invalid')"
                  x-on:submit="normalizarCoordenadas(); enviando = true">
                @csrf

                {{-- Cliente --}}
                <div class="inst-campo">
                    <label for="numero_servicio" class="inst-label">Número de servicio</label>
                    <input type="text" id="numero_servicio" name="numero_servicio" inputmode="numeric" autocomplete="off"
                           x-model="numero" x-on:input="errorNumero = false" x-on:input.debounce.350ms="buscarCliente()"
                           class="form-control @error('numero_servicio') is-invalid @enderror" placeholder="Ej. 1001" required>
                    @error('numero_servicio')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="inst-ayuda" x-show="estadoCliente === 'buscando'" x-cloak>Buscando…</p>
                    <p class="inst-ayuda inst-cliente" x-show="estadoCliente === 'ok'" x-cloak>
                        <span x-text="cliente.nombre"></span><span class="inst-sep" x-show="cliente.domicilio">·</span><span x-text="cliente.domicilio"></span>
                    </p>
                    <p class="inst-ayuda inst-error" x-show="estadoCliente === 'noexiste' && !errorNumero" x-cloak>No hay ningún cliente con ese número.</p>
                </div>

                {{-- MAC --}}
                <div class="inst-campo">
                    <label for="mac" class="inst-label">MAC</label>
                    <input type="text" id="mac" name="mac" value="{{ old('mac') }}" autocomplete="off" autocapitalize="characters" spellcheck="false"
                           x-on:blur="$el.value = formatearMac($el.value)"
                           class="form-control inst-mono @error('mac') is-invalid @enderror" placeholder="AA:BB:CC:DD:EE:FF" required>
                    @error('mac')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="inst-ayuda" x-show="cliente.mac" x-cloak>Actual en el cliente: <span class="inst-mono" x-text="cliente.mac"></span></p>
                </div>

                {{-- IP --}}
                <div class="inst-campo">
                    <label for="ip" class="inst-label">IP <span class="inst-opcional">opcional</span></label>
                    <input type="text" id="ip" name="ip" value="{{ old('ip') }}" inputmode="decimal" autocomplete="off" spellcheck="false"
                           class="form-control inst-mono @error('ip') is-invalid @enderror" placeholder="192.168.1.10">
                    @error('ip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <p class="inst-ayuda" x-show="cliente.ip" x-cloak>Si la dejas vacía se conserva la actual: <span class="inst-mono" x-text="cliente.ip"></span></p>
                </div>

                {{-- Ubicación --}}
                <div class="inst-campo">
                    <label for="coordenadas" class="inst-label">Ubicación</label>
                    <div class="inst-ubicacion">
                        <div class="inst-ubicacion-campo">
                            <input type="text" id="coordenadas" name="coordenadas" autocomplete="off" spellcheck="false"
                                   x-model="coordenadas" x-ref="coordenadas"
                                   x-on:input="errorFormato = false"
                                   x-on:paste="setTimeout(() => normalizarCoordenadas())"
                                   x-on:change="normalizarCoordenadas()"
                                   class="form-control inst-mono @error('coordenadas') is-invalid @enderror" placeholder="21.298194, -100.526667">
                            @error('coordenadas')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="button" class="btn btn-outline-secondary" x-on:click="abrirMapa()">
                            <span x-text="coordenadas ? 'Ver en el mapa' : 'Elegir en el mapa'">Elegir en el mapa</span>
                        </button>
                    </div>
                    <p class="inst-ayuda inst-error" x-show="errorFormato" x-cloak>No reconozco ese formato. Pega algo como 21.298194, -100.526667.</p>
                    @unless ($errors->has('coordenadas'))
                        <p class="inst-ayuda" x-show="!errorFormato && !coordenadas">Pega las coordenadas de Google Maps o elígelas en el mapa.</p>
                    @endunless
                </div>

                {{-- Ventana con el mapa para marcar la ubicación --}}
                <div x-show="mapaAbierto" x-cloak x-transition.opacity
                     x-on:click.self="mapaAbierto = false"
                     x-on:keydown.escape.window="mapaAbierto = false"
                     class="mapa-modal">
                    <div class="mapa-panel" role="dialog" aria-modal="true" aria-labelledby="mapa-titulo">
                        <div class="mapa-header">
                            <div>
                                <h3 id="mapa-titulo" class="mapa-titulo">Ubicación de la instalación</h3>
                                <p class="mapa-sub">Toca el mapa para marcar el punto. Puedes arrastrar el marcador para ajustarlo.</p>
                            </div>
                            <button type="button" class="mapa-cerrar" x-on:click="mapaAbierto = false" aria-label="Cerrar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="mapa-contenedor">
                            <div class="mapa-lienzo" x-ref="mapa"></div>
                            <div class="mapa-capas" role="group" aria-label="Tipo de mapa">
                                <button type="button" x-on:click="cambiarCapa('mapa')" x-bind:class="capa === 'mapa' && 'activa'" x-bind:aria-pressed="capa === 'mapa'">Mapa</button>
                                <button type="button" x-on:click="cambiarCapa('satelite')" x-bind:class="capa === 'satelite' && 'activa'" x-bind:aria-pressed="capa === 'satelite'">Satélite</button>
                            </div>
                        </div>
                        <div class="mapa-footer">
                            <span class="mapa-coords" x-text="temporal ? formatear(temporal) : 'Sin marcar'"></span>
                            <div class="mapa-botones">
                                <button type="button" class="btn btn-light" x-on:click="mapaAbierto = false">Cancelar</button>
                                <button type="button" class="btn btn-success" x-on:click="confirmarMapa()" x-bind:disabled="!temporal">Usar esta ubicación</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Instalador --}}
                <div class="inst-campo">
                    <label for="cortador_id" class="inst-label">Instaló</label>
                    <select id="cortador_id" name="cortador_id" class="form-select @error('cortador_id') is-invalid @enderror" required>
                        <option value="">Selecciona…</option>
                        @foreach ($cortadores as $c)
                            <option value="{{ $c->id }}" @selected((string) old('cortador_id') === (string) $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                    @error('cortador_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($cortadores->isEmpty())
                        <p class="inst-ayuda">La lista está vacía. Agrega personas en Cortes › Configurar cortadores.</p>
                    @endif
                </div>

                <div class="inst-acciones">
                    <button type="submit" class="btn btn-success" x-bind:disabled="enviando">
                        <span x-text="enviando ? 'Guardando…' : 'Registrar instalación'">Registrar instalación</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <style>
        #instalaciones-view .inst-card { max-width: 36rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; padding: 1.25rem; }
        #instalaciones-view .inst-campo ~ .inst-campo { margin-top: 1.125rem; }
        #instalaciones-view .inst-label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #374151; }
        #instalaciones-view .inst-opcional { margin-left: 0.25rem; font-weight: 400; color: #9ca3af; }
        #instalaciones-view .inst-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        #instalaciones-view .inst-ayuda { margin: 0.375rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .inst-cliente { color: #374151; }
        #instalaciones-view .inst-sep { margin: 0 0.375rem; color: #d1d5db; }
        #instalaciones-view .inst-error { color: #b91c1c; }

        /* Ventana del mapa */
        #instalaciones-view .mapa-modal { position: fixed; inset: 0; z-index: 70; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(17, 24, 39, 0.45); }
        #instalaciones-view .mapa-panel { display: flex; flex-direction: column; width: 100%; max-width: 48rem; max-height: calc(100vh - 2rem); overflow: hidden; background: #fff; border-radius: 0.75rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.12); }
        #instalaciones-view .mapa-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid #f3f4f6; }
        #instalaciones-view .mapa-titulo { margin: 0; font-size: 1rem; font-weight: 600; color: #111827; }
        #instalaciones-view .mapa-sub { margin: 0.25rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .mapa-cerrar { flex: none; display: inline-flex; padding: 0.25rem; border: 0; border-radius: 0.375rem; background: none; color: #9ca3af; }
        #instalaciones-view .mapa-cerrar:hover { color: #374151; background: #f3f4f6; }
        #instalaciones-view .mapa-cerrar svg { width: 1.25rem; height: 1.25rem; }
        #instalaciones-view .mapa-contenedor { position: relative; }
        #instalaciones-view .mapa-lienzo { height: min(60vh, 32rem); background: #f3f4f6; }
        #instalaciones-view .mapa-capas { position: absolute; top: 0.625rem; right: 0.625rem; z-index: 1000; display: flex; padding: 2px; background: #fff; border-radius: 0.375rem; box-shadow: 0 1px 4px rgba(0, 0, 0, 0.25); }
        #instalaciones-view .mapa-capas button { padding: 0.3125rem 0.75rem; border: 0; border-radius: 0.25rem; background: none; font-size: 0.8125rem; font-weight: 500; color: #374151; }
        #instalaciones-view .mapa-capas button.activa { background: #166534; color: #fff; }
        #instalaciones-view .mapa-footer { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1.25rem; border-top: 1px solid #f3f4f6; }
        #instalaciones-view .mapa-coords { flex: 1 1 auto; min-width: 0; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .mapa-botones { display: flex; gap: 0.5rem; }
        #instalaciones-view .mapa-botones .btn { font-size: 0.875rem; white-space: nowrap; }
        /* Tailwind limita el ancho de las imágenes y desacomoda los mosaicos del mapa */
        #instalaciones-view .leaflet-container img { max-width: none !important; max-height: none !important; }
        #instalaciones-view .leaflet-container { font-family: inherit; }
        #instalaciones-view .inst-acciones { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #f3f4f6; }
        #instalaciones-view .inst-aviso { max-width: 36rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.875rem; }
        #instalaciones-view .inst-ubicacion { display: flex; align-items: flex-start; gap: 0.5rem; }
        #instalaciones-view .inst-ubicacion-campo { flex: 1 1 auto; min-width: 0; }
        #instalaciones-view .inst-ubicacion .btn { flex: none; white-space: nowrap; font-size: 0.875rem; padding-top: 0.4375rem; padding-bottom: 0.4375rem; }
        @media (min-width: 640px) {
            #instalaciones-view .inst-card { padding: 1.5rem 1.75rem; }
        }
        @media (max-width: 639px) {
            #instalaciones-view .inst-acciones .btn { width: 100%; }
            #instalaciones-view .inst-ubicacion { flex-direction: column; align-items: stretch; }
            #instalaciones-view .mapa-modal { padding: 0; }
            #instalaciones-view .mapa-panel { height: 100%; max-height: none; border-radius: 0; }
            #instalaciones-view .mapa-contenedor { flex: 1 1 auto; display: flex; flex-direction: column; }
            #instalaciones-view .mapa-lienzo { flex: 1 1 auto; height: auto; }
            #instalaciones-view .mapa-footer { flex-direction: column; align-items: stretch; }
            #instalaciones-view .mapa-botones .btn { flex: 1 1 0; }
        }
    </style>

    {{-- Mapa: Leaflet con mosaicos de OpenStreetMap (sin clave ni costo) --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
        function instalacionForm(inicial) {
            // El mapa y el marcador viven fuera del estado de Alpine: Leaflet no funciona bien dentro de sus proxies.
            let mapa = null;
            let marcador = null;
            let capas = null;
            const CENTRO_ZONA = [21.298194, -100.526667]; // vista inicial cuando aún no hay punto marcado

            return {
                numero: String(inicial.numero ?? ''),
                coordenadas: String(inicial.coordenadas ?? ''),
                cliente: { nombre: '', domicilio: '', mac: null, ip: null },
                estadoCliente: '',
                errorNumero: Boolean(inicial.errorNumero), // el servidor ya muestra su propio mensaje
                mapaAbierto: false,
                temporal: null, // [lat, lng] marcado en la ventana, aún sin confirmar
                errorFormato: false,
                capa: localStorage.getItem('instalaciones.capa') === 'satelite' ? 'satelite' : 'mapa',
                enviando: false,
                peticion: 0,

                init() {
                    if (this.numero) this.buscarCliente();
                },

                /**
                 * Acepta lo que se suele copiar de Google Maps:
                 *   21.298194, -100.526667
                 *   21°17'53.5"N 100°31'36.0"W
                 *   enlaces largos con @lat,lng · ?q=lat,lng · !3dlat!4dlng
                 * Devuelve [lat, lng] o null.
                 */
                parsear(texto) {
                    let t = String(texto ?? '').trim();
                    try { t = decodeURIComponent(t); } catch (e) {}
                    const num = '(-?\\d{1,3}(?:\\.\\d+)?)';
                    const formatos = [
                        new RegExp(`!3d${num}!4d${num}`),                              // pin de un lugar
                        new RegExp(`[?&](?:q|query|ll|center)=${num}\\s*,\\s*${num}`), // ?q=lat,lng
                        new RegExp(`/@${num},${num}`),                                 // centro del mapa
                        new RegExp(`^${num}\\s*[,;\\s]\\s*${num}$`),                   // lat, lng
                    ];
                    let punto = null;
                    for (const re of formatos) {
                        const m = t.match(re);
                        if (m) { punto = [parseFloat(m[1]), parseFloat(m[2])]; break; }
                    }
                    punto = punto || this.parsearGrados(t);
                    return punto && Math.abs(punto[0]) <= 90 && Math.abs(punto[1]) <= 180 ? punto : null;
                },

                // Grados, minutos y segundos: 21°17'53.5"N 100°31'36.0"W (O = Oeste también vale)
                parsearGrados(t) {
                    const parte = '(\\d{1,3})°\\s*(\\d{1,2})[\'′]\\s*(\\d{1,2}(?:[.,]\\d+)?)["″]?\\s*([NSEOW])';
                    const m = t.toUpperCase().match(new RegExp(`${parte}[\\s,]+${parte}`));
                    if (!m) return null;
                    const decimal = (g, min, seg, h) =>
                        (parseInt(g, 10) + parseInt(min, 10) / 60 + parseFloat(seg.replace(',', '.')) / 3600) * ('SWO'.includes(h) ? -1 : 1);
                    const a = decimal(m[1], m[2], m[3], m[4]);
                    const b = decimal(m[5], m[6], m[7], m[8]);
                    return 'EOW'.includes(m[4]) ? [b, a] : [a, b]; // si viene la longitud primero, se acomoda
                },

                normalizarCoordenadas() {
                    const texto = this.coordenadas.trim();
                    if (!texto) { this.errorFormato = false; return; }
                    const punto = this.parsear(texto);
                    this.errorFormato = !punto;
                    if (punto) this.coordenadas = this.formatear(punto);
                },

                formatear([lat, lng]) {
                    return `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                },

                async buscarCliente() {
                    const numero = this.numero.replace(/\D/g, '');
                    this.cliente = { nombre: '', domicilio: '', mac: null, ip: null };
                    if (!numero) { this.estadoCliente = ''; return; }

                    const id = ++this.peticion;
                    this.estadoCliente = 'buscando';
                    try {
                        const r = await fetch(`${inicial.urlCliente}?numero=${encodeURIComponent(numero)}`, { headers: { Accept: 'application/json' } });
                        if (id !== this.peticion) return; // llegó una búsqueda más nueva
                        if (!r.ok) { this.estadoCliente = 'noexiste'; return; }
                        const d = await r.json();
                        this.cliente = { nombre: d.nombre, domicilio: d.domicilio || '', mac: d.mac, ip: d.ip };
                        this.estadoCliente = 'ok';
                    } catch (e) {
                        if (id === this.peticion) this.estadoCliente = '';
                    }
                },

                formatearMac(valor) {
                    const limpia = valor.replace(/[^0-9a-f]/gi, '').toUpperCase();
                    return limpia.length === 12 ? limpia.match(/.{2}/g).join(':') : valor.trim();
                },

                abrirMapa() {
                    if (!window.L) {
                        Swal.fire({ icon: 'error', title: 'No se pudo cargar el mapa', text: 'Revisa la conexión a internet e intenta de nuevo.' });
                        return;
                    }
                    const actual = this.parsear(this.coordenadas);
                    this.temporal = actual;
                    this.mapaAbierto = true;

                    this.$nextTick(() => {
                        if (!mapa) {
                            mapa = L.map(this.$refs.mapa).setView(actual || CENTRO_ZONA, actual ? 17 : 14);
                            mapa.attributionControl.setPrefix(false);
                            capas = {
                                mapa: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
                                }),
                                // Imagen satelital de Esri + nombres de lugares encima
                                satelite: L.layerGroup([
                                    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                                        maxZoom: 19,
                                        maxNativeZoom: 18,
                                        attribution: 'Imágenes &copy; Esri, Maxar, Earthstar Geographics',
                                    }),
                                    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                                        maxZoom: 19,
                                        maxNativeZoom: 18,
                                    }),
                                ]),
                            };
                            capas[this.capa].addTo(mapa);
                            mapa.on('click', (e) => this.marcar([e.latlng.lat, e.latlng.lng]));
                        } else if (actual) {
                            mapa.setView(actual, Math.max(mapa.getZoom(), 17));
                        }

                        if (actual) {
                            this.marcar(actual);
                        } else if (marcador) {
                            marcador.remove();
                            marcador = null;
                        }
                        // El mapa se crea con la ventana animándose; recalcular su tamaño al terminar.
                        setTimeout(() => mapa.invalidateSize(), 200);
                    });
                },

                cambiarCapa(nombre) {
                    if (!capas || nombre === this.capa) return;
                    mapa.removeLayer(capas[this.capa]);
                    capas[nombre].addTo(mapa);
                    this.capa = nombre;
                    try { localStorage.setItem('instalaciones.capa', nombre); } catch (e) {}
                },

                marcar(punto) {
                    this.temporal = punto;
                    if (marcador) {
                        marcador.setLatLng(punto);
                        return;
                    }
                    marcador = L.marker(punto, { draggable: true, keyboard: false }).addTo(mapa);
                    marcador.on('dragend', () => {
                        const p = marcador.getLatLng();
                        this.temporal = [p.lat, p.lng];
                    });
                },

                confirmarMapa() {
                    if (!this.temporal) return;
                    this.coordenadas = this.formatear(this.temporal);
                    this.$refs.coordenadas.classList.remove('is-invalid');
                    this.mapaAbierto = false;
                },
            };
        }
    </script>
</x-app-tecnico-layout>
