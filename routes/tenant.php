<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\ActualizacionPrecioController;
use App\Http\Controllers\Tenant\AjusteController;
use App\Http\Controllers\Tenant\CajaController;
use App\Http\Controllers\Tenant\CategoriaGastoController;
use App\Http\Controllers\Tenant\GastoController;
use App\Http\Controllers\Tenant\InformeFinancieroController;
use App\Http\Controllers\Tenant\CategoriaController;
use App\Http\Controllers\Tenant\ClienteController;
use App\Http\Controllers\Tenant\CompraController;
use App\Http\Controllers\Tenant\CuentaCorrienteProveedorController;
use App\Http\Controllers\Tenant\ComprobanteFiscalController;
use App\Http\Controllers\Tenant\CompraDetalleController;
use App\Http\Controllers\Tenant\ConfiguracionArcaController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\ListaPrecioController;
use App\Http\Controllers\Tenant\MovimientoStockController;
use App\Http\Controllers\Tenant\ProductoController;
use App\Http\Controllers\Tenant\ProveedorController;
use App\Http\Controllers\Tenant\RespaldoController;
use App\Http\Controllers\Tenant\PuntoVentaController;
use App\Http\Controllers\Tenant\SucursalController;
use App\Http\Controllers\Tenant\TransferenciaController;
use App\Http\Controllers\Tenant\VentaController;
use App\Http\Middleware\Tenant\EstablecerSucursalActiva;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register your tenant routes. These routes are loaded by the TenantRouteServiceProvider.
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    EstablecerSucursalActiva::class,
])->group(function () {
    Route::get('/', function () {
        return redirect('/login');
    });

    Route::get('/suscripcion-vencida', function () {
        return view('suscripcion-vencida');
    })->name('suscripcion.vencida');

    // El respaldo permanece disponible incluso si la suscripción está vencida.
    Route::get('/respaldos/descargar', [RespaldoController::class, 'descargar'])
        ->middleware(['auth', 'verified'])
        ->name('respaldos.descargar');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->name('dashboard');

    require __DIR__.'/auth.php';

    Route::get('/ajustes', [AjusteController::class, 'index'])->name('ajustes.index')->middleware(['auth', 'verified', 'suscripcion']);
    Route::post('/ajustes', [AjusteController::class, 'store'])->name('ajustes.store')->middleware(['auth', 'verified', 'suscripcion']);

    Route::resource('/categorias', CategoriaController::class)->middleware(['auth', 'verified', 'suscripcion']);
    Route::resource('/productos', ProductoController::class)->middleware(['auth', 'verified', 'suscripcion']);

    Route::prefix('inventario')
        ->name('inventario.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->controller(MovimientoStockController::class)
        ->group(function () {
            Route::get('/movimientos', 'index')->name('movimientos.index');
            Route::get('/productos/{producto}/movimientos', 'producto')->name('productos.movimientos');
            Route::get('/ajustes/create', 'crearAjuste')->name('ajustes.create');
            Route::post('/ajustes', 'guardarAjuste')->name('ajustes.store');
        });

    Route::resource('/listas-precios', ListaPrecioController::class)
        ->except(['show'])
        ->parameters(['listas-precios' => 'listaPrecio'])
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::patch('/listas-precios/{listaPrecio}/predeterminada', [
        ListaPrecioController::class,
        'establecerPredeterminada',
    ])->name('listas-precios.predeterminada')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::resource('/proveedores', ProveedorController::class)->parameters(['proveedores' => 'proveedor'])->middleware(['auth', 'verified', 'suscripcion']);

    Route::get('/proveedores/{proveedor}/cuenta-corriente', [CuentaCorrienteProveedorController::class, 'index'])
        ->name('proveedores.cuenta-corriente')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/clientes/consultar-cuit', [ClienteController::class, 'consultarCuit'])
        ->name('clientes.consultar-cuit')
        ->middleware(['auth', 'verified', 'suscripcion', 'throttle:10,1']);

    Route::resource('/clientes', ClienteController::class)->middleware(['auth', 'verified', 'suscripcion']);

    Route::get('/actualizacion-precios', [ActualizacionPrecioController::class, 'index'])
        ->name('actualizacion-precios.index')->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/actualizacion-precios/previsualizar', [ActualizacionPrecioController::class, 'previsualizar'])
        ->name('actualizacion-precios.previsualizar')->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/actualizacion-precios/actualizar', [ActualizacionPrecioController::class, 'actualizar'])
        ->name('actualizacion-precios.actualizar')->middleware(['auth', 'verified', 'suscripcion']);

    Route::resource('/compras', CompraController::class)->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/compras/{compra}/anular-con-devolucion', [CompraController::class, 'anularConDevolucion'])
        ->name('compras.anular-con-devolucion')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/compras/{compra}/aplicar-credito', [CompraController::class, 'aplicarCredito'])
        ->name('compras.aplicar-credito')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::post('/compras/{compra}/pagar', [CompraController::class, 'pagar'])
        ->name('compras.pagar')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::prefix('compras/{compra}')
        ->name('compras.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->group(function () {
            Route::post('/detalles', [CompraDetalleController::class, 'store'])->name('detalles.store');
            Route::put('/detalles/{detalle}', [CompraDetalleController::class, 'update'])->name('detalles.update');
            Route::delete('/detalles/{detalle}', [CompraDetalleController::class, 'destroy'])->name('detalles.destroy');
        });

    Route::prefix('gastos')
        ->name('gastos.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->group(function () {
            Route::get('/', [GastoController::class, 'index'])->name('index');
            Route::get('/create', [GastoController::class, 'create'])->name('create');
            Route::post('/', [GastoController::class, 'store'])->name('store');
            Route::get('/categorias', [CategoriaGastoController::class, 'index'])->name('categorias.index');
            Route::post('/categorias', [CategoriaGastoController::class, 'store'])->name('categorias.store');
            Route::put('/categorias/{categoriaGasto}', [CategoriaGastoController::class, 'update'])->name('categorias.update');
            Route::get('/{gasto}', [GastoController::class, 'show'])->name('show');
            Route::post('/{gasto}/pagar', [GastoController::class, 'pagar'])->name('pagar');
            Route::patch('/{gasto}/anular', [GastoController::class, 'anular'])->name('anular');
        });

    Route::get('/informes/financieros', [InformeFinancieroController::class, 'index'])
        ->name('informes.financieros')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::prefix('caja')
        ->name('caja.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->controller(CajaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/abrir', 'abrir')->name('abrir');
            Route::post('/cerrar', 'cerrar')->name('cerrar');
            Route::post('/movimiento', 'movimiento')->name('movimiento');
            Route::get('/historial', 'historial')->name('historial');
            Route::get('/movimientos/{apertura}', 'movimientos')->name('movimientos');
        });

    Route::prefix('ventas')
        ->name('ventas.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->controller(VentaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');

            Route::get('/comprobantes-fiscales/{comprobanteFiscal}/previsualizar', [
                ComprobanteFiscalController::class,
                'preview',
            ])->name('comprobantes-fiscales.preview');

            Route::post('/{venta}/comprobantes-fiscales', [
                ComprobanteFiscalController::class,
                'store',
            ])->name('comprobantes-fiscales.store');

            Route::post('/comprobantes-fiscales/{comprobanteFiscal}/emitir', [
                ComprobanteFiscalController::class,
                'emitir',
            ])->name('comprobantes-fiscales.emitir');

            Route::get('/{venta}', 'show')->name('show');
            Route::patch('/{venta}/confirmar', 'confirmar')->name('confirmar');
            Route::patch('/{venta}/anular', 'anular')->name('anular');
            Route::post('/{venta}/registrar-pago', 'registrarPagoVenta')->name('registrar-pago');
            Route::post('/cliente/{cliente}/saldar-cuenta', 'saldarCuenta')->name('saldar-cuenta');
            Route::get('/cliente/{cliente}/cuenta-corriente', 'cuentaCorriente')->name('cuenta-corriente');
        });

    Route::post('/cambiar-sucursal', [SucursalController::class, 'cambiar'])
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->name('sucursal.cambiar');

    Route::resource('/sucursales', SucursalController::class)
        ->except(['show'])
        ->parameters(['sucursales' => 'sucursal'])
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::resource('/puntos-venta', PuntoVentaController::class)
        ->except(['show', 'destroy'])
        ->parameters(['puntos-venta' => 'puntoVenta'])
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::prefix('transferencias')
        ->name('transferencias.')
        ->middleware(['auth', 'verified', 'suscripcion'])
        ->controller(TransferenciaController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{transferencia}', 'show')->name('show');
        });

    Route::get('/configuracion-arca', [ConfiguracionArcaController::class, 'edit'])
        ->name('arca.edit')
        ->middleware(['auth', 'verified', 'suscripcion']);

    Route::put('/configuracion-arca', [ConfiguracionArcaController::class, 'update'])
        ->name('arca.update')
        ->middleware(['auth', 'verified', 'suscripcion']);
});
