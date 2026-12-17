<?php

use App\Http\Controllers\Admin\CortesController;
use App\Http\Controllers\Contrataciones\ContratosController;
use App\Http\Controllers\Tecnico\BasesController;
use App\Http\Controllers\Tecnico\TecnicoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:tecnico'])
    ->prefix('tecnico')
    ->name('tecnico.')
    ->group(function () {
        Route::get('/', [TecnicoController::class, 'index'])->name('index');

        // Módulo de Clientes (solo lectura para técnico)
        Route::get('/clientes', [TecnicoController::class, 'clientes'])->name('clientes.index');
        Route::get('/clientes/historial/buscar', [TecnicoController::class, 'clientesHistorialBuscar'])->name('clientes.historial.buscar');
        Route::post('/clientes/edit', [TecnicoController::class, 'clientesEdit'])->name('clientes.edit');
        Route::get('/clientes/{id}', [TecnicoController::class, 'clientesShow'])->name('clientes.show');
        Route::get('/clientes/{numero}/historial', [TecnicoController::class, 'clientesHistorial'])->name('clientes.historial');

        // Módulo de Instalaciones: registrar MAC, IP, ubicación e instalador de un cliente
        Route::get('/instalaciones', [TecnicoController::class, 'instalaciones'])->name('instalaciones.index');
        Route::get('/instalaciones/cliente', [TecnicoController::class, 'instalacionesCliente'])->name('instalaciones.cliente');
        Route::post('/instalaciones', [TecnicoController::class, 'instalacionesStore'])->name('instalaciones.store');
        Route::put('/instalaciones/{id}', [TecnicoController::class, 'instalacionesUpdate'])->whereNumber('id')->name('instalaciones.update');
        Route::delete('/instalaciones/{id}', [TecnicoController::class, 'instalacionesDestroy'])->whereNumber('id')->name('instalaciones.destroy');
        Route::post('/instalaciones/instaladores', [TecnicoController::class, 'instaladoresStore'])->name('instalaciones.instaladores.store');
        Route::delete('/instalaciones/instaladores/{id}', [TecnicoController::class, 'instaladoresDestroy'])->whereNumber('id')->name('instalaciones.instaladores.destroy');

        // Módulo de Cortes (para perfil tecnico)
        Route::get('/cortes', [CortesController::class, 'index'])->name('cortes.index');
        Route::get('/cortes/export/pdf', [TecnicoController::class, 'exportCortesPdf'])->name('cortes.export.pdf');
        Route::get('/cortes/export/csv', [TecnicoController::class, 'exportCortesCsv'])->name('cortes.export.csv');
        Route::get('/reactivaciones', [CortesController::class, 'reactivacionesIndex'])->name('reactivaciones.index');
        Route::post('/cortes/{id}/update', [CortesController::class, 'updateCorte'])->name('cortes.update');
        Route::post('/cortes/cortadores', [CortesController::class, 'storeCortador'])->name('cortes.cortadores.store');
        Route::delete('/cortes/cortadores/{id}', [CortesController::class, 'destroyCortador'])->name('cortes.cortadores.destroy');

        // Contratos de adhesión: los mismos de Contrataciones (llenar e imprimir). Antes de '/{id}'
        Route::get('/contratos', [ContratosController::class, 'index'])->name('contratos.index');
        Route::get('/contratos/nuevo/{tipo}', [ContratosController::class, 'crear'])
            ->whereIn('tipo', array_keys(config('contratos.tipos')))
            ->name('contratos.crear');

        // Inventario de estaciones (en el código, "bases"): equipos y fotos de cada una. Antes de '/{id}'
        Route::controller(BasesController::class)->prefix('estaciones')->name('bases.')->scopeBindings()->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{base}', 'show')->whereNumber('base')->name('show');
            Route::put('/{base}', 'update')->whereNumber('base')->name('update');
            Route::delete('/{base}', 'destroy')->whereNumber('base')->name('destroy');
            Route::post('/{base}/equipos', 'equiposStore')->whereNumber('base')->name('equipos.store');
            Route::put('/{base}/equipos/{equipo}', 'equiposUpdate')->whereNumber(['base', 'equipo'])->name('equipos.update');
            Route::delete('/{base}/equipos/{equipo}', 'equiposDestroy')->whereNumber(['base', 'equipo'])->name('equipos.destroy');
            Route::get('/{base}/equipos/{equipo}/ficha', 'fichaVer')->whereNumber(['base', 'equipo'])->name('equipos.ficha');
            Route::post('/{base}/fotos', 'fotosStore')->whereNumber('base')->name('fotos.store');
            Route::get('/{base}/fotos/{foto}', 'fotosVer')->whereNumber(['base', 'foto'])->name('fotos.ver');
            Route::delete('/{base}/fotos/{foto}', 'fotosDestroy')->whereNumber(['base', 'foto'])->name('fotos.destroy');
        });

        Route::get('/create', [TecnicoController::class, 'create'])->name('create');
        Route::post('/', [TecnicoController::class, 'store'])->name('store');
        Route::get('/{id}', [TecnicoController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [TecnicoController::class, 'edit'])->name('edit');
        Route::put('/{id}', [TecnicoController::class, 'update'])->name('update');
        Route::delete('/{id}', [TecnicoController::class, 'destroy'])->name('destroy');
    });

