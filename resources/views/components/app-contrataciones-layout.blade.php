@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title && $title !== 'Contrataciones' ? $title . ' · Contrataciones' : 'Contrataciones' }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/clogo2.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- Las vistas de Contrataciones usan botones y utilidades de Bootstrap --}}
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        {{-- Menú plegado o no: se recuerda en este navegador y se aplica antes de pintar la página --}}
        <script>
            try { if (localStorage.getItem('cs-menu-colapsado') === '1') document.documentElement.classList.add('cs-colapsado'); } catch (e) {}
        </script>
        <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            [x-cloak]{display:none!important}
            html { color-scheme: light; }

            /* ===== Menú lateral de Contrataciones =====
               Paleta: #FFFFFF, #E6E6E6, #151615 (tinta), #AEDCA7 (verde claro), #51C547 (verde).
               Medidas en CSS propio y no con clases p-*, px-*, gap-*: Bootstrap las define con
               !important y otros valores, y pisan a Tailwind. */
            .cs { --cs-blanco: #FFFFFF; --cs-gris: #E6E6E6; --cs-tinta: #151615; --cs-verde-claro: #AEDCA7; --cs-verde: #51C547;
                  --cs-fondo: #F3F3F3; --cs-tenue: rgba(21, 22, 21, .58); }
            .cs-body { background: var(--cs-fondo); color: var(--cs-tinta); }
            .cs a { text-decoration: none !important; }

            .cs-sb { background: var(--cs-fondo); color: var(--cs-tinta); }
            .cs-marca { display: flex; align-items: center; gap: .625rem; padding: 1.25rem 1rem 1rem; }
            /* Logo chico en una caja blanca con borde fino: el logo es muy detallado y así no le gana al menú.
               Fondo blanco (no tinta) para que se vean sus franjas negras. */
            .cs-logo-caja { width: 2rem; height: 2rem; flex-shrink: 0; display: flex; align-items: center; justify-content: center;
                            border: 1px solid var(--cs-gris); border-radius: .5rem; background: var(--cs-blanco); }
            .cs-logo { width: 1.25rem; height: 1.25rem; display: block; object-fit: contain; }
            .cs-marca-texto { min-width: 0; flex: 1; line-height: 1.25; }
            .cs-marca-nombre { font-weight: 600; font-size: .875rem; letter-spacing: -.005em; }

            .cs-nav { flex: 1; display: flex; flex-direction: column; gap: .125rem; padding: .5rem .75rem; overflow-y: auto; }
            .cs-pie { display: flex; flex-direction: column; gap: .125rem; margin: 0 .75rem; padding: .75rem 0 1rem; border-top: 1px solid var(--cs-gris); }
            .cs-item { display: flex; align-items: center; gap: .75rem; width: 100%; height: 2.5rem; padding: 0 .75rem; border: 0; border-radius: .625rem;
                       background: transparent; color: var(--cs-tinta); font-size: .875rem; font-weight: 500; text-align: left; white-space: nowrap;
                       cursor: pointer; transition: background-color .15s; }
            .cs-item svg { width: 1.125rem; height: 1.125rem; flex-shrink: 0; color: var(--cs-tenue); }
            .cs-item:hover { background: var(--cs-gris); }
            .cs-item.is-active { background: var(--cs-verde-claro); font-weight: 600; }
            .cs-item.is-active svg { color: var(--cs-tinta); }
            .cs-item:focus-visible, .cs-icono-btn:focus-visible { outline: 2px solid var(--cs-tinta); outline-offset: 2px; }

            .cs-icono-btn { display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border: 0;
                            border-radius: .5rem; background: transparent; color: var(--cs-tinta); }
            .cs-icono-btn:hover { background: var(--cs-gris); }
            .cs-icono-btn svg { width: 1.25rem; height: 1.25rem; }

            /* Contenido: panel blanco con borde, como en el diseño */
            .cs-panel { background: var(--cs-blanco); min-height: 100vh; }
            .cs-encabezado { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--cs-gris); }
            /* Las vistas mandan el título con text-white (era para la barra de color): aquí va en tinta */
            .cs-encabezado h1, .cs-encabezado h2 { margin: 0; color: var(--cs-tinta) !important; font-size: 1.125rem; font-weight: 600; }
            .cs-barra-movil { background: var(--cs-blanco); border-bottom: 1px solid var(--cs-gris); }

            /* Celular: encabezado más compacto y campos a 16 px para que el iPhone no haga zoom al escribir */
            @media (max-width: 767.98px) {
                .cs-encabezado { padding: 1rem; }
                .cs-panel input:not([type=checkbox]):not([type=radio]), .cs-panel select, .cs-panel textarea { font-size: 16px !important; }
            }

            @media (min-width: 768px) {
                .cs-marca .cs-cerrar { display: none; }
                .cs-panel { min-height: calc(100vh - 1rem); margin: .5rem .5rem .5rem 0; border: 1px solid var(--cs-gris); border-radius: 1rem; overflow: hidden; }
            }

            /* ===== Menú plegable (escritorio) =====
               Plegado queda una barra de 4rem solo con íconos; los íconos no se mueven y los textos se
               desvanecen mientras el ancho cambia. La clase va en <html> (la pone un script en <head>)
               para que al cargar la página no se vea el menú abrirse y cerrarse. */
            .cs-sb { transition: transform .2s ease-out, visibility .2s, width .22s cubic-bezier(.2, 0, 0, 1); }
            .cs-marca, .cs-item { overflow: hidden; }
            .cs-nav { overflow-x: hidden; }
            .cs-item span, .cs-marca-texto { transition: opacity .15s ease; }
            .cs-alternar { display: none; }
            .cs-alternar svg { transition: transform .22s cubic-bezier(.2, 0, 0, 1); }
            @media (min-width: 768px) {
                .cs-alternar { display: flex; }
                html.cs-colapsado .cs-sb { width: 4rem; }
                html.cs-colapsado .cs-item span, html.cs-colapsado .cs-marca-texto { opacity: 0; pointer-events: none; }
                html.cs-colapsado .cs-alternar svg { transform: scaleX(-1); }
            }
            @media (prefers-reduced-motion: reduce) { .cs-sb, .cs-sb * { transition: none !important; } }
        </style>
    </head>
    @php
        $menu = [
            // Sin Dashboard: /contrataciones manda a Clientes
            [
                'ruta' => 'contrataciones.clientes.index',
                'activo' => 'contrataciones.clientes.*',
                'texto' => 'Clientes',
                'icono' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
            [
                'ruta' => 'contrataciones.contratos.index',
                'activo' => 'contrataciones.contratos.*',
                'texto' => 'Contratos',
                'icono' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ],
        ];
        $iconoPerfil = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
        $iconoSalir = 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1';
        $iconoPlegar = 'M11 19l-7-7 7-7m8 14l-7-7 7-7';
    @endphp
    <body class="cs cs-body font-sans antialiased"
          x-data="{
              sidebarOpen: false,
              colapsado: document.documentElement.classList.contains('cs-colapsado'),
              alternarMenu() {
                  this.colapsado = !this.colapsado;
                  document.documentElement.classList.toggle('cs-colapsado', this.colapsado);
                  try { localStorage.setItem('cs-menu-colapsado', this.colapsado ? '1' : '0'); } catch (e) {}
              }
          }"
          x-on:keydown.escape.window="sidebarOpen = false">

        {{-- Barra superior: solo celular --}}
        <header class="cs-barra-movil sticky top-0 z-50 md:hidden">
            <div class="flex items-center gap-2" style="padding: .5rem .75rem;">
                <button type="button" x-on:click="sidebarOpen = true" class="cs-icono-btn" aria-label="Abrir menú">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <span class="cs-logo-caja"><img src="{{ asset('images/Clogo-login.png') }}" class="cs-logo" alt="Control Internet"></span>
                <span class="cs-marca-nombre">Contrataciones</span>
            </div>
        </header>

        {{-- Fondo detrás del menú en celular: tocarlo cierra el menú --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity
             x-on:click="sidebarOpen = false"
             class="fixed inset-0 z-[55] bg-black/50 md:hidden" aria-hidden="true"></div>

        <div class="flex min-h-screen">

            {{-- Menú lateral: cajón en celular, fijo en escritorio.
                 Se usa [visibility:...] y no "invisible"/"visible" porque Bootstrap define esas clases con !important. --}}
            <aside id="sidebar-contrataciones"
                   :class="{ '!translate-x-0 ![visibility:visible]': sidebarOpen }"
                   class="cs-sb fixed inset-y-0 left-0 z-[60] w-64 flex flex-col transform transition-[transform,visibility] duration-200 ease-out
                          -translate-x-full [visibility:hidden] md:translate-x-0 md:[visibility:visible] md:sticky md:top-0 md:h-screen md:flex-shrink-0">

                <div class="cs-marca">
                    <span class="cs-logo-caja"><img src="{{ asset('images/Clogo-login.png') }}" class="cs-logo" alt="Control Internet"></span>
                    <div class="cs-marca-texto">
                        <div class="cs-marca-nombre">Contrataciones</div>
                    </div>
                    <button type="button" x-on:click="sidebarOpen = false" class="cs-icono-btn cs-cerrar" aria-label="Cerrar menú">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <nav class="cs-nav" aria-label="Menú de Contrataciones">
                    @foreach ($menu as $item)
                        @php $activo = request()->routeIs($item['activo']); @endphp
                        <a href="{{ route($item['ruta']) }}"
                           @if ($activo) aria-current="page" @endif
                           x-bind:title="colapsado ? @js($item['texto']) : null"
                           class="cs-item {{ $activo ? 'is-active' : '' }}">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $item['icono'] }}"/>
                            </svg>
                            <span>{{ $item['texto'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="cs-pie">
                    {{-- Plegar / desplegar el menú (solo escritorio; en celular el menú es un cajón) --}}
                    <button type="button" class="cs-item cs-alternar" x-on:click="alternarMenu()"
                            x-bind:aria-expanded="(!colapsado).toString()" aria-controls="sidebar-contrataciones"
                            x-bind:title="colapsado ? 'Mostrar menú' : null">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $iconoPlegar }}"/>
                        </svg>
                        <span x-text="colapsado ? 'Mostrar menú' : 'Ocultar menú'">Ocultar menú</span>
                    </button>
                    @php $enPerfil = request()->routeIs('profile.*'); @endphp
                    <a href="{{ route('profile.edit') }}" @if ($enPerfil) aria-current="page" @endif
                       x-bind:title="colapsado ? 'Perfil' : null"
                       class="cs-item {{ $enPerfil ? 'is-active' : '' }}">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $iconoPerfil }}"/>
                        </svg>
                        <span>Perfil</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="cs-item" x-bind:title="colapsado ? 'Cerrar sesión' : null">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $iconoSalir }}"/>
                            </svg>
                            <span>Cerrar sesión</span>
                        </button>
                    </form>
                </div>
            </aside>

            <main class="flex-1 min-w-0">
                <div class="cs-panel">
                    @isset($header)
                        <header class="cs-encabezado">
                            {{ $header }}
                        </header>
                    @endisset
                    {{ $slot }}
                </div>
            </main>

        </div>

        @if (app()->environment('production'))
            {{-- Igual que el layout general: sin menú contextual ni atajos de herramientas en producción --}}
            <script>
                document.addEventListener('contextmenu', function (e) { e.preventDefault(); });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) || (e.ctrlKey && e.key === 'u')) {
                        e.preventDefault();
                    }
                });
            </script>
        @endif
    </body>
</html>
