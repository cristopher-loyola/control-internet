<style>
    #bases-view { color: #111827; }
    #bases-view .bs-encabezado { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 0.75rem 1rem; margin-bottom: 1.25rem; }
    #bases-view .bs-titulo { margin: 0; font-size: 1.5rem; font-weight: 600; line-height: 1.25; overflow-wrap: anywhere; }
    #bases-view .bs-sub { margin: 0.25rem 0 0; font-size: 0.875rem; color: #6b7280; }
    #bases-view .bs-sub a { color: #2563eb; }
    #bases-view .bs-botones { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    #bases-view .bs-volver { display: inline-flex; align-items: center; gap: 0.25rem; margin-bottom: 0.75rem; font-size: 0.875rem; color: #4b5563; text-decoration: none; }
    #bases-view .bs-volver:hover { color: #111827; text-decoration: underline; }
    #bases-view .bs-aviso { max-width: 48rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.875rem; }
    #bases-view .bs-error { margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.875rem; }
    #bases-view .bs-tarjeta { margin-bottom: 1.25rem; padding: 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; }
    #bases-view .bs-notas { margin: 0.5rem 0 0; max-width: 48rem; font-size: 0.875rem; color: #374151; white-space: pre-line; }

    /* Campos */
    #bases-view .bs-campos-base { display: grid; gap: 1rem; }
    #bases-view .bs-campo { min-width: 0; }
    #bases-view .bs-label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #374151; }
    #bases-view .bs-opcional { margin-left: 0.25rem; font-size: 0.75rem; font-weight: 400; color: #9ca3af; }
    #bases-view .bs-ayuda { margin: 0.375rem 0 0; font-size: 0.8125rem; color: #6b7280; }
    #bases-view .bs-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.875rem; }
    #bases-view .bs-acciones-form { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 1rem; }
    @media (min-width: 768px) {
        #bases-view .bs-campos-base { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        #bases-view .bs-campo-ancho { grid-column: 1 / -1; }
    }

    /* Lista de bases */
    #bases-view .bs-lista { display: grid; gap: 0.75rem; margin: 0; padding: 0; list-style: none; }
    @media (min-width: 640px) { #bases-view .bs-lista { grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); } }
    #bases-view .bs-base { display: flex; flex-direction: column; gap: 0.25rem; height: 100%; padding: 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; color: inherit; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    #bases-view .bs-base:hover { border-color: #9ca3af; box-shadow: 0 1px 3px rgba(0, 0, 0, .08); }
    #bases-view .bs-base:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    #bases-view .bs-base-nombre { font-size: 1rem; font-weight: 600; overflow-wrap: anywhere; }
    #bases-view .bs-base-resumen { font-size: 0.875rem; color: #374151; }
    #bases-view .bs-base-fotos { margin-top: auto; padding-top: 0.25rem; font-size: 0.8125rem; color: #6b7280; }
    #bases-view .bs-vacio { max-width: 32rem; padding: 2rem 1rem; text-align: center; color: #4b5563; background: #fff; border: 1px dashed #d1d5db; border-radius: 0.75rem; }
    #bases-view .bs-vacio p { margin: 0; }
    #bases-view .bs-vacio p + p { margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280; }

    /* Secciones de la base */
    #bases-view .bs-seccion { margin-bottom: 1.25rem; padding: 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; scroll-margin-top: 1rem; }
    #bases-view .bs-seccion-cabeza { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0.25rem 1rem; margin-bottom: 0.75rem; }
    #bases-view .bs-seccion h2 { margin: 0; font-size: 1.125rem; font-weight: 600; }
    #bases-view .bs-seccion-resumen { font-size: 0.875rem; color: #6b7280; }

    /* Equipos */
    #bases-view .bs-form-equipo { display: grid; gap: 0.75rem; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #f3f4f6;
                                  grid-template-columns: minmax(0, 1fr) 6rem;
                                  grid-template-areas: "editando editando" "tipo cantidad" "descripcion descripcion" "notas notas" "ficha ficha" "enlace enlace" "botones botones"; }
    #bases-view .bs-eq-editando { grid-area: editando; margin: 0; font-size: 0.8125rem; font-weight: 500; color: #b45309; }
    #bases-view .bs-eq-tipo { grid-area: tipo; }
    #bases-view .bs-eq-cantidad { grid-area: cantidad; }
    #bases-view .bs-eq-descripcion { grid-area: descripcion; }
    #bases-view .bs-eq-notas { grid-area: notas; }
    #bases-view .bs-eq-ficha { grid-area: ficha; }
    #bases-view .bs-eq-enlace { grid-area: enlace; }
    #bases-view .bs-ficha-actual { display: flex; flex-wrap: wrap; gap: 0.25rem 0.75rem; margin-top: 0.375rem; font-size: 0.8125rem; color: #4b5563; overflow-wrap: anywhere; }
    #bases-view .bs-quitar-ficha { display: inline-flex; align-items: center; gap: 0.25rem; color: #b91c1c; cursor: pointer; }
    #bases-view .bs-eq-botones { grid-area: botones; display: flex; gap: 0.5rem; align-items: flex-end; }
    @media (min-width: 992px) {
        #bases-view .bs-form-equipo { grid-template-columns: 11rem minmax(0, 1.3fr) 6rem minmax(0, 1fr) auto; align-items: start;
                                      grid-template-areas: "editando editando editando editando editando" "tipo descripcion cantidad notas notas" "ficha ficha enlace enlace botones"; }
        #bases-view .bs-eq-botones { padding-top: 1.75rem; }
    }
    #bases-view .bs-grupo + .bs-grupo { margin-top: 1rem; }
    #bases-view .bs-grupo-titulo { display: flex; align-items: baseline; gap: 0.5rem; margin: 0 0 0.25rem; font-size: 0.8125rem; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; color: #6b7280; }
    #bases-view .bs-grupo-total { font-weight: 500; color: #9ca3af; text-transform: none; letter-spacing: 0; }
    #bases-view .bs-equipos { margin: 0; padding: 0; list-style: none; }
    #bases-view .bs-equipo { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; border-top: 1px solid #f3f4f6; }
    #bases-view .bs-equipo.editando { background: #fffbeb; margin: 0 -0.5rem; padding-left: 0.5rem; padding-right: 0.5rem; border-radius: 0.375rem; }
    #bases-view .bs-equipo-info { flex: 1; min-width: 0; }
    #bases-view .bs-equipo-nombre { display: block; font-size: 0.9375rem; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-nombre.vacio { color: #9ca3af; font-style: italic; }
    #bases-view .bs-equipo-notas { display: block; font-size: 0.8125rem; color: #6b7280; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-enlaces { display: flex; flex-wrap: wrap; gap: 0.125rem 1rem; margin-top: 0.125rem; font-size: 0.8125rem; }
    #bases-view .bs-equipo-enlaces a { color: #2563eb; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-cantidad { flex: none; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    #bases-view .bs-acciones { display: flex; flex: none; gap: 0.25rem; }
    #bases-view .bs-boton-texto { min-height: 2.25rem; padding: 0.25rem 0.5rem; border: 0; border-radius: 0.375rem; background: none; font-size: 0.8125rem; color: #2563eb; }
    #bases-view .bs-boton-texto:hover { background: #eff6ff; }
    #bases-view .bs-boton-texto.peligro { color: #b91c1c; }
    #bases-view .bs-boton-texto.peligro:hover { background: #fef2f2; }
    #bases-view .bs-sin-datos { margin: 0; font-size: 0.875rem; color: #6b7280; }

    /* Fotos */
    #bases-view .bs-fotos-grupo + .bs-fotos-grupo { margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #f3f4f6; }
    #bases-view .bs-fotos-cabeza { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.5rem; }
    #bases-view .bs-fotos-cabeza h3 { margin: 0; font-size: 0.9375rem; font-weight: 600; }
    #bases-view .bs-fotos-cabeza h3 span { margin-left: 0.25rem; font-weight: 400; color: #9ca3af; }
    #bases-view .bs-subir { position: relative; cursor: pointer; }
    #bases-view .bs-subir input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    #bases-view .bs-subir:has(input:focus-visible) { outline: 2px solid #2563eb; outline-offset: 2px; }
    #bases-view .bs-subir.ocupado { pointer-events: none; opacity: .65; }
    #bases-view .bs-fotos { display: grid; grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr)); gap: 0.5rem; margin: 0; padding: 0; list-style: none; }
    #bases-view .bs-foto { position: relative; aspect-ratio: 1; overflow: hidden; border-radius: 0.5rem; background: #f3f4f6; }
    #bases-view .bs-foto a { display: block; width: 100%; height: 100%; }
    #bases-view .bs-foto img { display: block; width: 100%; height: 100%; object-fit: cover; }
    #bases-view .bs-foto a:focus-visible { outline: 2px solid #2563eb; outline-offset: -2px; }
    #bases-view .bs-foto-quitar { position: absolute; top: 0.25rem; right: 0.25rem; display: flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; padding: 0; border: 0; border-radius: 9999px; background: rgba(255, 255, 255, .92); color: #b91c1c; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); }
    #bases-view .bs-foto-quitar:hover { background: #fff; }
    #bases-view .bs-foto-quitar svg { width: 1rem; height: 1rem; }

    @media (max-width: 639.98px) {
        #bases-view .bs-encabezado > .btn, #bases-view .bs-botones, #bases-view .bs-botones .btn { width: 100%; }
        #bases-view .bs-botones .btn { flex: 1; width: auto; }
        #bases-view .bs-eq-botones .btn { flex: 1; }
    }
</style>
