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
                  x-on:submit="enviando = true">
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
                                   x-model="coordenadas"
                                   class="form-control inst-mono @error('coordenadas') is-invalid @enderror" placeholder="21.123456, -101.654321" required>
                            @error('coordenadas')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="button" class="btn btn-outline-secondary" x-on:click="usarUbicacion()" x-bind:disabled="ubicando">
                            <span x-text="ubicando ? 'Obteniendo…' : 'Usar mi ubicación'">Usar mi ubicación</span>
                        </button>
                    </div>
                    <p class="inst-ayuda" x-show="mensajeUbicacion || enlaceMapa" x-cloak>
                        <span x-text="mensajeUbicacion" x-bind:class="errorUbicacion ? 'inst-error' : ''"></span>
                        <a x-show="enlaceMapa" x-bind:href="enlaceMapa" target="_blank" rel="noopener noreferrer" class="inst-mapa">Ver en mapa</a>
                    </p>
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
        #instalaciones-view .inst-campo + .inst-campo { margin-top: 1.125rem; }
        #instalaciones-view .inst-label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #374151; }
        #instalaciones-view .inst-opcional { margin-left: 0.25rem; font-weight: 400; color: #9ca3af; }
        #instalaciones-view .inst-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        #instalaciones-view .inst-ayuda { margin: 0.375rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .inst-cliente { color: #374151; }
        #instalaciones-view .inst-sep { margin: 0 0.375rem; color: #d1d5db; }
        #instalaciones-view .inst-error { color: #b91c1c; }
        #instalaciones-view .inst-mapa { margin-left: 0.5rem; color: #15803d; text-decoration: underline; text-underline-offset: 2px; }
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
        }
    </style>

    <script>
        function instalacionForm(inicial) {
            return {
                numero: String(inicial.numero ?? ''),
                coordenadas: String(inicial.coordenadas ?? ''),
                cliente: { nombre: '', domicilio: '', mac: null, ip: null },
                estadoCliente: '',
                errorNumero: Boolean(inicial.errorNumero), // el servidor ya muestra su propio mensaje
                ubicando: false,
                mensajeUbicacion: '',
                errorUbicacion: false,
                enviando: false,
                peticion: 0,

                init() {
                    if (this.numero) this.buscarCliente();
                },

                get enlaceMapa() {
                    const m = this.coordenadas.match(/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/);
                    return m ? `https://www.google.com/maps?q=${m[1]},${m[2]}` : '';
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

                usarUbicacion() {
                    this.errorUbicacion = false;
                    if (!window.isSecureContext || !navigator.geolocation) {
                        this.errorUbicacion = true;
                        this.mensajeUbicacion = 'La ubicación automática necesita HTTPS. Escríbela a mano.';
                        return;
                    }
                    this.ubicando = true;
                    this.mensajeUbicacion = '';
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.ubicando = false;
                            this.coordenadas = `${pos.coords.latitude.toFixed(6)}, ${pos.coords.longitude.toFixed(6)}`;
                            this.mensajeUbicacion = `Precisión ±${Math.round(pos.coords.accuracy)} m`;
                        },
                        (err) => {
                            this.ubicando = false;
                            this.errorUbicacion = true;
                            this.mensajeUbicacion = {
                                1: 'Permiso de ubicación denegado. Actívalo en el navegador o escríbela a mano.',
                                3: 'Tardó demasiado. Intenta de nuevo o escríbela a mano.',
                            }[err.code] || 'No se pudo obtener la ubicación. Escríbela a mano.';
                        },
                        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                    );
                },
            };
        }
    </script>
</x-app-tecnico-layout>
