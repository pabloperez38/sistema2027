<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use App\Http\Controllers\Tenant\ActualizacionPrecioController;
use App\Http\Controllers\Tenant\CompraController;
use App\Http\Controllers\Tenant\CompraDetalleController;
use App\Http\Controllers\Tenant\CajaController;
use App\Http\Controllers\Tenant\VentaController;
/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware(['auth', 'verified'])->name('dashboard');

    require __DIR__ . '/auth.php';

    Route::get('/ajustes', [App\Http\Controllers\Tenant\AjusteController::class, 'index'])->name('ajustes.index')->middleware(['auth', 'verified']);
    Route::post('/ajustes', [App\Http\Controllers\Tenant\AjusteController::class, 'store'])->name('ajustes.store')->middleware(['auth', 'verified']);

    //Categorias
    Route::resource('/categorias', App\Http\Controllers\Tenant\CategoriaController::class)->middleware(['auth', 'verified']);

    //Productos
    Route::resource('/productos', App\Http\Controllers\Tenant\ProductoController::class)->middleware(['auth', 'verified']);

    //Proveedores
    Route::resource('/proveedores', App\Http\Controllers\Tenant\ProveedorController::class)->parameters(['proveedores' => 'proveedor'])->middleware(['auth', 'verified']);

    //Clientes
    Route::resource('/clientes', App\Http\Controllers\Tenant\ClienteController::class)->middleware(['auth', 'verified']);

    //Actualización de Precios
    Route::get('/actualizacion-precios', [ActualizacionPrecioController::class, 'index'])
        ->name('actualizacion-precios.index')->middleware(['auth', 'verified']);

    Route::post('/actualizacion-precios/previsualizar', [ActualizacionPrecioController::class, 'previsualizar'])
        ->name('actualizacion-precios.previsualizar')->middleware(['auth', 'verified']);

    Route::post('/actualizacion-precios/actualizar', [ActualizacionPrecioController::class, 'actualizar'])
        ->name('actualizacion-precios.actualizar')->middleware(['auth', 'verified']);

    // Compras
    Route::resource('/compras', CompraController::class);

    Route::prefix('compras/{compra}')->name('compras.')->group(function () {

        Route::post('/detalles', [CompraDetalleController::class, 'store'])
            ->name('detalles.store');

        Route::put('/detalles/{detalle}', [CompraDetalleController::class, 'update'])
            ->name('detalles.update');

        Route::delete('/detalles/{detalle}', [CompraDetalleController::class, 'destroy'])
            ->name('detalles.destroy');
    });

    //Cajas

    Route::prefix('caja')
        ->name('caja.')
        ->controller(CajaController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::post('/abrir', 'abrir')->name('abrir');

            Route::post('/cerrar', 'cerrar')->name('cerrar');

            Route::post('/movimiento', 'movimiento')->name('movimiento');

            // Historial de aperturas y cierres
            Route::get('/historial', 'historial')->name('historial');

            // Movimientos de una apertura determinada
            Route::get('/movimientos/{apertura}', 'movimientos')->name('movimientos');
        });

    //Rutas para ventas
    Route::prefix('ventas')
        ->name('ventas.')
        ->controller(VentaController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');

            Route::get('/create', 'create')->name('create');

            Route::post('/', 'store')->name('store');

            Route::get('/{venta}', 'show')->name('show');

            Route::get('/{venta}/edit', 'edit')->name('edit');

            Route::put('/{venta}', 'update')->name('update');

            Route::patch('/{venta}/confirmar', 'confirmar')->name('confirmar');

            Route::patch('/{venta}/anular', 'anular')->name('anular');

            Route::post('/{venta}/registrar-pago', 'registrarPagoVenta')
                ->name('registrar-pago');

            Route::post('/cliente/{cliente}/saldar-cuenta', 'saldarCuenta')
                ->name('saldar-cuenta');
        });
});
