<x-app-tecnico-layout :title="$base->nombre . ' · Estaciones'">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Estaciones</h2>
    </x-slot>

    @include('tecnico.bases._estilos')

    @php
        $hayErrorEquipo = $errors->equipo->any();
        $equipoInicial = [
            'id' => $hayErrorEquipo && old('equipo_id') ? (int) old('equipo_id') : null,
            'tipo' => $hayErrorEquipo ? old('tipo', 'antena') : 'antena',
            'descripcion' => $hayErrorEquipo ? (string) old('descripcion') : '',
            'cantidad' => $hayErrorEquipo ? old('cantidad', 1) : 1,
            'notas' => $hayErrorEquipo ? (string) old('notas') : '',
            'enlace_compra' => $hayErrorEquipo ? (string) old('enlace_compra') : '',
            'quitar_ficha' => $hayErrorEquipo && old('quitar_ficha'),
        ];
        // Al volver con error editando: la ficha que ya tenía ese equipo
        $equipoInicial['ficha_nombre'] = $equipoInicial['id'] ? $base->equipos->firstWhere('id', $equipoInicial['id'])?->ficha_nombre : null;
        $equiposPorTipo = $base->equipos->groupBy('tipo');
        $fotosPorGrupo = $base->fotos->groupBy('grupo');
        $resumen = $base->resumenEquipos();
    @endphp

    <div class="py-5 sm:py-8" id="bases-view"
         x-data="baseVista(@js([
             'editandoBase' => $errors->base->any(),
             'equipo' => $equipoInicial,
             'urlEquipos' => route('tecnico.bases.equipos.store', $base),
         ]))">
        <div class="max-w-none w-full mx-auto px-3 sm:px-6 lg:px-8">

            <a href="{{ route('tecnico.bases.index') }}" class="bs-volver">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Estaciones
            </a>

            <div class="bs-encabezado">
                <div>
                    <h1 class="bs-titulo">{{ $base->nombre }}</h1>
                    {{-- Ubicación y notas: ocultas mientras config('bases.ubicacion_y_notas') sea false --}}
                    @if (config('bases.ubicacion_y_notas') && $base->coordenadas)
                        <p class="bs-sub">
                            <a href="https://www.google.com/maps?q={{ $base->coordenadas }}" target="_blank" rel="noopener">Ver ubicación en el mapa</a>
                        </p>
                    @endif
                    @if (config('bases.ubicacion_y_notas') && $base->notas)
                        <p class="bs-notas">{{ $base->notas }}</p>
                    @endif
                </div>
                <div class="bs-botones" x-show="!editandoBase">
                    <button type="button" class="btn btn-outline-secondary" x-on:click="editandoBase = true; $nextTick(() => $refs.nombre.focus())">{{ config('bases.ubicacion_y_notas') ? 'Editar datos' : 'Cambiar nombre' }}</button>
                    <button type="button" class="btn btn-outline-danger"
                            x-on:click="eliminar(@js(route('tecnico.bases.destroy', $base)), @js('¿Eliminar la estación ' . $base->nombre . '?'), 'Se borran también sus equipos y sus fotos. Esto no se puede deshacer.', 'Sí, eliminar estación')">Eliminar estación</button>
                </div>
            </div>

            @if (session('aviso_base'))
                <div class="bs-aviso" role="status">{{ session('aviso_base') }}</div>
            @endif

            {{-- Datos de la estación --}}
            <form method="POST" action="{{ route('tecnico.bases.update', $base) }}" class="bs-tarjeta" x-show="editandoBase" x-cloak
                  x-on:keydown.escape="editandoBase = false">
                @csrf
                @method('PUT')
                @include('tecnico.bases._campos-base', ['base' => $base])
                <div class="bs-acciones-form">
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    <button type="button" class="btn btn-outline-secondary" x-on:click="editandoBase = false">Cancelar</button>
                </div>
            </form>

            {{-- ========== Equipos ========== --}}
            <section id="equipos" class="bs-seccion" aria-labelledby="equipos-titulo">
                <div class="bs-seccion-cabeza">
                    <h2 id="equipos-titulo">Equipos</h2>
                    @if ($resumen)
                        <span class="bs-seccion-resumen">{{ $resumen }}</span>
                    @endif
                </div>

                <form method="POST" enctype="multipart/form-data" class="bs-form-equipo" x-ref="formEquipo" x-bind:action="urlEquipo" action="{{ route('tecnico.bases.equipos.store', $base) }}"
                      x-on:keydown.escape="equipo.id && cancelarEquipo()">
                    @csrf
                    <template x-if="equipo.id">
                        <div style="display: contents">
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="equipo_id" x-bind:value="equipo.id">
                        </div>
                    </template>
                    <p class="bs-eq-editando" x-show="equipo.id" x-cloak>Editando un equipo</p>
                    <div class="bs-campo bs-eq-tipo">
                        <label for="equipo-tipo" class="bs-label">Equipo</label>
                        <select id="equipo-tipo" name="tipo" x-model="equipo.tipo" class="form-select @if ($errors->equipo->has('tipo')) is-invalid @endif">
                            @foreach ($tipos as $clave => $nombres)
                                <option value="{{ $clave }}">{{ $nombres[0] }}</option>
                            @endforeach
                        </select>
                        @if ($errors->equipo->has('tipo'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('tipo') }}</div>
                        @endif
                    </div>
                    <div class="bs-campo bs-eq-cantidad">
                        <label for="equipo-cantidad" class="bs-label">Cantidad</label>
                        <input type="number" id="equipo-cantidad" name="cantidad" x-model="equipo.cantidad" min="1" max="9999" step="1" inputmode="numeric" required
                               class="form-control @if ($errors->equipo->has('cantidad')) is-invalid @endif">
                        @if ($errors->equipo->has('cantidad'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('cantidad') }}</div>
                        @endif
                    </div>
                    <div class="bs-campo bs-eq-descripcion">
                        <label for="equipo-descripcion" class="bs-label">Marca y modelo <span class="bs-opcional">opcional</span></label>
                        <input type="text" id="equipo-descripcion" name="descripcion" x-model="equipo.descripcion" x-ref="descripcion" maxlength="150" autocomplete="off"
                               class="form-control @if ($errors->equipo->has('descripcion')) is-invalid @endif">
                        @if ($errors->equipo->has('descripcion'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('descripcion') }}</div>
                        @endif
                    </div>
                    <div class="bs-campo bs-eq-notas">
                        <label for="equipo-notas" class="bs-label">Notas <span class="bs-opcional">opcional</span></label>
                        <input type="text" id="equipo-notas" name="notas" x-model="equipo.notas" maxlength="255" autocomplete="off"
                               class="form-control @if ($errors->equipo->has('notas')) is-invalid @endif">
                        @if ($errors->equipo->has('notas'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('notas') }}</div>
                        @endif
                    </div>
                    <div class="bs-campo bs-eq-ficha">
                        <label for="equipo-ficha" class="bs-label">Ficha técnica <span class="bs-opcional">opcional</span></label>
                        <input type="file" id="equipo-ficha" name="ficha" x-ref="ficha" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                               class="form-control @if ($errors->equipo->has('ficha')) is-invalid @endif">
                        @if ($errors->equipo->has('ficha'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('ficha') }}</div>
                        @endif
                        {{-- Editando un equipo que ya tiene ficha: subir otra la reemplaza --}}
                        <div class="bs-ficha-actual" x-show="equipo.id && equipo.ficha_nombre" x-cloak>
                            <span>Actual: <span x-text="equipo.ficha_nombre"></span></span>
                            <label class="bs-quitar-ficha"><input type="checkbox" name="quitar_ficha" value="1" x-model="equipo.quitar_ficha"> Quitarla</label>
                        </div>
                    </div>
                    <div class="bs-campo bs-eq-enlace">
                        <label for="equipo-enlace" class="bs-label">Link de compra <span class="bs-opcional">opcional</span></label>
                        <input type="text" id="equipo-enlace" name="enlace_compra" x-model="equipo.enlace_compra" inputmode="url" maxlength="500" autocomplete="off" spellcheck="false"
                               class="form-control @if ($errors->equipo->has('enlace_compra')) is-invalid @endif">
                        @if ($errors->equipo->has('enlace_compra'))
                            <div class="invalid-feedback">{{ $errors->equipo->first('enlace_compra') }}</div>
                        @endif
                    </div>
                    <div class="bs-eq-botones">
                        <button type="submit" class="btn btn-success" x-text="equipo.id ? 'Guardar' : 'Agregar equipo'">Agregar equipo</button>
                        <button type="button" class="btn btn-outline-secondary" x-show="equipo.id" x-cloak x-on:click="cancelarEquipo()">Cancelar</button>
                    </div>
                </form>

                @if ($base->equipos->isEmpty())
                    <p class="bs-sin-datos">Aún no hay equipos en esta estación.</p>
                @else
                    @foreach ($tipos as $clave => $nombres)
                        @continue(! $equiposPorTipo->has($clave))
                        @php($total = $equiposPorTipo[$clave]->sum('cantidad'))
                        <div class="bs-grupo">
                            <h3 class="bs-grupo-titulo">{{ $nombres[1] }} <span class="bs-grupo-total">{{ $total }} {{ $total === 1 ? 'pieza' : 'piezas' }}</span></h3>
                            <ul class="bs-equipos">
                                @foreach ($equiposPorTipo[$clave] as $e)
                                    <li class="bs-equipo" x-bind:class="{ editando: equipo.id === {{ $e->id }} }">
                                        <div class="bs-equipo-info">
                                            @if ($e->descripcion)
                                                <span class="bs-equipo-nombre">{{ $e->descripcion }}</span>
                                            @else
                                                <span class="bs-equipo-nombre vacio">Sin marca ni modelo</span>
                                            @endif
                                            @if ($e->notas)
                                                <span class="bs-equipo-notas">{{ $e->notas }}</span>
                                            @endif
                                            @if ($e->ficha_ruta || $e->enlace_compra)
                                                <span class="bs-equipo-enlaces">
                                                    @if ($e->ficha_ruta)
                                                        <a href="{{ route('tecnico.bases.equipos.ficha', [$base, $e]) }}" target="_blank" rel="noopener" title="{{ $e->ficha_nombre }}">Ficha técnica</a>
                                                    @endif
                                                    @if ($e->enlace_compra)
                                                        <a href="{{ $e->enlace_compra }}" target="_blank" rel="noopener noreferrer" title="{{ $e->enlace_compra }}">Dónde se compró{{ $e->sitioCompra() ? ' · ' . $e->sitioCompra() : '' }}</a>
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                        <span class="bs-equipo-cantidad">{{ $e->cantidad }} {{ $e->cantidad === 1 ? 'pza' : 'pzas' }}</span>
                                        <div class="bs-acciones">
                                            <button type="button" class="bs-boton-texto"
                                                    x-on:click="editarEquipo(@js($e->only(['id', 'tipo', 'descripcion', 'cantidad', 'notas', 'enlace_compra', 'ficha_nombre'])))">Editar</button>
                                            <button type="button" class="bs-boton-texto peligro"
                                                    x-on:click="eliminar(@js(route('tecnico.bases.equipos.destroy', [$base, $e])), '¿Quitar este equipo?', @js($nombres[0] . ($e->descripcion ? ' ' . $e->descripcion : '') . '.'), 'Sí, quitar')">Quitar</button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                @endif
            </section>

            {{-- ========== Fotos ========== --}}
            <section id="fotos" class="bs-seccion" aria-labelledby="fotos-titulo">
                <div class="bs-seccion-cabeza">
                    <h2 id="fotos-titulo">Fotos</h2>
                </div>

                @if ($errors->fotos->any())
                    <div class="bs-error" role="alert">{{ $errors->fotos->first() }}</div>
                @endif

                @foreach ($grupos as $clave => $nombre)
                    @php($fotos = $fotosPorGrupo->get($clave, collect()))
                    <div class="bs-fotos-grupo">
                        <div class="bs-fotos-cabeza">
                            <h3>{{ $nombre }}@if ($fotos->isNotEmpty())<span>{{ $fotos->count() }}</span>@endif</h3>
                            <form method="POST" action="{{ route('tecnico.bases.fotos.store', $base) }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="grupo" value="{{ $clave }}">
                                <label class="btn btn-outline-primary btn-sm bs-subir" x-bind:class="{ ocupado: subiendo }">
                                    <span x-text="subiendo === @js($clave) ? 'Subiendo…' : 'Subir fotos'">Subir fotos</span>
                                    <input type="file" name="fotos[]" accept="image/*" multiple x-bind:disabled="subiendo"
                                           x-on:change="subirFotos($el, @js($clave))" aria-label="Subir fotos de {{ $nombre }}">
                                </label>
                            </form>
                        </div>
                        @if ($fotos->isEmpty())
                            <p class="bs-sin-datos">Sin fotos.</p>
                        @else
                            <ul class="bs-fotos">
                                @foreach ($fotos as $foto)
                                    @php($url = route('tecnico.bases.fotos.ver', [$base, $foto]))
                                    <li class="bs-foto">
                                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Abrir foto {{ $loop->iteration }} de {{ $nombre }}">
                                            <img src="{{ $url }}" alt="{{ $nombre }} de {{ $base->nombre }}, foto {{ $loop->iteration }}" loading="lazy">
                                        </a>
                                        <button type="button" class="bs-foto-quitar" aria-label="Eliminar foto {{ $loop->iteration }} de {{ $nombre }}"
                                                x-on:click="eliminar(@js(route('tecnico.bases.fotos.destroy', [$base, $foto])), '¿Eliminar esta foto?', @js('Foto de ' . $nombre . '. Esto no se puede deshacer.'), 'Sí, eliminar')">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </section>

            <form method="POST" x-ref="formEliminar" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>

    <script>
        function baseVista(inicial) {
            // Fotos del celular: se reducen a 1600 px antes de subir (pesan ~300 KB en lugar de varios MB)
            const reducir = async (archivo) => {
                if (!/^image\/(jpeg|png|webp|heic|heif)$/.test(archivo.type) || !window.createImageBitmap) return archivo;
                try {
                    const imagen = await createImageBitmap(archivo);
                    const escala = Math.min(1, 1600 / Math.max(imagen.width, imagen.height));
                    if (escala === 1 && archivo.size < 800 * 1024 && archivo.type !== 'image/heic') return archivo;
                    const lienzo = document.createElement('canvas');
                    lienzo.width = Math.round(imagen.width * escala);
                    lienzo.height = Math.round(imagen.height * escala);
                    lienzo.getContext('2d').drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
                    const jpg = await new Promise((listo) => lienzo.toBlob(listo, 'image/jpeg', 0.82));
                    if (!jpg || (jpg.size >= archivo.size && archivo.type !== 'image/heic')) return archivo;
                    return new File([jpg], archivo.name.replace(/\.[^.]*$/, '') + '.jpg', { type: 'image/jpeg', lastModified: archivo.lastModified });
                } catch (e) {
                    return archivo; // si el navegador no la puede leer, se sube tal cual
                }
            };

            return {
                editandoBase: inicial.editandoBase,
                equipo: { ...inicial.equipo },
                subiendo: null,

                get urlEquipo() {
                    return this.equipo.id ? inicial.urlEquipos + '/' + this.equipo.id : inicial.urlEquipos;
                },
                editarEquipo(datos) {
                    this.$refs.ficha.value = '';
                    this.equipo = { ...datos, descripcion: datos.descripcion ?? '', notas: datos.notas ?? '', enlace_compra: datos.enlace_compra ?? '', quitar_ficha: false };
                    this.$nextTick(() => {
                        this.$refs.formEquipo.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                        this.$refs.descripcion.focus();
                    });
                },
                // Después de agregar uno, el siguiente suele ser del mismo tipo
                cancelarEquipo() {
                    this.$refs.ficha.value = '';
                    this.equipo = { id: null, tipo: this.equipo.tipo, descripcion: '', cantidad: 1, notas: '', enlace_compra: '', ficha_nombre: null, quitar_ficha: false };
                },
                async eliminar(url, titulo, texto, boton) {
                    const r = await Swal.fire({
                        icon: 'warning',
                        title: titulo,
                        text: texto,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: boton,
                        cancelButtonText: 'Cancelar',
                        focusCancel: true,
                    });
                    if (!r.isConfirmed) return;
                    const form = this.$refs.formEliminar;
                    form.action = url;
                    form.submit();
                },
                async subirFotos(input, grupo) {
                    if (!input.files.length) return;
                    this.subiendo = grupo;
                    const archivos = await Promise.all([...input.files].map(reducir));
                    try {
                        const lista = new DataTransfer();
                        archivos.forEach((a) => lista.items.add(a));
                        input.files = lista.files;
                    } catch (e) {
                        // sin DataTransfer se suben las originales
                    }
                    input.disabled = false; // un campo deshabilitado no se envía
                    input.form.submit();
                },
            };
        }
    </script>
</x-app-tecnico-layout>
