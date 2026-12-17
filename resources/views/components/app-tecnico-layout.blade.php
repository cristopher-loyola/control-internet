<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) && $title !== 'Soporte Técnico' ? $title . ' · Soporte Técnico' : 'Soporte Técnico' }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/clogo2.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            // Aplica el estado guardado del menú antes de pintar la página, para que no "brinque" al cargar.
            (function () {
                var html = document.documentElement;
                try { if (localStorage.getItem('soporte.menu') === 'contraido') html.classList.add('sb-collapsed'); } catch (e) {}
                html.classList.add('sb-preload');
                window.addEventListener('load', function () {
                    requestAnimationFrame(function () { html.classList.remove('sb-preload'); });
                });
            })();
        </script>
        <style>
            [x-cloak]{display:none!important} aside a { text-decoration: none !important; }

            /* ===== Menú lateral de Soporte Técnico =====
               Las medidas van aquí y no con clases p-*, px-*, gap-* porque Bootstrap define esas
               clases con !important y otros valores (px-3 = 16px, px-4 = 24px) y pisan a Tailwind.
               Logo, avatar e iconos quedan centrados en el mismo eje (36px desde la orilla),
               así no se mueven cuando el menú se contrae a 72px. */
            .sb-brand { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem; border-bottom: 1px solid rgba(255,255,255,.1); }
            .sb-brand-main { display: flex; align-items: center; gap: .75rem; min-width: 0; }
            /* El fondo de Clogo6.png (#176535) es el mismo verde del menú (#166534): sin marco, se funde.
               Se amplía la imagen dentro de la caja para que la "C" se vea grande. */
            .sb-logo { width: 2.5rem; height: 2.5rem; flex-shrink: 0; overflow: hidden; }
            .sb-logo img { display: block; width: 100%; height: 100%; object-fit: cover; transform: scale(1.35); }
            .sb-user { display: flex; align-items: center; gap: .75rem; padding: 1rem; }
            .sb-avatar { width: 2.5rem; height: 2.5rem; flex-shrink: 0; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 1.05rem; background: rgba(255,255,255,.15); box-shadow: inset 0 0 0 1px rgba(255,255,255,.2); }
            .sb-nav { flex: 1; display: flex; flex-direction: column; gap: .25rem; padding: .25rem .75rem 1rem; overflow-y: auto; overflow-x: hidden; }
            .sb-footer { display: flex; flex-direction: column; gap: .25rem; padding: .75rem; border-top: 1px solid rgba(255,255,255,.1); }
            .sb-item { display: flex; align-items: center; gap: .75rem; width: 100%; height: 2.75rem; padding: 0 .875rem; border: 0; border-radius: .75rem; background: transparent; color: #f0fdf4; font-size: .875rem; font-weight: 500; text-align: left; white-space: nowrap; cursor: pointer; transition: background-color .15s, color .15s; }
            .sb-item:hover { background: rgba(255,255,255,.1); color: #fff; }
            .sb-item.is-active { background: #fff; color: #166534; box-shadow: 0 1px 3px rgba(0,0,0,.15); }
            .sb-item:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
            .sb-item svg { width: 1.25rem; height: 1.25rem; flex-shrink: 0; }
            .sb-item.sb-toggle { display: none; }
            .sb-label { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

            /* Contraíble solo en escritorio: se angosta a una barra de iconos */
            @media (min-width: 768px) {
                .sb { width: 16rem; overflow: hidden; transition: width .3s cubic-bezier(.4, 0, .2, 1); }
                .sb-item.sb-toggle { display: flex; }
                .sb-label { transition: opacity .2s ease .1s; }
                .sb-toggle-icon { transition: transform .3s cubic-bezier(.4, 0, .2, 1); }
                html.sb-collapsed .sb { width: 4.5rem; }
                html.sb-collapsed .sb-label { opacity: 0; pointer-events: none; transition-delay: 0s; }
                html.sb-collapsed .sb-toggle-icon { transform: rotate(180deg); }
            }
            html.sb-preload .sb, html.sb-preload .sb * { transition: none !important; }
            @media (prefers-reduced-motion: reduce) { .sb, .sb * { transition: none !important; } }

            /* Situación de pago en texto (partial tecnico.partials.estado-pago, usado en Clientes y Cortes) */
            .estado-pago { margin-top: 0.25rem; font-size: 0.75rem; color: #6b7280; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .estado-pago.ok { color: #15803d; }
            .estado-pago .sep { margin: 0 0.375rem; color: #d1d5db; }
            .estado-pago .monto { color: #b91c1c; font-weight: 600; }
        </style>
    </head>
    @php
        $usuario = auth()->user();
        $inicial = mb_strtoupper(mb_substr($usuario->name ?? '?', 0, 1));

        // Menú de Soporte Técnico: una sola lista para celular y escritorio
        $menu = [
            [
                'ruta' => 'tecnico.clientes.index',
                'activo' => 'tecnico.clientes.*',
                'texto' => 'Clientes',
                'icono' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            ],
            [
                'ruta' => 'tecnico.instalaciones.index',
                'activo' => 'tecnico.instalaciones.*',
                'texto' => 'Instalaciones',
                'icono' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            [
                // Los mismos contratos de Contrataciones
                'ruta' => 'tecnico.contratos.index',
                'activo' => 'tecnico.contratos.*',
                'texto' => 'Contratos',
                'icono' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ],
            [
                // Inventario de estaciones (rutas "bases"): equipos y fotos
                'ruta' => 'tecnico.bases.index',
                'activo' => 'tecnico.bases.*',
                'texto' => 'Estaciones',
                'icono' => 'M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z',
            ],
            [
                'ruta' => 'tecnico.cortes.index',
                'activo' => 'tecnico.cortes.*',
                'texto' => 'Cortes',
                'icono' => 'M14.121 14.121L19 19m-7-7l7 7m-7-7l-2.879 2.879M12 12L9.121 9.121m0 0L5 5m4.121 4.121L5 19m10.879-10.879L19 5m-4.121 4.121l-2.879-2.879M12 12l2.879-2.879',
            ],
            [
                'ruta' => 'tecnico.reactivaciones.index',
                'activo' => 'tecnico.reactivaciones.*',
                'texto' => 'Reactivaciones',
                'icono' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
            [
                'ruta' => 'profile.edit',
                'activo' => 'profile.*',
                'texto' => 'Perfil',
                'icono' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
        ];
        $iconoSalir = 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1';
    @endphp
    <body class="font-sans antialiased bg-gray-50"
          x-data="{
              sidebarOpen: false,
              contraido: document.documentElement.classList.contains('sb-collapsed'),
              alternarMenu() {
                  this.contraido = !this.contraido;
                  document.documentElement.classList.toggle('sb-collapsed', this.contraido);
                  try { localStorage.setItem('soporte.menu', this.contraido ? 'contraido' : 'abierto'); } catch (e) {}
              }
          }"
          x-on:keydown.escape.window="sidebarOpen = false">

        {{-- Barra superior: solo celular --}}
        <header class="bg-green-800 text-white sticky top-0 z-50 md:hidden shadow">
            <div class="flex items-center justify-between px-3 py-2">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" x-on:click="sidebarOpen = true" class="p-2 rounded-lg hover:bg-green-700" aria-label="Abrir menú">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <img src="{{ asset('images/Clogo6.png') }}" class="h-8 w-auto object-contain" alt="Control Internet">
                    <span class="font-semibold text-sm truncate">Soporte Técnico</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="p-2 rounded-lg hover:bg-green-700" aria-label="Cerrar sesión" title="Cerrar sesión">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconoSalir }}"/>
                        </svg>
                    </button>
                </form>
            </div>
        </header>

        {{-- Fondo oscuro detrás del menú en celular: tocarlo cierra el menú --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity
             x-on:click="sidebarOpen = false"
             class="fixed inset-0 z-[55] bg-black/50 md:hidden" aria-hidden="true"></div>

        <div class="flex min-h-screen">

            {{-- Menú lateral: cajón en celular, fijo en escritorio --}}
            {{-- Cerrado en celular: fuera de pantalla y oculto (no se puede tabular a sus enlaces).
                 Se usa [visibility:...] y no "invisible"/"visible" porque Bootstrap define esas clases con !important. --}}
            <aside :class="{ '!translate-x-0 ![visibility:visible]': sidebarOpen }"
                   class="sb fixed inset-y-0 left-0 z-[60] w-64 bg-green-800 text-white flex flex-col transform transition-[transform,visibility] duration-200 ease-out
                          -translate-x-full [visibility:hidden] md:translate-x-0 md:[visibility:visible] md:sticky md:top-0 md:h-screen md:flex-shrink-0">

                {{-- Marca de la sección --}}
                <div class="sb-brand">
                    <div class="sb-brand-main">
                        <span class="sb-logo"><img src="{{ asset('images/Clogo6.png') }}" alt="Control Internet"></span>
                        <span class="sb-label font-semibold tracking-wide">Soporte Técnico</span>
                    </div>
                    <button type="button" x-on:click="sidebarOpen = false" class="md:hidden p-2 -mr-2 rounded-lg text-green-100 hover:bg-green-700 hover:text-white" aria-label="Cerrar menú">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Usuario --}}
                <div class="sb-user">
                    <div class="sb-avatar" aria-hidden="true">{{ $inicial }}</div>
                    <div class="sb-label leading-tight">
                        <div class="font-medium text-sm truncate">{{ $usuario->name }}</div>
                        <div class="text-xs text-green-200 truncate">{{ $usuario->role_label }}</div>
                    </div>
                </div>

                <nav class="sb-nav" aria-label="Menú de Soporte Técnico">
                    {{-- Inicio oculto: /tecnico redirige a Clientes --}}
                    @foreach ($menu as $item)
                        @php $activo = request()->routeIs($item['activo']); @endphp
                        <a href="{{ route($item['ruta']) }}"
                           @if ($activo) aria-current="page" @endif
                           x-bind:title="contraido ? @js($item['texto']) : null"
                           class="sb-item {{ $activo ? 'is-active' : '' }}">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icono'] }}"/>
                            </svg>
                            <span class="sb-label">{{ $item['texto'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="sb-footer">
                    {{-- Contraer / desplegar el menú (solo escritorio) --}}
                    <button type="button" x-on:click="alternarMenu()"
                            x-bind:aria-expanded="(!contraido).toString()"
                            x-bind:title="contraido ? 'Desplegar menú' : 'Contraer menú'"
                            aria-label="Contraer o desplegar el menú"
                            class="sb-item sb-toggle">
                        <svg class="sb-toggle-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                        </svg>
                        <span class="sb-label">Contraer menú</span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" x-bind:title="contraido ? 'Cerrar sesión' : null" class="sb-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconoSalir }}"/>
                            </svg>
                            <span class="sb-label">Cerrar sesión</span>
                        </button>
                    </form>
                </div>
            </aside>

            <main class="flex-1 min-w-0 overflow-y-auto">
                {{ $slot }}
            </main>

        </div>
    </body>
</html>
