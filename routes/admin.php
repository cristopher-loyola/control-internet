<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CobradoresController;
use App\Http\Controllers\Admin\CortesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModificacionesController;
use Illuminate\Support\Facades\Route;

// Rutas de historial de pagos accesibles para admin y todos los perfiles de pago
Route::middleware(['auth', 'role:admin,pagos,rosalito,chivato,pozo_hondo,mesas,matancillas'])
    ->prefix('admin')
    ->name('pagos.')
    ->group(function () {
        Route::get('/pagos/rosalito', [DashboardController::class, 'rosalitoPaymentsHistory'])->name('rosalito.history');
        Route::get('/pagos/chivato', [DashboardController::class, 'chivatoPaymentsHistory'])->name('chivato.history');
        Route::get('/pagos/pozo-hondo', [DashboardController::class, 'pozoHondoPaymentsHistory'])->name('pozo-hondo.history');
        Route::get('/pagos/mesas', [DashboardController::class, 'mesasPaymentsHistory'])->name('mesas.history');
        Route::get('/pagos/matancillas', [DashboardController::class, 'matancillasPaymentsHistory'])->name('matancillas.history');
        Route::get('/pagos/rosalito/cortes', [DashboardController::class, 'rosalitoCortes'])->name('rosalito.cortes');
        Route::get('/pagos/chivato/cortes', [DashboardController::class, 'chivatoCortes'])->name('chivato.cortes');
        Route::get('/pagos/pozo-hondo/cortes', [DashboardController::class, 'pozoHondoCortes'])->name('pozo-hondo.cortes');
        Route::get('/pagos/mesas/cortes', [DashboardController::class, 'mesasCortes'])->name('mesas.cortes');
        Route::get('/pagos/matancillas/cortes', [DashboardController::class, 'matancillasCortes'])->name('matancillas.cortes');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/pagos/cortes/{id}/detalle-ticket', [DashboardController::class, 'detalleTicketCorte'])->whereNumber('id')->name('pagos.cortes.detalle-ticket');
        Route::get('/', [AdminController::class, 'index'])->name('index');

        
        // Módulo de Cortes
        Route::get('/cortes', [CortesController::class, 'index'])->name('cortes.index');
        Route::get('/cortes/export/pdf', [CortesController::class, 'exportPdf'])->name('cortes.export.pdf');
        Route::get('/cortes/export/csv', [CortesController::class, 'exportCsv'])->name('cortes.export.csv');
        Route::get('/reactivaciones', [CortesController::class, 'reactivacionesIndex'])->name('reactivaciones.index');
        Route::post('/cortes/{id}/update', [CortesController::class, 'updateCorte'])->name('cortes.update');
        Route::post('/cortes/cortadores', [CortesController::class, 'storeCortador'])->name('cortes.cortadores.store');
        Route::delete('/cortes/cortadores/{id}', [CortesController::class, 'destroyCortador'])->name('cortes.cortadores.destroy');

        Route::get('/corte', [DashboardController::class, 'corteView'])->name('corte.view');
        Route::get('/pagos/prepay-status', [AdminController::class, 'pagosPrepayStatus'])->name('pagos.prepay.status');
        Route::get('/dashboard/metrics', [DashboardController::class, 'metrics'])->name('dashboard.metrics');
        Route::get('/dashboard/cancelados/all', [DashboardController::class, 'allCancelados'])->name('dashboard.cancelados.all');
        Route::get('/dashboard/corte', [DashboardController::class, 'corteCaja'])->name('dashboard.corte');
        Route::get('/dashboard/export', [DashboardController::class, 'exportResumen'])->name('dashboard.export');
        Route::get('/dashboard/modificaciones', [ModificacionesController::class, 'index'])->name('dashboard.modificaciones');
        Route::get('/dashboard/cancelados', [DashboardController::class, 'canceladosIndex'])->name('dashboard.cancelados');
        Route::post('/dashboard/cancelados/{id}/estado', [DashboardController::class, 'updateEstado'])->name('dashboard.cancelados.estado');
        Route::get('/dashboard/desactivados', [DashboardController::class, 'desactivadosIndex'])->name('dashboard.desactivados');
        Route::get('/dashboard/activos/pagados', [DashboardController::class, 'activosPagadosIndex'])->name('dashboard.activos.pagados');
        Route::get('/dashboard/baja-temporal', [DashboardController::class, 'bajaTemporalIndex'])->name('dashboard.baja-temporal');
        Route::post('/dashboard/baja-temporal/{id}/estado', [DashboardController::class, 'updateEstado'])->name('dashboard.baja-temporal.estado');
        Route::get('/dashboard/morosos', [DashboardController::class, 'morososIndex'])->name('dashboard.morosos');
        Route::get('/dashboard/morosos/export', [DashboardController::class, 'morososExport'])->name('dashboard.morosos.export');
        Route::get('/dashboard/prepay-settings', [DashboardController::class, 'prepaySettings'])->name('dashboard.prepay.settings');
        Route::get('/dashboard/pagos-adelantados', [DashboardController::class, 'prepayClientsIndex'])->name('dashboard.prepay.index');
        Route::get('/dashboard/pagos-adelantados/search', [DashboardController::class, 'prepayClientsSearch'])->name('dashboard.prepay.search');
        Route::get('/transferencias', [AdminController::class, 'transferenciasIndex'])->name('transferencias.index');
        Route::get('/transferencias/buscar', [AdminController::class, 'transferenciasBuscar'])->name('transferencias.buscar');
        Route::get('/transferencias/historial', [AdminController::class, 'transferenciasHistorial'])->name('transferencias.historial');
        Route::post('/transferencias', [AdminController::class, 'transferenciasRegistrar'])->name('transferencias.registrar');
        Route::get('/pagos', [AdminController::class, 'pagos'])->name('pagos.index');
        Route::get('/pagos/lookup', [AdminController::class, 'pagosLookup'])->name('pagos.lookup');
        Route::post('/pagos/layout', [AdminController::class, 'pagosLayoutStore'])->name('pagos.layout.store');
        Route::get('/pagos/layout', [AdminController::class, 'pagosLayoutGet'])->name('pagos.layout.get');
        Route::get('/pagos/deuda', [AdminController::class, 'pagosDeuda'])->name('pagos.deuda');
        Route::post('/pagos/facturas', [AdminController::class, 'pagosFacturaStore'])->name('pagos.facturas.store');
        Route::get('/pagos/facturas', [AdminController::class, 'pagosFacturasIndex'])->name('pagos.facturas.index');
        Route::get('/pagos/facturas/{id}', [AdminController::class, 'pagosFacturaShow'])->name('pagos.facturas.show');
        Route::get('/pagos/folio/{ref}', [AdminController::class, 'pagosFacturaByFolio'])->name('pagos.facturas.by_folio');
        Route::get('/pagos/previo', [AdminController::class, 'pagosPagoAnterior'])->name('pagos.prev');
        Route::get('/pagos/historial', [AdminController::class, 'pagosHistorial'])->name('pagos.historial');
        Route::get('/pagos/historial/export', [AdminController::class, 'pagosHistorialExport'])->name('pagos.historial.export');
        Route::post('/pagos/facturas/{id}/cancel', [AdminController::class, 'pagosFacturaCancel'])->name('pagos.facturas.cancel');
        Route::post('/pagos/facturas/{id}/metodo', [AdminController::class, 'pagosFacturaUpdateMetodo'])->name('pagos.facturas.update-metodo');
        Route::get('/whatsapp', [AdminController::class, 'whatsappIndex'])->name('whatsapp.index');
        Route::get('/whatsapp/status', [AdminController::class, 'whatsappStatus'])->name('whatsapp.status');
        Route::get('/whatsapp/qr', [AdminController::class, 'whatsappQr'])->name('whatsapp.qr');
        Route::post('/whatsapp/relink', [AdminController::class, 'whatsappRelink'])->name('whatsapp.relink');
        Route::post('/whatsapp/destinatario', [AdminController::class, 'whatsappDestinatarioStore'])->name('whatsapp.destinatario.store');
        Route::get('/usuarios', [AdminController::class, 'usuarios'])->name('usuarios.index');
        Route::post('/usuarios', [AdminController::class, 'usuariosStore'])->name('usuarios.store');
        Route::put('/usuarios/{user}', [AdminController::class, 'usuariosUpdate'])->name('usuarios.update');
        Route::delete('/usuarios/{user}', [AdminController::class, 'usuariosDestroy'])->name('usuarios.destroy');
        Route::get('/clientes', [AdminController::class, 'clientes'])->name('clientes.index');
        Route::post('/clientes', [AdminController::class, 'clientesStore'])->name('clientes.store');
        Route::post('/clientes/editar', [AdminController::class, 'clientesEditStore'])->name('clientes.edit');
        Route::get('/clientes/historial/buscar', [AdminController::class, 'clientesHistorialBuscar'])->name('clientes.historial.buscar');
        Route::get('/clientes/numeros-disponibles', [AdminController::class, 'numerosDisponibles'])->name('clientes.numeros-disponibles');
        Route::post('/clientes/numeros-disponibles/apartar', [AdminController::class, 'apartarNumero'])->name('clientes.numeros-disponibles.apartar');
        Route::post('/clientes/numeros-disponibles/liberar', [AdminController::class, 'liberarNumero'])->name('clientes.numeros-disponibles.liberar');
        Route::get('/clientes/numeros-disponibles/export', [AdminController::class, 'exportNumerosDisponibles'])->name('clientes.numeros-disponibles.export');
        Route::get('/clientes/{id}', [AdminController::class, 'clientesShow'])->name('clientes.show');
        Route::get('/clientes/{numero}/historial', [AdminController::class, 'clientesHistorial'])->name('clientes.historial');
        Route::post('/clientes/import', [AdminController::class, 'clientesImport'])->name('clientes.import');
        Route::post('/clientes/import-cartera', [AdminController::class, 'clientesImportCartera'])->name('clientes.import-cartera');
        Route::delete('/clientes/{id}', [AdminController::class, 'clientesDestroy'])->name('clientes.destroy');
        Route::post('/clientes/{id}/proximo-pago', [AdminController::class, 'clientesProximoPago'])->name('clientes.proximo-pago');
        Route::post('/clientes/{id}/cargo-extra', [AdminController::class, 'clientesCargoExtra'])->name('clientes.cargo-extra');
        Route::get('/create', [AdminController::class, 'create'])->name('create');
        Route::post('/', [AdminController::class, 'store'])->name('store');
        Route::get('/{id}', [AdminController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [AdminController::class, 'edit'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'update'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'destroy'])->name('destroy');

        // Gestión de cobradores
        Route::prefix('cobradores')->name('cobradores.')->group(function () {
            Route::get('/',                          [CobradoresController::class, 'index'])->name('index');
            Route::post('/',                         [CobradoresController::class, 'store'])->name('store');
            Route::delete('/{cobrador}',             [CobradoresController::class, 'destroy'])->name('destroy');
            Route::patch('/{cobrador}/toggle',       [CobradoresController::class, 'toggle'])->name('toggle');
            Route::post('/reorder',                  [CobradoresController::class, 'reorder'])->name('reorder');
        });
    });
