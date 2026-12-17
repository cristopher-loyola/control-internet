<x-app-tecnico-layout title="Bases">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-white leading-tight">Bases</h2>
    </x-slot>

    @include('tecnico.bases._estilos')

    <div class="py-5 sm:py-8" id="bases-view" x-data="{ agregando: @js($errors->base->any()) }">
        <div class="max-w-none w-full mx-auto px-3 sm:px-6 lg:px-8">

            <div class="bs-encabezado">
                <div>
                    <h1 class="bs-titulo">Bases</h1>
                    <p class="bs-sub">Inventario de equipos y fotos de cada base.</p>
                </div>
                <button type="button" class="btn btn-success" x-show="!agregando"
                        x-on:click="agregando = true; $nextTick(() => $refs.nombre.focus())">Agregar base</button>
            </div>

            @if (session('aviso_base'))
                <div class="bs-aviso" role="status">{{ session('aviso_base') }}</div>
            @endif

            <form method="POST" action="{{ route('tecnico.bases.store') }}" class="bs-tarjeta" x-show="agregando" x-cloak
                  x-on:keydown.escape="agregando = false">
                @csrf
                @include('tecnico.bases._campos-base', ['base' => null])
                <div class="bs-acciones-form">
                    <button type="submit" class="btn btn-success">Agregar base</button>
                    <button type="button" class="btn btn-outline-secondary" x-on:click="agregando = false">Cancelar</button>
                </div>
            </form>

            @if ($bases->isEmpty())
                <div class="bs-vacio" x-show="!agregando">
                    <p>Aún no hay bases.</p>
                    <p>Agrega la primera para llevar el inventario de sus equipos y sus fotos.</p>
                </div>
            @else
                <ul class="bs-lista">
                    @foreach ($bases as $b)
                        <li>
                            <a href="{{ route('tecnico.bases.show', $b) }}" class="bs-base">
                                <span class="bs-base-nombre">{{ $b->nombre }}</span>
                                <span class="bs-base-resumen">{{ $b->resumenEquipos() ?: 'Sin equipos registrados' }}</span>
                                <span class="bs-base-fotos">{{ $b->fotos_count === 1 ? '1 foto' : $b->fotos_count . ' fotos' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-app-tecnico-layout>
