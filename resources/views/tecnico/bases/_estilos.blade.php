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
    #bases-view .bs-vacio { max-width: 32rem; padding: 2rem 1rem; text-align: center; color: #4b5563; background: #fff; border: 1px dashed #d1d5db; border-radius: 0.75rem; }
    #bases-view .bs-vacio p { margin: 0; }
    #bases-view .bs-vacio p + p { margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280; }

    /* Secciones de la base */
    #bases-view .bs-seccion { margin-bottom: 1.25rem; padding: 1rem; background: #fff; border: 1px solid #e5e7eb; border-radius: 0.75rem; scroll-margin-top: 1rem; }
    #bases-view .bs-seccion-cabeza { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem 1rem; margin-bottom: 0.75rem; }
    #bases-view .bs-seccion-titulos { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.125rem 0.75rem; min-width: 0; }
    #bases-view .bs-seccion-cabeza > .btn { flex: none; }
    #bases-view .bs-seccion h2 { margin: 0; font-size: 1.125rem; font-weight: 600; }
    #bases-view .bs-seccion-resumen { font-size: 0.875rem; color: #6b7280; }

    /* Equipos */
    /* Modal para agregar o editar un equipo */
    #bases-view .bs-modal { width: min(34rem, calc(100% - 2rem)); max-width: none; max-height: calc(100dvh - 2rem); padding: 0; border: 0; border-radius: 0.75rem; background: #fff; color: #111827; box-shadow: 0 20px 45px -12px rgba(0, 0, 0, .3); overflow: hidden; }
    #bases-view .bs-modal[open] { display: flex; }
    #bases-view .bs-modal::backdrop { background: rgba(17, 24, 39, .45); }
    @media (prefers-reduced-motion: no-preference) {
        #bases-view .bs-modal[open] { animation: bs-modal-entra .16s ease-out; }
        @keyframes bs-modal-entra { from { opacity: 0; transform: translateY(0.5rem); } }
    }
    #bases-view .bs-form-equipo { display: flex; flex-direction: column; width: 100%; min-height: 0; }
    #bases-view .bs-modal-cabeza { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.875rem 1.25rem; border-bottom: 1px solid #f3f4f6; }
    #bases-view .bs-modal-cabeza h2 { margin: 0; font-size: 1.0625rem; font-weight: 600; }
    #bases-view .bs-modal-cerrar { display: flex; flex: none; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; margin: -0.375rem -0.5rem -0.375rem 0; padding: 0; border: 0; border-radius: 0.375rem; background: none; color: #6b7280; }
    #bases-view .bs-modal-cerrar:hover { background: #f3f4f6; color: #111827; }
    #bases-view .bs-modal-cerrar:focus-visible { outline: 2px solid #2563eb; outline-offset: 0; }
    #bases-view .bs-modal-cerrar svg { width: 1.25rem; height: 1.25rem; }
    #bases-view .bs-modal-cuerpo { display: grid; gap: 0.875rem 0.75rem; padding: 1rem 1.25rem 1.25rem; overflow-y: auto; overscroll-behavior: contain;
                                   grid-template-columns: minmax(0, 1fr) 6rem;
                                   grid-template-areas: "tipo cantidad" "descripcion descripcion" "notas notas" "foto foto" "ficha ficha" "enlace enlace"; }
    #bases-view .bs-modal-pie { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 0.75rem 1.25rem; border-top: 1px solid #f3f4f6; background: #f9fafb; }
    #bases-view .bs-eq-tipo { grid-area: tipo; }
    #bases-view .bs-eq-cantidad { grid-area: cantidad; }
    #bases-view .bs-eq-descripcion { grid-area: descripcion; }
    #bases-view .bs-eq-notas { grid-area: notas; }
    #bases-view .bs-eq-ficha { grid-area: ficha; }
    #bases-view .bs-eq-enlace { grid-area: enlace; }
    #bases-view .bs-eq-foto { grid-area: foto; }
    #bases-view .bs-foto-campo { display: flex; flex-wrap: wrap; align-items: center; gap: 0.25rem 0.75rem; }
    #bases-view .bs-foto-elegir { position: relative; display: flex; flex: 0 1 auto; align-items: center; gap: 0.5rem; min-width: 0; height: calc(1.5em + 0.75rem + 2px); margin: 0; padding: 0 0.75rem 0 0.3125rem; border: 1px solid #dee2e6; border-radius: 0.375rem; background: #fff; color: #374151; cursor: pointer; white-space: nowrap; }
    #bases-view .bs-foto-elegir:hover { border-color: #9ca3af; }
    #bases-view .bs-foto-elegir:has(input:focus-visible) { border-color: #86b7fe; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, .25); }
    #bases-view .bs-foto-elegir.is-invalid { border-color: #dc3545; }
    #bases-view .bs-foto-elegir.ocupado { pointer-events: none; opacity: .65; }
    #bases-view .bs-foto-elegir svg { flex: none; width: 1.25rem; height: 1.25rem; margin-left: 0.375rem; color: #9ca3af; }
    #bases-view .bs-foto-elegir img { flex: none; width: 1.75rem; height: 1.75rem; border-radius: 0.25rem; object-fit: cover; }
    #bases-view .bs-foto-elegir span { overflow: hidden; text-overflow: ellipsis; }
    #bases-view .bs-foto-elegir input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    #bases-view .bs-ficha-actual { display: flex; flex-wrap: wrap; gap: 0.25rem 0.75rem; margin-top: 0.375rem; font-size: 0.8125rem; color: #4b5563; overflow-wrap: anywhere; }
    #bases-view .bs-quitar-ficha { display: inline-flex; align-items: center; gap: 0.25rem; color: #b91c1c; cursor: pointer; }
    #bases-view .bs-grupo { margin-top: 0.5rem; }
    #bases-view .bs-grupo + .bs-grupo { margin-top: 1.25rem; }
    #bases-view .bs-grupo-titulo { display: flex; align-items: baseline; gap: 0.5rem; margin: 0 0 0.25rem; font-size: 0.75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #6b7280; }
    #bases-view .bs-grupo-total { font-weight: 500; color: #9ca3af; text-transform: none; letter-spacing: 0; }
    /* Renglones alternados (gris, blanco, gris…) dentro de un recuadro por grupo */
    #bases-view .bs-equipos { margin: 0; padding: 0; list-style: none; border: 1px solid #e5e7eb; border-radius: 0.5rem; overflow: hidden; }
    /* Cada equipo: foto · nombre y detalles · cantidad · acciones */
    #bases-view .bs-equipo { display: grid; align-items: center; column-gap: 0.75rem; padding: 0.625rem 0.75rem;
                             grid-template-columns: 2.75rem minmax(0, 1fr) auto; grid-template-areas: "foto info cantidad" "foto acciones acciones"; }
    #bases-view .bs-equipo:nth-child(odd) { background: #f4f5f7; }
    #bases-view .bs-equipo + .bs-equipo { border-top: 1px solid #eceef1; }
    #bases-view .bs-equipo:hover { background: #eceff3; }
    #bases-view .bs-equipo.sin-foto { grid-template-columns: minmax(0, 1fr) auto; grid-template-areas: "info cantidad" "acciones acciones"; }
    #bases-view .bs-equipo-foto { grid-area: foto; align-self: start; display: block; width: 2.75rem; height: 2.75rem; overflow: hidden; border-radius: 0.375rem; background: #f3f4f6; }
    #bases-view .bs-equipo-foto img { display: block; width: 100%; height: 100%; object-fit: cover; }
    #bases-view .bs-equipo-foto:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    #bases-view .bs-equipo-info { grid-area: info; min-width: 0; }
    #bases-view .bs-equipo-nombre { display: block; font-size: 0.9375rem; font-weight: 500; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-nombre.vacio { font-weight: 400; color: #9ca3af; font-style: italic; }
    #bases-view .bs-equipo-notas { display: block; font-size: 0.8125rem; color: #6b7280; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-enlaces { display: flex; flex-wrap: wrap; gap: 0.125rem 1rem; margin-top: 0.125rem; font-size: 0.8125rem; }
    #bases-view .bs-equipo-enlaces a { display: inline-flex; align-items: center; gap: 0.25rem; color: #2563eb; text-decoration: none; overflow-wrap: anywhere; }
    #bases-view .bs-equipo-enlaces a:hover { text-decoration: underline; }
    #bases-view .bs-equipo-enlaces svg { flex: none; width: 0.875rem; height: 0.875rem; }
    #bases-view .bs-equipo-cantidad { grid-area: cantidad; align-self: start; font-size: 0.875rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; text-align: right; }
    #bases-view .bs-acciones { grid-area: acciones; display: flex; gap: 0.25rem; margin-left: -0.5rem; }
    @media (min-width: 640px) {
        #bases-view .bs-equipo { grid-template-columns: 2.75rem minmax(0, 1fr) 4.5rem auto; grid-template-areas: "foto info cantidad acciones"; }
        #bases-view .bs-equipo.sin-foto { grid-template-columns: minmax(0, 1fr) 4.5rem auto; grid-template-areas: "info cantidad acciones"; }
        #bases-view .bs-equipo-foto, #bases-view .bs-equipo-cantidad { align-self: center; }
        #bases-view .bs-acciones { margin-left: 0; }
    }
    #bases-view .bs-boton-texto { min-height: 2.25rem; padding: 0.25rem 0.5rem; border: 0; border-radius: 0.375rem; background: none; font-size: 0.8125rem; color: #2563eb; }
    #bases-view .bs-boton-texto:hover { background: #eff6ff; }
    #bases-view .bs-boton-texto.peligro { color: #b91c1c; }
    #bases-view .bs-boton-texto.peligro:hover { background: #fef2f2; }
    #bases-view .bs-sin-datos { margin: 0; font-size: 0.875rem; color: #6b7280; }

    @media (max-width: 639.98px) {
        #bases-view .bs-encabezado > .btn, #bases-view .bs-botones, #bases-view .bs-botones .btn { width: 100%; }
        #bases-view .bs-botones .btn { flex: 1; width: auto; }
        #bases-view .bs-modal-pie .btn { flex: 1; }
    }
</style>
