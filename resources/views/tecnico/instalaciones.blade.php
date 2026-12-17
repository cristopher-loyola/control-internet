<x-app-tecnico-layout title="Instalaciones">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">
            {{ __('Instalaciones') }}
        </h2>
    </x-slot>

    <div class="py-5 sm:py-8" id="instalaciones-view">
        <div class="max-w-none w-full mx-auto px-3 sm:px-6 lg:px-8">

            {{-- Encabezado de la página --}}
            <div class="inst-encabezado">
                <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 mb-0">Instalaciones</h1>
                <button type="button" class="btn btn-success" aria-haspopup="dialog"
                        x-data x-on:click="$dispatch('abrir-registro')">Registrar nueva instalación</button>
            </div>

            @if (session('aviso_instalacion'))
                <div class="inst-aviso" role="status">
                    <strong>{{ session('aviso_instalacion.titulo') }}</strong> · {{ session('aviso_instalacion.detalle') }}
                </div>
            @endif

            {{-- Registro de una instalación: ventana que abre «Registrar nueva instalación» --}}
            <div x-data="instalacionForm(@js([
                     'abierto' => $errors->any(),
                     'editandoId' => old('editando') ? (int) old('editando') : null,
                     'hoy' => now()->toDateString(),
                     'fecha' => old('fecha_instalacion', ''),
                     'errorCoords' => $errors->has('coordenadas'),
                     'errorCoordsNap' => $errors->has('coordenadas_nap'),
                     'urlStore' => route('tecnico.instalaciones.store'),
                     'urlBase' => url('tecnico/instalaciones'),
                     'numero' => old('numero_servicio', ''),
                     'coordenadas' => old('coordenadas', ''),
                     'coordenadasNap' => old('coordenadas_nap', ''),
                     'urlCliente' => route('tecnico.instalaciones.cliente'),
                     'errorNumero' => $errors->has('numero_servicio'),
                     'instaladores' => $instaladores,
                     'instaladoresElegidos' => array_map('strval', (array) old('instaladores', [])),
                     'urlInstaladores' => url('tecnico/instalaciones/instaladores'),
                 ]))"
                 x-on:abrir-registro.window="abrirRegistro()"
                 x-on:editar-instalacion.window="abrirEdicion($event.detail)"
                 x-on:keydown.escape.window="cerrarConEscape()">
                <div x-show="registroAbierto" x-cloak x-transition.opacity
                     x-on:click.self="cerrarRegistro()"
                     class="registro-modal">
                    <div class="registro-panel" role="dialog" aria-modal="true" aria-labelledby="registro-titulo">
                        <div class="mapa-header">
                            <div>
                                <h2 id="registro-titulo" class="mapa-titulo" x-text="editandoId ? 'Editar instalación' : 'Nueva instalación'">Nueva instalación</h2>
                                <p class="mapa-sub">La MAC y la IP de la instalación más reciente se copian a Clientes.</p>
                            </div>
                            <button type="button" class="mapa-cerrar" x-on:click="cerrarRegistro()" aria-label="Cerrar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <form method="POST" action="{{ route('tecnico.instalaciones.store') }}" class="registro-form" novalidate
                              x-bind:action="editandoId ? urlBase + '/' + editandoId : urlStore"
                              x-on:input="$event.target.classList.remove('is-invalid')"
                              x-on:change="$event.target.classList.remove('is-invalid')"
                              x-on:submit="normalizarCoordenadas(); normalizarCoordenadas('coordenadasNap'); enviando = true">
                            @csrf
                            <template x-if="editandoId">
                                <div>
                                    <input type="hidden" name="_method" value="PUT">
                                    <input type="hidden" name="editando" x-bind:value="editandoId">
                                </div>
                            </template>
                            <div class="registro-cuerpo">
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
                                    <p class="inst-ayuda" x-show="estadoCliente === 'noexiste' && !errorNumero" x-cloak>Aún no está en Clientes: la instalación queda en espera y se une sola cuando lo registren.</p>
                                    {{-- Ya tiene instalación: corregir la existente o, si se mudó, registrar otra --}}
                                    <div class="inst-previa" role="status" x-show="(estadoCliente === 'ok' || estadoCliente === 'noexiste') && !editandoId && cliente.previas > 0" x-cloak>
                                        <p class="mb-0">
                                            <span x-text="textoPrevia()"></span>
                                            <button type="button" class="inst-enlace" x-on:click="abrirEdicion(cliente.ultima)">Editar esa</button>
                                        </p>
                                        <p class="inst-previa-nota mb-0" x-show="estadoCliente === 'ok'">Si se cambió de domicilio, sigue y regístrala como nueva.</p>
                                    </div>
                                </div>

                                {{-- Fecha --}}
                                <div class="inst-campo">
                                    <label for="fecha_instalacion" class="inst-label">Fecha de instalación</label>
                                    <input type="date" id="fecha_instalacion" name="fecha_instalacion" x-model="fecha" x-bind:max="hoy" min="2000-01-01"
                                           class="form-control inst-fecha-campo @error('fecha_instalacion') is-invalid @enderror">
                                    @error('fecha_instalacion')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- MAC --}}
                                <div class="inst-campo">
                                    <label for="mac" class="inst-label">MAC</label>
                                    <input type="text" id="mac" name="mac" value="{{ old('mac') }}" x-ref="mac" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="17"
                                           x-on:input="formatearMac($el)"
                                           class="form-control inst-mono @error('mac') is-invalid @enderror" placeholder="AA:BB:CC:DD:EE:FF" required>
                                    @error('mac')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <p class="inst-ayuda" x-show="cliente.mac" x-cloak>Actual en el cliente: <span class="inst-mono" x-text="cliente.mac"></span></p>
                                </div>

                                {{-- IP --}}
                                <div class="inst-campo">
                                    <label for="ip" class="inst-label">IP</label>
                                    <input type="text" id="ip" name="ip" value="{{ old('ip') }}" x-ref="ip" inputmode="decimal" autocomplete="off" spellcheck="false"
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
                                                   x-on:input="errorFormato = false; errorCoords = false"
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
                                    <p class="inst-ayuda" x-show="!errorFormato && !coordenadas && !errorCoords">Pega las coordenadas de Google Maps o elígelas en el mapa.</p>
                                </div>

                                {{-- Caja NAP de la que sale el cliente (opcional: antena no tiene) --}}
                                <div class="inst-campo">
                                    <label for="coordenadas_nap" class="inst-label">Ubicación de la caja <span class="inst-opcional">opcional</span></label>
                                    <div class="inst-ubicacion">
                                        <div class="inst-ubicacion-campo">
                                            <input type="text" id="coordenadas_nap" name="coordenadas_nap" autocomplete="off" spellcheck="false"
                                                   x-model="coordenadasNap" x-ref="coordenadasNap"
                                                   x-on:input="errorFormatoNap = false; errorCoordsNap = false"
                                                   x-on:paste="setTimeout(() => normalizarCoordenadas('coordenadasNap'))"
                                                   x-on:change="normalizarCoordenadas('coordenadasNap')"
                                                   class="form-control inst-mono @error('coordenadas_nap') is-invalid @enderror" placeholder="21.298194, -100.526667">
                                            @error('coordenadas_nap')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <button type="button" class="btn btn-outline-secondary" x-on:click="abrirMapa('coordenadasNap')">
                                            <span x-text="coordenadasNap ? 'Ver en el mapa' : 'Elegir en el mapa'">Elegir en el mapa</span>
                                        </button>
                                    </div>
                                    <p class="inst-ayuda inst-error" x-show="errorFormatoNap" x-cloak>No reconozco ese formato. Pega algo como 21.298194, -100.526667.</p>
                                    <p class="inst-ayuda" x-show="!errorFormatoNap && !coordenadasNap && !errorCoordsNap">La caja de la que sale el cliente. Pega sus coordenadas o elígelas en el mapa.</p>
                                </div>

                                {{-- Instalador --}}
                                <div class="inst-campo">
                                    <div class="inst-label-fila">
                                        <span id="instalo-titulo" class="inst-label">Instaló <span class="inst-opcional">puedes elegir varios</span></span>
                                        <button type="button" class="inst-enlace" x-on:click="abrirInstaladores()">Editar lista</button>
                                    </div>
                                    <div class="inst-checks" role="group" aria-labelledby="instalo-titulo" x-show="instaladores.length > 0">
                                        <template x-for="i in instaladores" :key="i.id">
                                            <label class="inst-check">
                                                <input type="checkbox" name="instaladores[]" class="form-check-input" x-bind:value="String(i.id)" x-model="instaladoresElegidos">
                                                <span x-text="i.nombre"></span>
                                            </label>
                                        </template>
                                    </div>
                                    @if ($errors->has('instaladores') || $errors->has('instaladores.*'))
                                        <p class="inst-ayuda inst-error" x-show="erroresServidor && instaladoresElegidos.length === 0">{{ $errors->first('instaladores') ?: $errors->first('instaladores.*') }}</p>
                                    @endif
                                    <p class="inst-ayuda" x-show="instaladores.length === 0" x-cloak>La lista está vacía. Agrega a quien instala con «Editar lista».</p>
                                </div>
                            </div>
                            <div class="registro-footer">
                                <button type="button" class="btn btn-light" x-on:click="cerrarRegistro()" x-bind:disabled="enviando">Cancelar</button>
                                <button type="submit" class="btn btn-success" x-bind:disabled="enviando">
                                    <span x-text="enviando ? 'Guardando…' : (editandoId ? 'Guardar cambios' : 'Registrar instalación')">Registrar instalación</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Ventana con el mapa para marcar la ubicación --}}
                <div x-show="mapaAbierto" x-cloak x-transition.opacity
                     x-on:click.self="mapaAbierto = false"
                     class="mapa-modal">
                    <div class="mapa-panel" role="dialog" aria-modal="true" aria-labelledby="mapa-titulo">
                        <div class="mapa-header">
                            <div>
                                <h3 id="mapa-titulo" class="mapa-titulo" x-text="mapaCampo === 'coordenadasNap' ? 'Ubicación de la caja' : 'Ubicación de la instalación'">Ubicación de la instalación</h3>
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

                {{-- Ventana para editar la lista de instaladores --}}
                <div x-show="listaAbierta" x-cloak x-transition.opacity
                     x-on:click.self="listaAbierta = false"
                     class="lista-modal">
                    <div class="lista-panel" role="dialog" aria-modal="true" aria-labelledby="instaladores-titulo">
                        <div class="mapa-header">
                            <div>
                                <h3 id="instaladores-titulo" class="mapa-titulo">Instaladores</h3>
                                <p class="mapa-sub">Personas que aparecen en «Instaló».</p>
                            </div>
                            <button type="button" class="mapa-cerrar" x-on:click="listaAbierta = false" aria-label="Cerrar">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="lista-cuerpo">
                            <label for="nuevo-instalador" class="inst-label">Agregar instalador</label>
                            <div class="lista-agregar">
                                <input type="text" id="nuevo-instalador" x-ref="nuevoInstalador" x-model="nuevoInstalador" maxlength="100" autocomplete="off"
                                       x-on:keydown.enter.prevent="agregarInstalador()" x-on:input="errorLista = ''"
                                       class="form-control" placeholder="Nombre">
                                <button type="button" class="btn btn-success" x-on:click="agregarInstalador()" x-bind:disabled="!nuevoInstalador.trim()">Añadir</button>
                            </div>
                            <p class="inst-ayuda inst-error" x-show="errorLista" x-text="errorLista" x-cloak></p>

                            <div class="lista-items">
                                <template x-for="i in instaladores" :key="i.id">
                                    <div class="lista-item">
                                        <span x-text="i.nombre"></span>
                                        <button type="button" class="lista-quitar" x-on:click="quitarInstalador(i)" x-bind:disabled="guardandoLista"
                                                x-bind:title="'Quitar a ' + i.nombre" x-bind:aria-label="'Quitar a ' + i.nombre">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </template>
                                <p class="lista-vacia" x-show="instaladores.length === 0">Aún no hay instaladores. Agrega el primero arriba.</p>
                            </div>
                            <p class="inst-ayuda">Quitar a alguien no cambia las instalaciones que ya registró.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Instalaciones registradas --}}
            <section id="registradas" class="inst-lista" aria-labelledby="registradas-titulo"
                     x-data="listaInstalaciones(@js(['urlBase' => url('tecnico/instalaciones')]))">
                <div class="inst-lista-header">
                    <div>
                        <h2 id="registradas-titulo" class="inst-lista-titulo">Instalaciones registradas</h2>
                        <p class="inst-lista-sub">
                            @if ($buscar !== '')
                                {{ number_format($registradas->total()) }} {{ $registradas->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $buscar }}»
                            @else
                                {{ number_format($totalRegistradas) }} en total{{ $totalEnEspera > 0 ? ' · ' . number_format($totalEnEspera) . ' en espera de registro' : '' }}
                            @endif
                        </p>
                    </div>
                    <form method="GET" action="{{ route('tecnico.instalaciones.index') }}#registradas" class="inst-buscar" role="search">
                        <input type="search" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Número, nombre, MAC o instalador" aria-label="Buscar instalaciones">
                        <button type="submit" class="btn btn-success">Buscar</button>
                        @if ($buscar !== '')
                            <a href="{{ route('tecnico.instalaciones.index') }}#registradas" class="inst-enlace">Limpiar</a>
                        @endif
                    </form>
                </div>

                @if ($registradas->isEmpty())
                    <div class="inst-vacio">
                        @if ($buscar !== '')
                            No hay instalaciones que coincidan con «{{ $buscar }}».
                        @else
                            Aún no hay instalaciones registradas. Usa «Registrar nueva instalación» para agregar la primera.
                        @endif
                    </div>
                @else
                    @php
                        // Datos que llenan la ventana al pulsar «Editar»
                        $ediciones = $registradas->getCollection()->mapWithKeys(fn ($r) => [$r->id => $r->datosEdicion()]);

                        // Lo que pasa con la ficha del cliente al eliminar cada fila
                        $notasEliminar = $registradas->getCollection()->mapWithKeys(function ($r) use ($resumenClientes) {
                            if ($r->enEspera()) {
                                return [$r->id => 'Ninguna ficha de cliente cambia.'];
                            }
                            $resumen = $resumenClientes[$r->usuario_id] ?? null;
                            $eraLaUltima = $resumen && $resumen['total'] > 1 && $resumen['ultima'] === (int) $r->id;

                            return [$r->id => $eraLaUltima
                                ? 'Es su instalación más reciente: la ficha del cliente tomará la MAC y la IP de la anterior.'
                                : 'La MAC y la IP del cliente no cambian.'];
                        });
                    @endphp

                    {{-- Celular: tarjetas --}}
                    <div class="sm:hidden inst-tarjetas">
                        @foreach ($registradas as $r)
                            <article class="inst-tarjeta {{ $r->enEspera() ? 'inst-fila-espera' : '' }}">
                                <div class="inst-tarjeta-top">
                                    <div class="inst-cliente-celda">
                                        <span class="inst-num">{{ $r->numeroServicio() ?? '—' }}</span>
                                        @if ($r->enEspera())
                                            <span class="inst-estado-espera">En espera</span>
                                            <span class="inst-sub">Aún no está en Clientes</span>
                                        @else
                                            <span class="inst-nombre">{{ $r->usuario?->nombre_cliente ?? 'Cliente no encontrado' }}</span>
                                        @endif
                                    </div>
                                    <time class="inst-fecha" datetime="{{ $ediciones[$r->id]['fecha'] }}">{{ $r->fechaInstalacionTexto() ?? '—' }}</time>
                                </div>
                                <dl class="inst-datos">
                                    <div><dt>MAC</dt><dd class="inst-mono">{{ $r->mac ?? '—' }}</dd></div>
                                    <div><dt>IP</dt><dd class="inst-mono">{{ $r->ip ?? '—' }}</dd></div>
                                    <div><dt>Instaló</dt><dd>{{ $r->instalador ?? '—' }}</dd></div>
                                    @if ($r->coordenadas)
                                        <div><dt>Ubicación</dt><dd><a href="https://www.google.com/maps?q={{ $r->coordenadas }}" target="_blank" rel="noopener noreferrer" class="inst-enlace">Ver en mapa</a></dd></div>
                                    @endif
                                    @if ($r->coordenadas_nap)
                                        <div><dt>Caja</dt><dd><a href="https://www.google.com/maps?q={{ $r->coordenadas_nap }}" target="_blank" rel="noopener noreferrer" class="inst-enlace">Ver en mapa</a></dd></div>
                                    @endif
                                </dl>
                                <div class="inst-tarjeta-acciones">
                                    <button type="button" class="inst-enlace" x-on:click="editar(@js($ediciones[$r->id]))">Editar</button>
                                    <button type="button" class="inst-enlace inst-enlace-peligro" x-on:click="eliminar(@js($r->id), @js($ediciones[$r->id]['etiqueta']), @js($notasEliminar[$r->id]))">Eliminar</button>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Tablet y escritorio: tabla --}}
                    <div class="hidden sm:block inst-tabla-caja">
                        <table class="inst-tabla">
                            <thead>
                                <tr>
                                    <th>Instalada</th>
                                    <th>Cliente</th>
                                    <th>MAC / IP</th>
                                    <th>Instaló</th>
                                    <th>Ubicación</th>
                                    <th class="inst-col-registro">Registrada</th>
                                    <th class="inst-col-acciones"><span class="visually-hidden">Acciones</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($registradas as $r)
                                    <tr @class(['inst-fila-espera' => $r->enEspera()])>
                                        <td class="whitespace-nowrap" title="Registrada el {{ $r->created_at?->format('d/m/Y H:i') }}@if ($r->registradoPor) por {{ $r->registradoPor->name }}@endif">
                                            <time datetime="{{ $ediciones[$r->id]['fecha'] }}">{{ $r->fechaInstalacionTexto() ?? '—' }}</time>
                                        </td>
                                        <td class="inst-col-cliente">
                                            @if ($r->enEspera())
                                                <span class="inst-num">{{ $r->numeroServicio() ?? '—' }} <span class="inst-estado-espera">En espera</span></span>
                                                <span class="inst-sub">Aún no está en Clientes</span>
                                            @else
                                                <span class="inst-num">{{ $r->numeroServicio() ?? '—' }}</span>
                                                <span class="inst-sub">{{ $r->usuario?->nombre_cliente ?? 'Cliente no encontrado' }}</span>
                                            @endif
                                        </td>
                                        <td class="inst-mono whitespace-nowrap">
                                            {{ $r->mac ?? '—' }}
                                            <span class="inst-sub">{{ $r->ip ?? 'Sin IP' }}</span>
                                        </td>
                                        <td class="inst-instalo">{{ $r->instalador ?? '—' }}</td>
                                        <td class="whitespace-nowrap">
                                            @if ($r->coordenadas)
                                                <a href="https://www.google.com/maps?q={{ $r->coordenadas }}" target="_blank" rel="noopener noreferrer" class="inst-enlace" title="{{ $r->coordenadas }}">Ver en mapa</a>
                                            @else
                                                —
                                            @endif
                                            @if ($r->coordenadas_nap)
                                                <span class="inst-sub"><a href="https://www.google.com/maps?q={{ $r->coordenadas_nap }}" target="_blank" rel="noopener noreferrer" class="inst-enlace" title="Caja: {{ $r->coordenadas_nap }}">Caja</a></span>
                                            @endif
                                        </td>
                                        <td class="inst-col-registro whitespace-nowrap">
                                            <time datetime="{{ $r->created_at?->toIso8601String() }}">{{ $r->created_at?->format('d/m/Y H:i') }}</time>
                                            <span class="inst-sub">{{ $r->registradoPor?->name ?? '—' }}</span>
                                        </td>
                                        <td class="inst-col-acciones">
                                            <div class="inst-acciones-fila">
                                                <button type="button" class="inst-accion" x-on:click="editar(@js($ediciones[$r->id]))"
                                                        title="Editar" aria-label="Editar instalación de {{ $ediciones[$r->id]['etiqueta'] }}">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                                                </button>
                                                <button type="button" class="inst-accion inst-accion-peligro" x-on:click="eliminar(@js($r->id), @js($ediciones[$r->id]['etiqueta']), @js($notasEliminar[$r->id]))"
                                                        title="Eliminar" aria-label="Eliminar instalación de {{ $ediciones[$r->id]['etiqueta'] }}">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($registradas->hasPages())
                        <div class="inst-paginacion">
                            <p class="inst-lista-sub">Mostrando {{ $registradas->firstItem() }} a {{ $registradas->lastItem() }} de {{ number_format($registradas->total()) }}</p>
                            {{ $registradas->links('pagination::tailwind') }}
                        </div>
                    @endif
                @endif

                {{-- Se envía desde «Eliminar» tras confirmar --}}
                <form x-ref="formEliminar" method="POST" action="{{ route('tecnico.instalaciones.index') }}" style="display: none">
                    @csrf
                    @method('DELETE')
                </form>
            </section>
        </div>
    </div>

    <style>
        #instalaciones-view .inst-encabezado { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1rem; margin-bottom: 1.25rem; }

        /* Ventana de registro */
        #instalaciones-view .registro-modal { position: fixed; inset: 0; z-index: 65; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(17, 24, 39, 0.45); }
        #instalaciones-view .registro-panel { display: flex; flex-direction: column; width: 100%; max-width: 36rem; max-height: calc(100vh - 2rem); overflow: hidden; background: #fff; border-radius: 0.75rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.12); }
        #instalaciones-view .registro-form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; margin: 0; }
        #instalaciones-view .registro-cuerpo { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 1.25rem; }
        #instalaciones-view .registro-footer { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 0.75rem 1.25rem; border-top: 1px solid #f3f4f6; }

        #instalaciones-view .inst-campo ~ .inst-campo { margin-top: 1.125rem; }
        #instalaciones-view .inst-label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #374151; }
        #instalaciones-view .inst-opcional { margin-left: 0.25rem; font-weight: 400; color: #9ca3af; }
        #instalaciones-view .inst-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
        #instalaciones-view .inst-ayuda { margin: 0.375rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .inst-cliente { color: #374151; }
        #instalaciones-view .inst-sep { margin: 0 0.375rem; color: #d1d5db; }
        #instalaciones-view .inst-error { color: #b91c1c; }

        /* Ya tiene instalación: aviso en rojo suave */
        #instalaciones-view .inst-previa { margin-top: 0.5rem; padding: 0.5rem 0.75rem; border: 1px solid #fecaca; border-radius: 0.375rem; background: #fef2f2; color: #b91c1c; font-size: 0.8125rem; }
        #instalaciones-view .inst-previa .inst-enlace { margin-left: 0.25rem; color: inherit; font-weight: 500; }
        #instalaciones-view .inst-previa .inst-enlace:hover { color: #991b1b; }
        #instalaciones-view .inst-previa-nota { margin-top: 0.125rem; color: #6b7280; }
        #instalaciones-view .inst-label-fila { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; }
        #instalaciones-view .inst-enlace { padding: 0; border: 0; background: none; font-size: 0.8125rem; color: #15803d; text-decoration: underline; text-underline-offset: 2px; }
        #instalaciones-view .inst-enlace:hover { color: #166534; }
        #instalaciones-view .inst-checks { display: grid; grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr)); gap: 0 1rem; padding: 0.375rem 0.875rem; border: 1px solid #dee2e6; border-radius: 0.375rem; }
        #instalaciones-view .inst-check { display: flex; align-items: center; gap: 0.5rem; margin: 0; padding: 0.4375rem 0; font-size: 0.9375rem; color: #1f2937; cursor: pointer; }
        #instalaciones-view .inst-check .form-check-input { flex: none; margin: 0; cursor: pointer; }
        #instalaciones-view .inst-check .form-check-input:checked { background-color: #15803d; border-color: #15803d; }
        #instalaciones-view .inst-check .form-check-input:focus { border-color: #15803d; box-shadow: 0 0 0 0.2rem rgba(21, 128, 61, 0.2); }

        /* Lista de instalaciones registradas */
        #instalaciones-view .inst-lista { scroll-margin-top: 5rem; }
        #instalaciones-view .inst-lista-header { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 0.75rem 1.5rem; margin-bottom: 0.875rem; }
        #instalaciones-view .inst-lista-titulo { margin: 0; font-size: 1.125rem; font-weight: 600; color: #111827; }
        #instalaciones-view .inst-lista-sub { margin: 0.125rem 0 0; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .inst-buscar { display: flex; align-items: center; gap: 0.5rem; width: 100%; max-width: 26rem; margin: 0; }
        #instalaciones-view .inst-buscar .form-control { min-width: 0; }
        #instalaciones-view .inst-buscar .btn { flex: none; font-size: 0.875rem; }
        #instalaciones-view .inst-vacio { padding: 2.5rem 1rem; text-align: center; font-size: 0.875rem; color: #6b7280; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
        #instalaciones-view .inst-tabla-caja { overflow-x: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
        #instalaciones-view .inst-tabla { width: 100%; border-collapse: collapse; font-size: 0.875rem; color: #1f2937; }
        #instalaciones-view .inst-tabla th { padding: 0.625rem 0.875rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 0.75rem; font-weight: 500; letter-spacing: 0.03em; text-transform: uppercase; color: #6b7280; white-space: nowrap; }
        #instalaciones-view .inst-tabla td { padding: 0.625rem 0.875rem; border-bottom: 1px solid #f3f4f6; vertical-align: top; }
        #instalaciones-view .inst-tabla tbody tr:last-child td { border-bottom: 0; }
        #instalaciones-view .inst-tabla tbody tr:hover { background: #f9fafb; }
        #instalaciones-view .inst-col-cliente { min-width: 10rem; }
        /* En espera de registro: barra roja y estado en texto, igual que «Por cortar» en Cortes */
        #instalaciones-view tr.inst-fila-espera > td:first-child { box-shadow: inset 4px 0 0 #ef4444; }
        #instalaciones-view .inst-tarjeta.inst-fila-espera { box-shadow: inset 4px 0 0 #ef4444; }
        #instalaciones-view .inst-estado-espera { margin-left: 0.375rem; font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase; white-space: nowrap; color: #dc2626; }
        #instalaciones-view .inst-cliente-celda .inst-estado-espera { margin-left: 0; }
        #instalaciones-view .inst-instalo { min-width: 7rem; }
        #instalaciones-view .inst-num { display: block; font-weight: 600; color: #111827; font-variant-numeric: tabular-nums; }
        #instalaciones-view .inst-sub { display: block; margin-top: 0.125rem; font-size: 0.8125rem; color: #6b7280; }
        #instalaciones-view .inst-tarjeta { padding: 0.875rem 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
        #instalaciones-view .inst-tarjeta-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
        #instalaciones-view .inst-cliente-celda { min-width: 0; }
        #instalaciones-view .inst-cliente-celda .inst-num { display: inline; margin-right: 0.375rem; }
        #instalaciones-view .inst-nombre { font-size: 0.875rem; color: #374151; }
        #instalaciones-view .inst-fecha { flex: none; font-size: 0.75rem; color: #6b7280; }
        #instalaciones-view .inst-datos { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem 1rem; margin: 0.75rem 0 0; }
        #instalaciones-view .inst-datos dt { font-size: 0.6875rem; font-weight: 500; letter-spacing: 0.03em; text-transform: uppercase; color: #9ca3af; }
        #instalaciones-view .inst-datos dd { margin: 0.125rem 0 0; font-size: 0.875rem; color: #1f2937; word-break: break-word; }
        #instalaciones-view .inst-col-acciones { width: 1%; text-align: right; white-space: nowrap; }
        #instalaciones-view .inst-tabla .inst-col-acciones { padding-left: 0.5rem; padding-right: 0.5rem; }
        #instalaciones-view .inst-tabla td.inst-col-acciones { padding-top: 0.3125rem; padding-bottom: 0.3125rem; }
        #instalaciones-view .inst-acciones-fila { display: inline-flex; gap: 0.125rem; }
        #instalaciones-view .inst-accion { display: inline-flex; padding: 0.375rem; border: 0; border-radius: 0.375rem; background: none; color: #6b7280; }
        #instalaciones-view .inst-accion:hover { color: #111827; background: #f3f4f6; }
        #instalaciones-view .inst-accion-peligro:hover { color: #b91c1c; background: #fef2f2; }
        #instalaciones-view .inst-accion svg { width: 1.125rem; height: 1.125rem; }
        #instalaciones-view .inst-tarjeta-acciones { display: flex; justify-content: flex-end; gap: 1.25rem; margin-top: 0.75rem; padding-top: 0.625rem; border-top: 1px solid #f3f4f6; }
        #instalaciones-view .inst-tarjeta-acciones .inst-enlace { padding: 0.25rem 0; font-size: 0.875rem; }
        #instalaciones-view .inst-enlace-peligro { color: #b91c1c; }
        #instalaciones-view .inst-enlace-peligro:hover { color: #991b1b; }
        /* «Registrada» solo en pantallas anchas; en las demás queda en el título de la fecha */
        @media (max-width: 1279px) {
            #instalaciones-view .inst-col-registro { display: none; }
        }
        #instalaciones-view .inst-paginacion { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; margin-top: 1.25rem; }

        /* Ventana de instaladores */
        #instalaciones-view .lista-modal { position: fixed; inset: 0; z-index: 70; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(17, 24, 39, 0.45); }
        #instalaciones-view .lista-panel { width: 100%; max-width: 28rem; max-height: calc(100vh - 2rem); overflow: hidden; display: flex; flex-direction: column; background: #fff; border-radius: 0.75rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.12); }
        #instalaciones-view .lista-cuerpo { padding: 1rem 1.25rem 1.25rem; overflow-y: auto; }
        #instalaciones-view .lista-agregar { display: flex; gap: 0.5rem; }
        #instalaciones-view .lista-agregar .btn { flex: none; font-size: 0.875rem; }
        #instalaciones-view .lista-items { margin-top: 1rem; max-height: 16rem; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 0.5rem; }
        #instalaciones-view .lista-item { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.5rem 0.5rem 0.5rem 0.875rem; font-size: 0.875rem; color: #1f2937; }
        #instalaciones-view .lista-item + .lista-item { border-top: 1px solid #f3f4f6; }
        #instalaciones-view .lista-quitar { display: inline-flex; padding: 0.375rem; border: 0; border-radius: 0.375rem; background: none; color: #9ca3af; }
        #instalaciones-view .lista-quitar:hover { color: #b91c1c; background: #fef2f2; }
        #instalaciones-view .lista-quitar svg { width: 1.125rem; height: 1.125rem; }
        #instalaciones-view .lista-vacia { margin: 0; padding: 1.25rem 1rem; text-align: center; font-size: 0.8125rem; color: #6b7280; }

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
        #instalaciones-view .inst-aviso { max-width: 36rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.875rem; }
        #instalaciones-view .inst-ubicacion { display: flex; align-items: flex-start; gap: 0.5rem; }
        #instalaciones-view .inst-ubicacion-campo { flex: 1 1 auto; min-width: 0; }
        #instalaciones-view .inst-ubicacion .btn { flex: none; white-space: nowrap; font-size: 0.875rem; padding-top: 0.4375rem; padding-bottom: 0.4375rem; }
        @media (min-width: 640px) {
            #instalaciones-view .inst-fecha-campo { max-width: 14rem; }
        }
        @media (max-width: 639px) {
            /* Tarjetas solo en celular (con display fijo fuera de aquí ganarían a sm:hidden) */
            #instalaciones-view .inst-tarjetas { display: grid; gap: 0.75rem; }
            #instalaciones-view .inst-encabezado .btn { width: 100%; }
            #instalaciones-view .registro-modal { padding: 0; }
            #instalaciones-view .registro-panel { height: 100%; max-height: none; border-radius: 0; }
            #instalaciones-view .registro-footer .btn { flex: 1 1 auto; white-space: nowrap; }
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
        function listaInstalaciones(inicial) {
            return {
                editar(datos) {
                    window.dispatchEvent(new CustomEvent('editar-instalacion', { detail: datos }));
                },

                async eliminar(id, etiqueta, nota) {
                    const r = await Swal.fire({
                        icon: 'warning',
                        title: '¿Eliminar esta instalación?',
                        text: `${etiqueta}. ${nota} Esto no se puede deshacer.`,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar',
                        focusCancel: true,
                    });
                    if (!r.isConfirmed) return;
                    const form = this.$refs.formEliminar;
                    form.action = inicial.urlBase + '/' + id;
                    form.submit();
                },
            };
        }

        function instalacionForm(inicial) {
            // El mapa y el marcador viven fuera del estado de Alpine: Leaflet no funciona bien dentro de sus proxies.
            let mapa = null;
            let marcador = null;
            let capas = null;
            const CENTRO_ZONA = [21.298194, -100.526667]; // vista inicial cuando aún no hay punto marcado

            return {
                registroAbierto: Boolean(inicial.abierto), // se reabre sola si el servidor devolvió errores
                editandoId: inicial.editandoId || null,   // null = registrar nueva
                erroresServidor: Boolean(inicial.abierto),
                errorCoords: Boolean(inicial.errorCoords),
                hoy: inicial.hoy,
                fecha: String(inicial.fecha ?? ''),
                urlStore: inicial.urlStore,
                urlBase: inicial.urlBase,
                focoPrevio: null,
                numero: String(inicial.numero ?? ''),
                coordenadas: String(inicial.coordenadas ?? ''),
                coordenadasNap: String(inicial.coordenadasNap ?? ''), // caja NAP (opcional)
                errorCoordsNap: Boolean(inicial.errorCoordsNap),
                errorFormatoNap: false,
                mapaCampo: 'coordenadas', // campo que llena la ventana del mapa: 'coordenadas' o 'coordenadasNap'
                cliente: { nombre: '', domicilio: '', mac: null, ip: null, previas: 0, ultima: null },
                estadoCliente: '',
                errorNumero: Boolean(inicial.errorNumero), // el servidor ya muestra su propio mensaje
                mapaAbierto: false,
                temporal: null, // [lat, lng] marcado en la ventana, aún sin confirmar
                errorFormato: false,
                instaladores: Array.isArray(inicial.instaladores) ? inicial.instaladores : [],
                instaladoresElegidos: Array.isArray(inicial.instaladoresElegidos) ? inicial.instaladoresElegidos : [],
                listaAbierta: false,
                nuevoInstalador: '',
                errorLista: '',
                guardandoLista: false,
                capa: localStorage.getItem('instalaciones.capa') === 'satelite' ? 'satelite' : 'mapa',
                enviando: false,
                peticion: 0,

                init() {
                    if (this.numero) this.buscarCliente();
                    // Sin scroll de la página mientras la ventana está abierta
                    this.$watch('registroAbierto', (abierto) => {
                        document.documentElement.style.overflow = abierto ? 'hidden' : '';
                    });
                    if (this.registroAbierto) {
                        document.documentElement.style.overflow = 'hidden';
                        this.$nextTick(() => this.enfocarPrimerCampo());
                    }
                },

                abrirRegistro() {
                    // Si lo último fue editar, empezar en blanco; si no, se conserva lo que ya se había escrito.
                    if (this.editandoId) this.limpiar();
                    this.editandoId = null;
                    this.mostrar();
                },

                abrirEdicion(d) {
                    this.limpiarErrores();
                    this.editandoId = d.id;
                    this.numero = d.numero || '';
                    this.fecha = d.fecha || '';
                    this.$refs.mac.value = d.mac || '';
                    this.$refs.ip.value = d.ip || '';
                    this.coordenadas = d.coordenadas || '';
                    this.coordenadasNap = d.coordenadas_nap || '';
                    this.instaladoresElegidos = (d.instaladores || []).map(String);
                    this.errorFormato = false;
                    this.errorFormatoNap = false;
                    this.buscarCliente();
                    this.mostrar();
                },

                mostrar() {
                    if (!this.registroAbierto) this.focoPrevio = document.activeElement;
                    this.registroAbierto = true;
                    this.$nextTick(() => this.enfocarPrimerCampo());
                },

                // «Este cliente ya tiene una instalación del 05/12/2026.» (o «Este número…» si aún no está en Clientes)
                textoPrevia() {
                    const { previas, ultima } = this.cliente;
                    if (!previas || !ultima) return '';
                    const sujeto = this.estadoCliente === 'ok' ? 'Este cliente' : 'Este número';
                    return previas === 1
                        ? `${sujeto} ya tiene una instalación ${ultima.cuando}.`
                        : `${sujeto} ya tiene ${previas} instalaciones; la más reciente ${ultima.cuando}.`;
                },

                limpiar() {
                    this.limpiarErrores();
                    this.numero = '';
                    this.fecha = '';
                    this.$refs.mac.value = '';
                    this.$refs.ip.value = '';
                    this.coordenadas = '';
                    this.coordenadasNap = '';
                    this.instaladoresElegidos = [];
                    this.cliente = { nombre: '', domicilio: '', mac: null, ip: null, previas: 0, ultima: null };
                    this.estadoCliente = '';
                    this.errorFormato = false;
                    this.errorFormatoNap = false;
                },

                // Quita los errores que mandó el servidor la vez anterior
                limpiarErrores() {
                    document.querySelectorAll('#instalaciones-view .registro-form .is-invalid').forEach((el) => el.classList.remove('is-invalid'));
                    this.erroresServidor = false;
                    this.errorNumero = false;
                    this.errorCoords = false;
                    this.errorCoordsNap = false;
                },

                cerrarRegistro() {
                    if (this.enviando) return;
                    this.mapaAbierto = false;
                    this.listaAbierta = false;
                    this.registroAbierto = false;
                    if (this.focoPrevio && document.contains(this.focoPrevio)) this.focoPrevio.focus();
                },

                // Esc cierra solo la ventana de más arriba (lista o mapa antes que el registro)
                cerrarConEscape() {
                    if (window.Swal && Swal.isVisible()) return;
                    if (this.listaAbierta) this.listaAbierta = false;
                    else if (this.mapaAbierto) this.mapaAbierto = false;
                    else if (this.registroAbierto) this.cerrarRegistro();
                },

                enfocarPrimerCampo() {
                    const campo = document.querySelector('#instalaciones-view .registro-form .is-invalid') || document.getElementById('numero_servicio');
                    if (campo) campo.focus();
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

                // campo: 'coordenadas' (ubicación) o 'coordenadasNap' (caja NAP)
                normalizarCoordenadas(campo = 'coordenadas') {
                    const error = campo === 'coordenadasNap' ? 'errorFormatoNap' : 'errorFormato';
                    const texto = this[campo].trim();
                    if (!texto) { this[error] = false; return; }
                    const punto = this.parsear(texto);
                    this[error] = !punto;
                    if (punto) this[campo] = this.formatear(punto);
                },

                formatear([lat, lng]) {
                    return `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
                },

                async buscarCliente() {
                    const numero = this.numero.replace(/\D/g, '');
                    this.cliente = { nombre: '', domicilio: '', mac: null, ip: null, previas: 0, ultima: null };
                    if (!numero) { this.estadoCliente = ''; return; }

                    const id = ++this.peticion;
                    this.estadoCliente = 'buscando';
                    try {
                        const r = await fetch(`${inicial.urlCliente}?numero=${encodeURIComponent(numero)}`, { headers: { Accept: 'application/json' } });
                        if (id !== this.peticion) return; // llegó una búsqueda más nueva
                        if (r.status === 404) {
                            // Aún no está en Clientes; puede tener ya instalaciones en espera con ese número.
                            const d = await r.json().catch(() => ({}));
                            if (id !== this.peticion) return;
                            this.cliente.previas = d.instalaciones_previas || 0;
                            this.cliente.ultima = d.ultima_instalacion || null;
                            this.estadoCliente = 'noexiste';
                            return;
                        }
                        if (!r.ok) { this.estadoCliente = ''; return; }
                        const d = await r.json();
                        this.cliente = {
                            nombre: d.nombre,
                            domicilio: d.domicilio || '',
                            mac: d.mac,
                            ip: d.ip,
                            previas: d.instalaciones_previas || 0,
                            ultima: d.ultima_instalacion || null,
                        };
                        this.estadoCliente = 'ok';
                    } catch (e) {
                        if (id === this.peticion) this.estadoCliente = '';
                    }
                },

                // Mientras se escribe: solo 0-9 y A-F, en mayúsculas, con ":" cada dos caracteres (AA:BB:CC:DD:EE:FF).
                formatearMac(el) {
                    const hexAntesDelCursor = el.value.slice(0, el.selectionStart ?? el.value.length).replace(/[^0-9a-f]/gi, '').length;
                    const hex = el.value.replace(/[^0-9a-f]/gi, '').toUpperCase().slice(0, 12);
                    const nuevo = (hex.match(/.{1,2}/g) || []).join(':');
                    if (nuevo === el.value) return;
                    el.value = nuevo;
                    const n = Math.min(hexAntesDelCursor, hex.length);
                    const cursor = n + Math.max(0, Math.floor((n - 1) / 2)); // cuenta los ":" que quedan antes
                    el.setSelectionRange(cursor, cursor);
                },

                abrirMapa(campo = 'coordenadas') {
                    if (!window.L) {
                        Swal.fire({ icon: 'error', title: 'No se pudo cargar el mapa', text: 'Revisa la conexión a internet e intenta de nuevo.' });
                        return;
                    }
                    this.mapaCampo = campo;
                    const actual = this.parsear(this[campo]);
                    // Sin punto aún, la caja NAP se busca cerca de la ubicación de la instalación
                    const vista = actual || (campo === 'coordenadasNap' ? this.parsear(this.coordenadas) : null);
                    this.temporal = actual;
                    this.mapaAbierto = true;

                    this.$nextTick(() => {
                        if (!mapa) {
                            mapa = L.map(this.$refs.mapa).setView(vista || CENTRO_ZONA, vista ? 17 : 14);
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
                        } else if (vista) {
                            mapa.setView(vista, Math.max(mapa.getZoom(), 17));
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

                abrirInstaladores() {
                    this.errorLista = '';
                    this.listaAbierta = true;
                    this.$nextTick(() => this.$refs.nuevoInstalador.focus());
                },

                async pedirLista(url, opciones) {
                    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const r = await fetch(url, {
                        ...opciones,
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    });
                    const datos = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(datos.errors?.nombre?.[0] || 'No se pudo guardar. Intenta de nuevo.');
                    return datos;
                },

                async agregarInstalador() {
                    const nombre = this.nuevoInstalador.trim();
                    if (!nombre || this.guardandoLista) return;
                    this.guardandoLista = true;
                    this.nuevoInstalador = ''; // se vacía ya, para poder escribir el siguiente mientras se guarda
                    try {
                        const { instalador } = await this.pedirLista(inicial.urlInstaladores, { method: 'POST', body: JSON.stringify({ nombre }) });
                        this.instaladores = [...this.instaladores, instalador].sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
                        this.instaladoresElegidos = [...this.instaladoresElegidos, String(instalador.id)]; // queda marcado en «Instaló»
                        this.errorLista = '';
                    } catch (e) {
                        if (!this.nuevoInstalador) this.nuevoInstalador = nombre; // regresa el texto para corregirlo
                        this.errorLista = e.message;
                    } finally {
                        this.guardandoLista = false;
                        this.$nextTick(() => this.$refs.nuevoInstalador.focus());
                    }
                },

                async quitarInstalador(instalador) {
                    if (this.guardandoLista) return;
                    this.guardandoLista = true;
                    try {
                        await this.pedirLista(`${inicial.urlInstaladores}/${instalador.id}`, { method: 'DELETE' });
                        this.instaladores = this.instaladores.filter((i) => i.id !== instalador.id);
                        this.instaladoresElegidos = this.instaladoresElegidos.filter((id) => id !== String(instalador.id));
                        this.errorLista = '';
                    } catch (e) {
                        this.errorLista = e.message;
                    } finally {
                        this.guardandoLista = false;
                    }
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
                    this[this.mapaCampo] = this.formatear(this.temporal);
                    this.$refs[this.mapaCampo].classList.remove('is-invalid');
                    this[this.mapaCampo === 'coordenadasNap' ? 'errorFormatoNap' : 'errorFormato'] = false;
                    this.mapaAbierto = false;
                },
            };
        }
    </script>
</x-app-tecnico-layout>
