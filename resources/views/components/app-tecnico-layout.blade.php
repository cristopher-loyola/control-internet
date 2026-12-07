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
        <style>[x-cloak]{display:none!important} aside a { text-decoration: none !important; }</style>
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
    <body class="font-sans antialiased bg-gray-50" x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false">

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
                   class="fixed inset-y-0 left-0 z-[60] w-64 bg-green-800 text-white flex flex-col transform transition-[transform,visibility] duration-200 ease-out
                          -translate-x-full [visibility:hidden] md:translate-x-0 md:[visibility:visible] md:sticky md:top-0 md:h-screen md:flex-shrink-0">

                {{-- Marca de la sección --}}
                <div class="flex items-center justify-between gap-2 px-4 py-4 border-b border-white/10">
                    <div class="flex items-center gap-2 min-w-0">
                        <img src="{{ asset('images/Clogo6.png') }}" class="h-8 w-auto object-contain" alt="Control Internet">
                        <span class="font-semibold tracking-wide truncate">Soporte Técnico</span>
                    </div>
                    <button type="button" x-on:click="sidebarOpen = false" class="md:hidden p-2 -mr-2 rounded-lg text-green-100 hover:bg-green-700 hover:text-white" aria-label="Cerrar menú">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Usuario --}}
                <div class="flex items-center gap-3 px-4 py-4">
                    <div class="w-10 h-10 rounded-full bg-white/15 ring-1 ring-white/20 flex items-center justify-center font-semibold text-lg flex-shrink-0" aria-hidden="true">
                        {{ $inicial }}
                    </div>
                    <div class="min-w-0 leading-tight">
                        <div class="font-medium text-sm truncate">{{ $usuario->name }}</div>
                        <div class="text-xs text-green-200 truncate">{{ $usuario->role_label }}</div>
                    </div>
                </div>

                <nav class="flex-1 px-3 pb-4 space-y-1 overflow-y-auto" aria-label="Menú de Soporte Técnico">
                    {{-- Inicio oculto: /tecnico redirige a Clientes --}}
                    @foreach ($menu as $item)
                        @php $activo = request()->routeIs($item['activo']); @endphp
                        <a href="{{ route($item['ruta']) }}"
                           @if ($activo) aria-current="page" @endif
                           class="flex items-center gap-3 px-3 py-3 rounded-lg text-sm font-medium transition-colors
                                  {{ $activo ? 'bg-white text-green-800 shadow-sm' : 'text-green-50 hover:bg-white/10 hover:text-white' }}">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icono'] }}"/>
                            </svg>
                            <span>{{ $item['texto'] }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="p-3 border-t border-white/10">
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="flex items-center gap-3 px-3 py-3 rounded-lg text-sm font-medium text-green-50 hover:bg-white/10 hover:text-white w-full transition-colors">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconoSalir }}"/>
                            </svg>
                            <span>Cerrar sesión</span>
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
