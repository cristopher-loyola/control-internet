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
            'quitar_foto' => $hayErrorEquipo && old('quitar_foto'),
        ];
        // Al volver con error editando: la ficha y la foto que ya tenía ese equipo
        $editado = $equipoInicial['id'] ? $base->equipos->firstWhere('id', $equipoInicial['id']) : null;
        $equipoInicial['ficha_nombre'] = $editado?->ficha_nombre;
        $equipoInicial['foto_url'] = $editado?->foto_ruta ? route('tecnico.bases.equipos.foto', [$base, $editado]) . '?v=' . $editado->updated_at?->timestamp : null;
        $equiposPorTipo = $base->equipos->groupBy('tipo');
        $resumen = $base->resumenEquipos();
    @endphp

    <div class="py-5 sm:py-8" id="bases-view"
         x-data="baseVista(@js([
             'editandoBase' => $errors->base->any(),
             'abrirEquipo' => $hayErrorEquipo,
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
                            x-on:click="eliminar(@js(route('tecnico.bases.destroy', $base)), @js('¿Eliminar la estación ' . $base->nombre . '?'), 'Se borran también sus equipos, con sus fotos y fichas. Esto no se puede deshacer.', 'Sí, eliminar estación')">Eliminar estación</button>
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
                    <div class="bs-seccion-titulos">
                        <h2 id="equipos-titulo">Equipos</h2>
                        @if ($resumen)
                            <span class="bs-seccion-resumen">{{ $resumen }}</span>
                        @endif
                    </div>
                    <button type="button" class="btn btn-success btn-sm" x-on:click="nuevoEquipo()">Agregar equipo</button>
                </div>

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
                                    @php($nombreEquipo = $nombres[0] . ($e->descripcion ? ' ' . $e->descripcion : ''))
                                    @php($fotoUrl = $e->foto_ruta ? route('tecnico.bases.equipos.foto', [$base, $e]) . '?v=' . $e->updated_at?->timestamp : null)
                                    <li @class(['bs-equipo', 'sin-foto' => ! $fotoUrl])>
                                        @if ($fotoUrl)
                                            <a href="{{ $fotoUrl }}" class="bs-equipo-foto" target="_blank" rel="noopener" aria-label="Ver foto de {{ $nombreEquipo }}">
                                                <img src="{{ $fotoUrl }}" alt="" loading="lazy">
                                            </a>
                                        @endif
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
                                                        <a href="{{ route('tecnico.bases.equipos.ficha', [$base, $e]) }}" target="_blank" rel="noopener" title="{{ $e->ficha_nombre }}">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>Ficha técnica</a>
                                                    @endif
                                                    @if ($e->enlace_compra)
                                                        <a href="{{ $e->enlace_compra }}" target="_blank" rel="noopener noreferrer" title="{{ $e->enlace_compra }}">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>Dónde se compró{{ $e->sitioCompra() ? ' · ' . $e->sitioCompra() : '' }}</a>
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                        <span class="bs-equipo-cantidad">{{ $e->cantidad }} {{ $e->cantidad === 1 ? 'pza' : 'pzas' }}</span>
                                        <div class="bs-acciones">
                                            <button type="button" class="bs-boton-texto"
                                                    x-on:click="editarEquipo(@js($e->only(['id', 'tipo', 'descripcion', 'cantidad', 'notas', 'enlace_compra', 'ficha_nombre']) + ['foto_url' => $fotoUrl]))">Editar</button>
                                            <button type="button" class="bs-boton-texto peligro"
                                                    x-on:click="eliminar(@js(route('tecnico.bases.equipos.destroy', [$base, $e])), '¿Quitar este equipo?', @js($nombreEquipo . '.'), 'Sí, quitar')">Quitar</button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                @endif
            </section>

            {{-- Agregar o editar un equipo: modal (Esc, Cancelar o la X lo cierran) --}}
            <dialog class="bs-modal" x-ref="modalEquipo" x-on:close="vaciarEquipo()" aria-labelledby="modal-equipo-titulo">
                <form method="POST" enctype="multipart/form-data" class="bs-form-equipo" x-ref="formEquipo" x-bind:action="urlEquipo" action="{{ route('tecnico.bases.equipos.store', $base) }}">
                    @csrf
                    <template x-if="equipo.id">
                        <div style="display: contents">
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="equipo_id" x-bind:value="equipo.id">
                        </div>
                    </template>
                    <div class="bs-modal-cabeza">
                        <h2 id="modal-equipo-titulo" x-text="equipo.id ? 'Editar equipo' : 'Agregar equipo'">Agregar equipo</h2>
                        <button type="button" class="bs-modal-cerrar" aria-label="Cerrar" x-on:click="cerrarModal()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="bs-modal-cuerpo">
                        <div class="bs-campo bs-eq-tipo">
                            <label for="equipo-tipo" class="bs-label">Equipo</label>
                            <select id="equipo-tipo" name="tipo" x-model="equipo.tipo" x-ref="tipo" class="form-select @if ($errors->equipo->has('tipo')) is-invalid @endif">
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
                        <div class="bs-campo bs-eq-foto">
                            <label for="equipo-foto" class="bs-label">Foto <span class="bs-opcional">opcional</span></label>
                            <div class="bs-foto-campo">
                                <label class="bs-foto-elegir" x-bind:class="{ ocupado: procesandoFoto, 'is-invalid': @js($errors->equipo->has('foto')) }">
                                    <template x-if="fotoMostrada"><img x-bind:src="fotoMostrada" alt=""></template>
                                    <svg x-show="!fotoMostrada" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span x-text="procesandoFoto ? 'Preparando…' : (fotoMostrada ? 'Cambiar foto' : 'Elegir foto')">Elegir foto</span>
                                    <input type="file" id="equipo-foto" name="foto" accept="image/*" x-ref="foto" x-on:change="prepararFoto($el)">
                                </label>
                                {{-- Editando un equipo que ya tiene foto --}}
                                <label class="bs-quitar-ficha" x-show="equipo.id && equipo.foto_url && !vistaFoto" x-cloak><input type="checkbox" name="quitar_foto" value="1" x-model="equipo.quitar_foto"> Quitarla</label>
                            </div>
                            @if ($errors->equipo->has('foto'))
                                <div class="invalid-feedback d-block">{{ $errors->equipo->first('foto') }}</div>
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
                    </div>
                    <div class="bs-modal-pie">
                        <button type="button" class="btn btn-outline-secondary" x-on:click="cerrarModal()">Cancelar</button>
                        <button type="submit" class="btn btn-success" x-bind:disabled="procesandoFoto" x-text="equipo.id ? 'Guardar cambios' : 'Agregar equipo'">Agregar equipo</button>
                    </div>
                </form>
            </dialog>

            <form method="POST" x-ref="formEliminar" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>

    <script>
        function baseVista(inicial) {
            // Foto del celular: se reduce a 1600 px antes de subir (pesa ~300 KB en lugar de varios MB)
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
                vistaFoto: null, // foto nueva elegida (vista previa)
                procesandoFoto: false,

                get urlEquipo() {
                    return this.equipo.id ? inicial.urlEquipos + '/' + this.equipo.id : inicial.urlEquipos;
                },
                get fotoMostrada() {
                    return this.vistaFoto || (this.equipo.quitar_foto ? null : this.equipo.foto_url);
                },
                limpiarArchivos() {
                    this.$refs.ficha.value = '';
                    this.$refs.foto.value = '';
                    if (this.vistaFoto) URL.revokeObjectURL(this.vistaFoto);
                    this.vistaFoto = null;
                },
                // Si se guardó con algún error, el modal se vuelve a abrir con lo que se había escrito
                init() {
                    if (inicial.abrirEquipo) this.abrirModal(this.equipo.id ? this.$refs.descripcion : this.$refs.tipo);
                },
                nuevoEquipo() {
                    this.vaciarEquipo();
                    this.abrirModal(this.$refs.tipo);
                },
                editarEquipo(datos) {
                    this.limpiarArchivos();
                    this.equipo = { ...datos, descripcion: datos.descripcion ?? '', notas: datos.notas ?? '', enlace_compra: datos.enlace_compra ?? '', quitar_ficha: false, quitar_foto: false };
                    this.abrirModal(this.$refs.descripcion);
                },
                abrirModal(campo) {
                    const modal = this.$refs.modalEquipo;
                    if (!modal.open) modal.showModal();
                    this.$nextTick(() => campo.focus());
                },
                cerrarModal() {
                    this.$refs.modalEquipo.close(); // al cerrarse se vacía (evento close)
                },
                // Después de agregar uno, el siguiente suele ser del mismo tipo
                vaciarEquipo() {
                    this.limpiarArchivos();
                    this.equipo = { id: null, tipo: this.equipo.tipo, descripcion: '', cantidad: 1, notas: '', enlace_compra: '', ficha_nombre: null, quitar_ficha: false, foto_url: null, quitar_foto: false };
                },
                // La foto del celular se reduce aquí mismo; el botón de guardar espera a que termine
                async prepararFoto(input) {
                    if (this.vistaFoto) URL.revokeObjectURL(this.vistaFoto);
                    this.vistaFoto = null;
                    const archivo = input.files[0];
                    if (!archivo) return;
                    this.procesandoFoto = true;
                    const reducida = await reducir(archivo);
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(reducida);
                        input.files = dt.files;
                    } catch (e) {
                        // sin DataTransfer se sube la original
                    }
                    this.vistaFoto = URL.createObjectURL(input.files[0]);
                    this.equipo.quitar_foto = false;
                    this.procesandoFoto = false;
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
            };
        }
    </script>
</x-app-tecnico-layout>
