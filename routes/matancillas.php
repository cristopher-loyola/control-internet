<?php

use App\Http\Controllers\Matancillas\MatancillasController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:matancillas'])
    ->prefix('matancillas')
    ->name('matancillas.')
    ->group(function () {
        Route::get('/', [MatancillasController::class, 'index'])->name('index');
        Route::get('/pagos', [MatancillasController::class, 'pagos'])->name('pagos');
        Route::get('/corte', [MatancillasController::class, 'corte'])->name('corte');
        Route::get('/historial', [MatancillasController::class, 'historial'])->name('historial');
        Route::get('/historial-cortes', [MatancillasController::class, 'historialCortes'])->name('historial-cortes');
        Route::delete('/pagos/eliminar/{id}', [MatancillasController::class, 'eliminarPago'])->name('pagos.eliminar');

        // API Routes for Matancillas Payments (Independent)
        Route::get('/prepay-settings', [MatancillasController::class, 'prepaySettings'])->name('prepay.settings');
        Route::get('/recibos/lookup', [MatancillasController::class, 'recibosLookup'])->name('recibos.lookup');
        Route::get('/recibos/pago-anterior', [MatancillasController::class, 'recibosPagoAnterior'])->name('recibos.prev');
        Route::get('/recibos/deuda', [MatancillasController::class, 'recibosDeuda'])->name('recibos.deuda');
        Route::get('/recibos/prepay-status', [MatancillasController::class, 'recibosPrepayStatus'])->name('recibos.prepay.status');
        Route::get('/recibos/layout', [MatancillasController::class, 'recibosLayoutGet'])->name('recibos.layout.get');
        Route::post('/recibos/facturas', [MatancillasController::class, 'recibosFacturaStore'])->name('recibos.facturas.store');
        Route::get('/recibos/facturas/{id}/verificar', [MatancillasController::class, 'verificarFactura'])->name('recibos.facturas.verificar');

        // Routes for Corte de Caja
        Route::post('/corte/iniciar', [MatancillasController::class, 'iniciarCorte'])->name('corte.iniciar');
        Route::post('/corte/finalizar', [MatancillasController::class, 'finalizarCorte'])->name('corte.finalizar');
        Route::post('/corte/reanudar', [MatancillasController::class, 'reanudarCorte'])->name('corte.reanudar');
        Route::get('/corte/activo', [MatancillasController::class, 'corteActivo'])->name('corte.activo');
        Route::get('/corte/exportar', [MatancillasController::class, 'exportarCorteExcel'])->name('corte.exportar');
        Route::get('/corte/{id}/detalle', [MatancillasController::class, 'corteDetalleJson'])->name('corte.detalle');
    });
