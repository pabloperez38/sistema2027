<?php

use App\Http\Controllers\Tenant\CompraController;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\Producto;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Caja;
use App\Models\CajaApertura;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Helpers de pruebas
|--------------------------------------------------------------------------
*/

function crearDatosCompra(): array
{
    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor de prueba',
    ]);

    return [$categoria, $proveedor];
}

function crearProductoCompra(
    Categoria $categoria,
    Proveedor $proveedor,
    string $codigo = 'TEST001',
    string $nombre = 'Producto de prueba',
    bool $estado = true
): Producto {
    return Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => $codigo,
        'nombre' => $nombre,
        'slug' => strtolower(str_replace(' ', '-', $nombre)) . '-' . $codigo,
        'proveedor_id' => $proveedor->id,
        'estado' => $estado,
    ]);
}

function establecerStockSucursal(
    Sucursal $sucursal,
    Producto $producto,
    int $stock
): void {
    DB::table('sucursal_producto')->updateOrInsert(
        [
            'sucursal_id' => $sucursal->id,
            'producto_id' => $producto->id,
        ],
        [
            'stock' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );
}

function obtenerStockSucursal(
    Sucursal $sucursal,
    Producto $producto
): int {
    return (int) DB::table('sucursal_producto')
        ->where('sucursal_id', $sucursal->id)
        ->where('producto_id', $producto->id)
        ->value('stock');
}

function crearCompraExistente(
    Proveedor $proveedor,
    Sucursal $sucursal,
    Producto $producto,
    int $cantidad,
    int $stockActual,
    float $precio = 1000,
    bool $estado = true
): Compra {
    establecerStockSucursal($sucursal, $producto, $stockActual);

    $subtotal = $cantidad * $precio;

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'sucursal_id' => $sucursal->id,
        'fecha' => now()->toDateString(),
        'subtotal' => $subtotal,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => $subtotal,
        'estado' => $estado,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => $cantidad,
        'precio_unitario' => $precio,
        'subtotal' => $subtotal,
    ]);

    return $compra;
}


function crearCajaAbiertaCompra(Sucursal $sucursal): CajaApertura
{
    $caja = Caja::create([
        'sucursal_id' => $sucursal->id,
        'nombre' => 'Caja principal',
        'estado' => true,
    ]);

    return CajaApertura::create([
        'caja_id' => $caja->id,
        'fecha_apertura' => now(),
        'monto_inicial' => 5000,
    ]);
}

function requestCompra(array $datos, string $metodo = 'POST'): Request
{
    return Request::create('/compras', $metodo, $datos);
}

/*
|--------------------------------------------------------------------------
| Preparación de base de datos
|--------------------------------------------------------------------------
*/

beforeEach(function () {

    config([
        'database.connections.tenant_testing' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge('tenant_testing');
    DB::setDefaultConnection('tenant_testing');

    $schema = DB::connection('tenant_testing')->getSchemaBuilder();

    $schema->create('categorias', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('proveedores', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->timestamps();
    });

    $schema->create('sucursales', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('direccion')->nullable();
        $table->string('telefono')->nullable();
        $table->string('email')->nullable();
        $table->boolean('principal')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    $schema->create('productos', function ($table) {
        $table->id();
        $table->foreignId('categoria_id')->constrained('categorias');
        $table->string('codigo')->nullable();
        $table->string('nombre');
        $table->string('slug');
        $table->foreignId('proveedor_id')->nullable()->constrained('proveedores');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('sucursal_producto', function ($table) {
        $table->id();
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->foreignId('producto_id')->constrained('productos');
        $table->unsignedInteger('stock')->default(0);
        $table->timestamps();

        $table->unique(['sucursal_id', 'producto_id']);
    });

    $schema->create('movimientos_stock', function ($table) {
        $table->id();
        $table->foreignId('producto_id')->constrained('productos');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('tipo', 50);
        $table->string('sentido', 10);
        $table->unsignedInteger('cantidad');
        $table->unsignedInteger('stock_anterior');
        $table->unsignedInteger('stock_posterior');
        $table->string('referencia_type')->nullable();
        $table->unsignedBigInteger('referencia_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('compras', function ($table) {
        $table->id();
        $table->foreignId('proveedor_id')->constrained('proveedores');
        $table->foreignId('sucursal_id')->constrained('sucursales');
        $table->date('fecha');
        $table->string('tipo_comprobante')->nullable();
        $table->string('numero_comprobante')->nullable();
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->decimal('impuestos', 12, 2)->default(0);
        $table->decimal('total', 12, 2)->default(0);
        $table->text('observaciones')->nullable();
        $table->boolean('estado')->default(true);
        $table->boolean('gestionar_pagos')->default(false);
        $table->timestamps();
    });

    $schema->create('compra_detalles', function ($table) {
        $table->id();
        $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
        $table->foreignId('producto_id')->constrained('productos');
        $table->unsignedInteger('cantidad');
        $table->decimal('precio_unitario', 12, 2);
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->timestamps();
    });

    $schema->create('cajas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('sucursal_id');
        $table->string('nombre');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('caja_aperturas', function ($table) {
        $table->id();
        $table->unsignedBigInteger('caja_id');
        $table->dateTime('fecha_apertura');
        $table->decimal('monto_inicial', 12, 2)->default(0);
        $table->dateTime('fecha_cierre')->nullable();
        $table->decimal('monto_esperado', 12, 2)->nullable();
        $table->decimal('monto_real', 12, 2)->nullable();
        $table->decimal('diferencia', 12, 2)->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('caja_movimientos', function ($table) {
        $table->id();
        $table->unsignedBigInteger('caja_apertura_id');
        $table->string('tipo');
        $table->string('concepto');
        $table->string('medio_pago')->nullable();
        $table->decimal('monto', 12, 2);
        $table->string('referencia_tipo')->nullable();
        $table->unsignedBigInteger('referencia_id')->nullable();
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('compra_pagos', function ($table) {
        $table->id();
        $table->unsignedBigInteger('compra_id');
        $table->unsignedBigInteger('sucursal_id');
        $table->unsignedBigInteger('caja_apertura_id');
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->date('fecha');
        $table->string('medio_pago', 30);
        $table->decimal('monto', 12, 2);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });


    $schema->create('compra_devoluciones', function ($table) {
        $table->id();
        $table->unsignedBigInteger('compra_id')->unique();
        $table->unsignedBigInteger('sucursal_id');
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->unsignedBigInteger('caja_apertura_id')->nullable();
        $table->date('fecha');
        $table->string('medio_pago', 30)->nullable();
        $table->decimal('monto_devuelto', 12, 2)->default(0);
        $table->decimal('credito_generado', 12, 2)->default(0);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('proveedor_creditos', function ($table) {
        $table->id();
        $table->unsignedBigInteger('proveedor_id');
        $table->unsignedBigInteger('compra_id');
        $table->unsignedBigInteger('compra_devolucion_id')->unique();
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->date('fecha');
        $table->decimal('monto', 12, 2);
        $table->decimal('saldo', 12, 2);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $schema->create('proveedor_credito_aplicaciones', function ($table) {
        $table->id();
        $table->unsignedBigInteger('proveedor_credito_id');
        $table->unsignedBigInteger('compra_id');
        $table->unsignedBigInteger('usuario_id')->nullable();
        $table->date('fecha');
        $table->decimal('monto', 12, 2);
        $table->text('observaciones')->nullable();
        $table->timestamps();
    });

    $sucursal = Sucursal::create([
        'nombre' => 'Sucursal principal',
        'principal' => true,
        'activa' => true,
    ]);

    session()->put('sucursal_activa', $sucursal->id);

    $this->sucursal = $sucursal;
});

/*
|--------------------------------------------------------------------------
| REGISTRAR COMPRAS
|--------------------------------------------------------------------------
*/

test('registrar una compra aumenta correctamente el stock de la sucursal', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra($categoria, $proveedor);

    establecerStockSucursal($this->sucursal, $producto, 5);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 10,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $response = app(CompraController::class)->store($request);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect(Compra::count())->toBe(1);
    expect(Compra::first()->sucursal_id)->toBe($this->sucursal->id);
    expect((float) Compra::first()->total)->toBe(10000.00);
    expect(CompraDetalle::count())->toBe(1);
    expect(CompraDetalle::first()->cantidad)->toBe(10);
    expect(DB::table('movimientos_stock')->where('tipo', 'compra')->count())->toBe(1);
    expect((int) DB::table('movimientos_stock')->where('tipo', 'compra')->value('stock_posterior'))->toBe(15);
    expect($response->getStatusCode())->toBe(302);
});

test('aplica correctamente el descuento general de una compra', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    establecerStockSucursal($this->sucursal, $producto, 5);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 2000,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 10,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $response = app(CompraController::class)->store($request);
    $compra = Compra::first();

    expect((float) $compra->subtotal)->toBe(10000.00);
    expect((float) $compra->descuento)->toBe(2000.00);
    expect((float) $compra->total)->toBe(8000.00);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect($response->getStatusCode())->toBe(302);
});

test('calcula correctamente los impuestos generales de una compra', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    establecerStockSucursal($this->sucursal, $producto, 5);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 1000,
        'impuestos' => 2000,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 10,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $response = app(CompraController::class)->store($request);
    $compra = Compra::first();

    expect((float) $compra->subtotal)->toBe(10000.00);
    expect((float) $compra->descuento)->toBe(1000.00);
    expect((float) $compra->impuestos)->toBe(2000.00);
    expect((float) $compra->total)->toBe(11000.00);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect($response->getStatusCode())->toBe(302);
});

test('rechaza una compra cuyo descuento supera el subtotal', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    establecerStockSucursal($this->sucursal, $producto, 5);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 12000,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 10,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    try {
        app(CompraController::class)->store($request);
        test()->fail('La compra debería haber sido rechazada.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('descuento');
    }

    expect(Compra::count())->toBe(0);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
});

/*
|--------------------------------------------------------------------------
| ACTUALIZAR COMPRAS
|--------------------------------------------------------------------------
*/

test('actualiza una compra y ajusta el stock según la diferencia de cantidades', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 15,
                'precio_unitario' => 1200,
            ],
        ],
    ], 'PUT');

    $response = app(CompraController::class)->update($request, $compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(20);
    expect((float) $compra->fresh()->subtotal)->toBe(18000.00);
    expect((float) $compra->fresh()->total)->toBe(18000.00);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->cantidad)->toBe(15);
    expect($response->getStatusCode())->toBe(302);
});

test('reduce las cantidades de una compra y descuenta la diferencia del stock', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        15,
        20
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 8,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    $response = app(CompraController::class)->update($request, $compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(13);
    expect((float) $compra->fresh()->subtotal)->toBe(8000.00);
    expect((float) $compra->fresh()->total)->toBe(8000.00);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->cantidad)->toBe(8);
    expect($response->getStatusCode())->toBe(302);
});

test('rechaza reducir una compra cuando no hay stock suficiente', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        15,
        5
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 3,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    try {
        app(CompraController::class)->update($request, $compra);
        test()->fail('La modificación debería haber sido rechazada.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('stock');
    }

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
    expect($compra->fresh()->detalles()->first()->cantidad)->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(15000.00);
});

test('actualiza correctamente el proveedor de una compra', function () {

    [$categoria, $proveedorOriginal] = crearDatosCompra();

    $proveedorNuevo = Proveedor::create([
        'nombre' => 'Proveedor nuevo',
    ]);

    $producto = crearProductoCompra($categoria, $proveedorOriginal);

    $compra = crearCompraExistente(
        $proveedorOriginal,
        $this->sucursal,
        $producto,
        10,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedorNuevo->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 10,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    app(CompraController::class)->update($request, $compra);

    expect($compra->fresh()->proveedor_id)->toBe($proveedorNuevo->id);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(10000.00);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
});

test('al editar una compra permite quitar y agregar productos ajustando el stock', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $productoA = crearProductoCompra($categoria, $proveedor, 'TEST012A', 'Producto A');
    $productoB = crearProductoCompra($categoria, $proveedor, 'TEST012B', 'Producto B');

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $productoA,
        10,
        15
    );

    establecerStockSucursal($this->sucursal, $productoB, 5);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $productoB->id,
                'cantidad' => 8,
                'precio_unitario' => 2000,
            ],
        ],
    ], 'PUT');

    app(CompraController::class)->update($request, $compra);

    expect(obtenerStockSucursal($this->sucursal, $productoA))->toBe(5);
    expect(obtenerStockSucursal($this->sucursal, $productoB))->toBe(13);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->producto_id)->toBe($productoB->id);
    expect((float) $compra->fresh()->total)->toBe(16000.00);
});

/*
|--------------------------------------------------------------------------
| ANULAR COMPRAS
|--------------------------------------------------------------------------
*/

test('anula una compra y descuenta del stock las unidades compradas', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        15
    );

    $response = app(CompraController::class)->destroy($compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
    expect((int) $compra->fresh()->estado)->toBe(0);
    expect(Compra::count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(DB::table('movimientos_stock')->where('tipo', 'anulacion_compra')->count())->toBe(1);
    expect($response->getStatusCode())->toBe(302);
});

test('no descuenta nuevamente el stock al anular una compra ya anulada', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        15
    );

    $controller = app(CompraController::class);

    $controller->destroy($compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);

    $controller->destroy($compra->fresh());

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
    expect((int) $compra->fresh()->estado)->toBe(0);
    expect(Compra::count())->toBe(1);
});

test('no permite editar una compra anulada', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        5,
        1000,
        false
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 15,
                'precio_unitario' => 1200,
            ],
        ],
    ], 'PUT');

    $response = app(CompraController::class)->update($request, $compra);

    expect($response->getStatusCode())->toBe(302);
    expect($response->headers->get('Location'))->toContain('compras');
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
    expect((int) $compra->fresh()->estado)->toBe(0);
    expect((float) $compra->fresh()->total)->toBe(10000.00);
    expect($compra->fresh()->detalles()->first()->cantidad)->toBe(10);
});

test('al anular una compra con varios productos descuenta correctamente el stock de cada uno', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto1 = crearProductoCompra($categoria, $proveedor, 'TEST027A', 'Jarra');
    $producto2 = crearProductoCompra($categoria, $proveedor, 'TEST027B', 'Vaso');

    establecerStockSucursal($this->sucursal, $producto1, 15);
    establecerStockSucursal($this->sucursal, $producto2, 20);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 7000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 7000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto1->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto2->id,
        'cantidad' => 4,
        'precio_unitario' => 500,
        'subtotal' => 2000,
    ]);

    app(CompraController::class)->destroy($compra);

    expect(obtenerStockSucursal($this->sucursal, $producto1))->toBe(10);
    expect(obtenerStockSucursal($this->sucursal, $producto2))->toBe(16);
    expect((bool) $compra->fresh()->estado)->toBeFalse();
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(2);
});

test('no permite anular una compra cuando no hay stock suficiente', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto1 = crearProductoCompra($categoria, $proveedor, 'TEST028A', 'Jarra');
    $producto2 = crearProductoCompra($categoria, $proveedor, 'TEST028B', 'Vaso');

    establecerStockSucursal($this->sucursal, $producto1, 10);
    establecerStockSucursal($this->sucursal, $producto2, 2);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 7000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 7000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto1->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto2->id,
        'cantidad' => 4,
        'precio_unitario' => 500,
        'subtotal' => 2000,
    ]);

    try {
        app(CompraController::class)->destroy($compra);
        test()->fail('Se esperaba una excepción de validación por falta de stock.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('stock');
    }

    expect(obtenerStockSucursal($this->sucursal, $producto1))->toBe(10);
    expect(obtenerStockSucursal($this->sucursal, $producto2))->toBe(2);
    expect((bool) $compra->fresh()->estado)->toBeTrue();
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(2);
});

/*
|--------------------------------------------------------------------------
| VALIDACIONES DE REGISTRO
|--------------------------------------------------------------------------
*/

test('rechaza registrar una compra con cantidad cero', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 0,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con cantidad negativa', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => -5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con precio unitario negativo', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => -1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con descuento general negativo', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => -500,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con impuestos negativos', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => -500,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con un proveedor inexistente', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => 9999,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
});

test('rechaza registrar una compra con un producto inexistente', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => 9999,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra sin fecha', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
});

test('no permite registrar una compra sin productos', function () {

    [, $proveedor] = crearDatosCompra();

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('no permite registrar una compra con cantidad decimal', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 1.5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('no permite registrar una compra sin proveedor', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('permite registrar el mismo producto en varios renglones de una compra', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    establecerStockSucursal($this->sucursal, $producto, 10);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
            [
                'producto_id' => $producto->id,
                'cantidad' => 3,
                'precio_unitario' => 1200,
            ],
        ],
    ]);

    $response = app(CompraController::class)->store($request);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect(CompraDetalle::count())->toBe(2);

    $detalles = CompraDetalle::orderBy('id')->get();

    expect($detalles[0]->cantidad)->toBe(2);
    expect((float) $detalles[0]->precio_unitario)->toBe(1000.00);
    expect($detalles[1]->cantidad)->toBe(3);
    expect((float) $detalles[1]->precio_unitario)->toBe(1200.00);

    expect((float) Compra::first()->total)->toBe(5600.00);
    expect($response->getStatusCode())->toBe(302);
});

test('rechaza registrar una compra con un producto inactivo', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra(
        $categoria,
        $proveedor,
        'TEST035',
        'Producto inactivo',
        false
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    expect(fn() => app(CompraController::class)->store($request))
        ->toThrow(ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| VALIDACIONES DE ACTUALIZACIÓN
|--------------------------------------------------------------------------
*/

test('rechaza actualizar una compra con cantidad cero', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 0,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
});

test('rechaza actualizar una compra con precio unitario negativo', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => -100,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
});

test('rechaza actualizar una compra con descuento general negativo', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => -500,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
});

test('rechaza actualizar una compra con impuestos negativos', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => -500,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
});

test('rechaza actualizar una compra con un proveedor inexistente', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => 9999,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect($compra->fresh()->proveedor_id)->toBe($proveedor->id);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
});

test('rechaza actualizar una compra con un producto inexistente', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        5,
        15
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => 9999,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect((float) $compra->fresh()->total)->toBe(5000.00);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->producto_id)->toBe($producto->id);
});

test('rechaza actualizar una compra cuyo descuento supera el subtotal', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        2,
        10
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 2500,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect((float) $compra->fresh()->total)->toBe(2000.00);
    expect((float) $compra->fresh()->descuento)->toBe(0.00);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(10);
    expect(CompraDetalle::count())->toBe(1);
});

test('actualiza una compra con productos repetidos y ajusta correctamente el stock', function () {

    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        2,
        12
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 3,
                'precio_unitario' => 1000,
            ],
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1200,
            ],
        ],
    ], 'PUT');

    $response = app(CompraController::class)->update($request, $compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect(CompraDetalle::count())->toBe(2);

    $detalles = CompraDetalle::orderBy('id')->get();

    expect($detalles[0]->cantidad)->toBe(3);
    expect((float) $detalles[0]->precio_unitario)->toBe(1000.00);
    expect($detalles[1]->cantidad)->toBe(2);
    expect((float) $detalles[1]->precio_unitario)->toBe(1200.00);

    expect((float) $compra->fresh()->total)->toBe(5400.00);
    expect($response->getStatusCode())->toBe(302);
});

test('permite conservar un producto inactivo al editar una compra', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra(
        $categoria,
        $proveedor,
        'TEST036',
        'Vaso inactivo',
        false
    );

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        2,
        12
    );

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1100,
            ],
        ],
    ], 'PUT');

    $response = app(CompraController::class)->update($request, $compra);

    expect($response->getStatusCode())->toBe(302);
    expect((float) $compra->fresh()->total)->toBe(2200.00);
    expect(CompraDetalle::count())->toBe(1);
    expect((float) CompraDetalle::first()->precio_unitario)->toBe(1100.00);
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(12);
});

test('rechaza agregar un producto inactivo nuevo al actualizar una compra', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $productoOriginal = crearProductoCompra(
        $categoria,
        $proveedor,
        'TEST037A',
        'Plato'
    );

    $productoInactivo = crearProductoCompra(
        $categoria,
        $proveedor,
        'TEST037B',
        'Vaso inactivo',
        false
    );

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $productoOriginal,
        2,
        12
    );

    establecerStockSucursal($this->sucursal, $productoInactivo, 10);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $productoOriginal->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
            [
                'producto_id' => $productoInactivo->id,
                'cantidad' => 1,
                'precio_unitario' => 800,
            ],
        ],
    ], 'PUT');

    expect(fn() => app(CompraController::class)->update($request, $compra))
        ->toThrow(ValidationException::class);

    expect((float) $compra->fresh()->total)->toBe(2000.00);
    expect(CompraDetalle::count())->toBe(1);
    expect(obtenerStockSucursal($this->sucursal, $productoOriginal))->toBe(12);
    expect(obtenerStockSucursal($this->sucursal, $productoInactivo))->toBe(10);
});

/*
|--------------------------------------------------------------------------
| PRUEBAS DE SUCURSALES
|--------------------------------------------------------------------------
*/

test('la compra se registra en la sucursal activa y no modifica el stock de otra sucursal', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra($categoria, $proveedor);

    $otraSucursal = Sucursal::create([
        'nombre' => 'Sucursal secundaria',
        'principal' => false,
        'activa' => true,
    ]);

    establecerStockSucursal($this->sucursal, $producto, 10);
    establecerStockSucursal($otraSucursal, $producto, 30);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    app(CompraController::class)->store($request);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(15);
    expect(obtenerStockSucursal($otraSucursal, $producto))->toBe(30);
    expect(Compra::first()->sucursal_id)->toBe($this->sucursal->id);
});

test('actualizar una compra modifica el stock de su sucursal original aunque cambie la sucursal activa', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra($categoria, $proveedor);

    $otraSucursal = Sucursal::create([
        'nombre' => 'Sucursal secundaria',
        'principal' => false,
        'activa' => true,
    ]);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        15
    );

    establecerStockSucursal($otraSucursal, $producto, 40);

    session()->put('sucursal_activa', $otraSucursal->id);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 15,
                'precio_unitario' => 1000,
            ],
        ],
    ], 'PUT');

    app(CompraController::class)->update($request, $compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(20);
    expect(obtenerStockSucursal($otraSucursal, $producto))->toBe(40);
    expect($compra->fresh()->sucursal_id)->toBe($this->sucursal->id);
});

test('anular una compra descuenta el stock de su sucursal original y no de la sucursal activa', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra($categoria, $proveedor);

    $otraSucursal = Sucursal::create([
        'nombre' => 'Sucursal secundaria',
        'principal' => false,
        'activa' => true,
    ]);

    $compra = crearCompraExistente(
        $proveedor,
        $this->sucursal,
        $producto,
        10,
        15
    );

    establecerStockSucursal($otraSucursal, $producto, 40);

    session()->put('sucursal_activa', $otraSucursal->id);

    app(CompraController::class)->destroy($compra);

    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(5);
    expect(obtenerStockSucursal($otraSucursal, $producto))->toBe(40);
    expect((bool) $compra->fresh()->estado)->toBeFalse();
});

test('rechaza registrar una compra si no hay una sucursal activa válida', function () {

    [$categoria, $proveedor] = crearDatosCompra();

    $producto = crearProductoCompra($categoria, $proveedor);

    session()->put('sucursal_activa', 9999);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $response = app(CompraController::class)->store($request);

    expect($response->getStatusCode())->toBe(302);
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});


test('las compras nuevas quedan habilitadas para seguimiento de pagos', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $request = requestCompra([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [[
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'precio_unitario' => 1500,
        ]],
    ]);

    app(CompraController::class)->store($request);

    expect(Compra::first()->gestionar_pagos)->toBeTrue();
});

test('las compras históricas no generan saldo pendiente automáticamente', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10);

    expect($compra->fresh()->gestionar_pagos)->toBeFalse();
    expect($compra->fresh()->saldo_pendiente)->toBe(0.0);
});


test('registra un pago parcial de compra y genera un único egreso en caja', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 10, 20);
    $compra->update(['gestionar_pagos' => true]);
    crearCajaAbiertaCompra($this->sucursal);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'medio_pago' => 'transferencia',
        'monto' => 3000,
        'observaciones' => 'Primer pago',
    ]);

    app(CompraController::class)->pagar($request, $compra);

    expect(DB::table('compra_pagos')->count())->toBe(1);
    expect((float) DB::table('compra_pagos')->sum('monto'))->toBe(3000.00);
    expect(DB::table('caja_movimientos')->count())->toBe(1);
    expect(DB::table('caja_movimientos')->value('tipo'))->toBe('egreso');
    expect(DB::table('caja_movimientos')->value('referencia_tipo'))->toBe('compra_pago');
    expect((float) DB::table('caja_movimientos')->value('monto'))->toBe(3000.00);
    expect($compra->fresh()->saldo_pendiente)->toBe(7000.0);
});

test('rechaza un pago de compra superior al saldo sin generar movimientos', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10);
    $compra->update(['gestionar_pagos' => true]);
    crearCajaAbiertaCompra($this->sucursal);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'medio_pago' => 'efectivo',
        'monto' => 2500,
    ]);

    expect(fn () => app(CompraController::class)->pagar($request, $compra))
        ->toThrow(ValidationException::class);

    expect(DB::table('compra_pagos')->count())->toBe(0);
    expect(DB::table('caja_movimientos')->count())->toBe(0);
});

test('no permite pagar una compra si la sucursal no tiene caja abierta', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10);
    $compra->update(['gestionar_pagos' => true]);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'medio_pago' => 'tarjeta',
        'monto' => 500,
    ]);

    expect(fn () => app(CompraController::class)->pagar($request, $compra))
        ->toThrow(ValidationException::class);

    expect(DB::table('compra_pagos')->count())->toBe(0);
    expect(DB::table('caja_movimientos')->count())->toBe(0);
});


test('anula compra pagada con devolución parcial y crédito a favor sin borrar el pago original', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 10, 20, 1000);
    $compra->update(['gestionar_pagos' => true]);
    $apertura = crearCajaAbiertaCompra($this->sucursal);
    $pago = $compra->pagos()->create([
        'sucursal_id' => $this->sucursal->id,
        'caja_apertura_id' => $apertura->id,
        'fecha' => now()->toDateString(),
        'medio_pago' => 'transferencia',
        'monto' => 6000,
    ]);
    $apertura->movimientos()->create([
        'tipo' => 'egreso', 'concepto' => 'Pago original', 'medio_pago' => 'transferencia',
        'monto' => 6000, 'referencia_tipo' => 'compra_pago', 'referencia_id' => $pago->id,
    ]);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'monto_devuelto' => 2000,
        'credito_generado' => 4000,
        'medio_pago' => 'transferencia',
        'observaciones' => 'Devolución parcial',
    ], 'POST');

    app(CompraController::class)->anularConDevolucion($request, $compra);

    expect((bool) $compra->fresh()->estado)->toBeFalse();
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(10);
    expect(DB::table('compra_pagos')->where('compra_id', $compra->id)->count())->toBe(1);
    expect((float) DB::table('proveedor_creditos')->value('saldo'))->toBe(4000.00);
    expect(DB::table('caja_movimientos')->where('referencia_tipo', 'compra_pago')->where('tipo', 'egreso')->count())->toBe(1);
    expect(DB::table('caja_movimientos')->where('referencia_tipo', 'compra_devolucion')->where('tipo', 'ingreso')->count())->toBe(1);
    expect((float) DB::table('caja_movimientos')->where('referencia_tipo', 'compra_devolucion')->value('monto'))->toBe(2000.00);
});

test('permite anular con crédito total sin caja abierta y no crea movimiento de caja', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10, 1000);
    $compra->update(['gestionar_pagos' => true]);
    $compra->pagos()->create([
        'sucursal_id' => $this->sucursal->id,
        'caja_apertura_id' => 1,
        'fecha' => now()->toDateString(),
        'medio_pago' => 'efectivo',
        'monto' => 2000,
    ]);

    $request = requestCompra([
        'fecha' => now()->toDateString(),
        'monto_devuelto' => 0,
        'credito_generado' => 2000,
    ]);

    app(CompraController::class)->anularConDevolucion($request, $compra);

    expect((bool) $compra->fresh()->estado)->toBeFalse();
    expect((float) DB::table('proveedor_creditos')->value('saldo'))->toBe(2000.00);
    expect(DB::table('caja_movimientos')->count())->toBe(0);
});

test('aplica crédito de proveedor a otra compra sin generar movimientos de caja', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $origen = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 20, 1000);
    $destino = crearCompraExistente($proveedor, $this->sucursal, $producto, 5, 25, 1000);
    $destino->update(['gestionar_pagos' => true]);

    $devolucion = \App\Models\CompraDevolucion::create([
        'compra_id' => $origen->id, 'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->toDateString(), 'monto_devuelto' => 0, 'credito_generado' => 3000,
    ]);
    $credito = \App\Models\ProveedorCredito::create([
        'proveedor_id' => $proveedor->id, 'compra_id' => $origen->id,
        'compra_devolucion_id' => $devolucion->id, 'fecha' => now()->toDateString(),
        'monto' => 3000, 'saldo' => 3000,
    ]);

    $request = requestCompra([
        'proveedor_credito_id' => $credito->id,
        'monto' => 2500,
        'fecha' => now()->toDateString(),
    ]);

    app(CompraController::class)->aplicarCredito($request, $destino);

    expect($destino->fresh()->saldo_pendiente)->toBe(2500.0);
    expect((float) $credito->fresh()->saldo)->toBe(500.00);
    expect(DB::table('caja_movimientos')->count())->toBe(0);
});



test('rechaza anular si devolución y crédito no cubren exactamente los pagos', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10, 1000);
    $compra->update(['gestionar_pagos' => true]);
    $apertura = crearCajaAbiertaCompra($this->sucursal);
    $compra->pagos()->create([
        'sucursal_id' => $this->sucursal->id, 'caja_apertura_id' => $apertura->id,
        'fecha' => now()->toDateString(), 'medio_pago' => 'efectivo', 'monto' => 2000,
    ]);

    $request = requestCompra([
        'fecha' => now()->toDateString(), 'monto_devuelto' => 1500,
        'credito_generado' => 400,
        'medio_pago' => 'efectivo',
    ]);

    expect(fn () => app(CompraController::class)->anularConDevolucion($request, $compra))
        ->toThrow(ValidationException::class);
    expect((bool) $compra->fresh()->estado)->toBeTrue();
    expect(obtenerStockSucursal($this->sucursal, $producto))->toBe(10);
    expect(DB::table('compra_devoluciones')->count())->toBe(0);
    expect(DB::table('proveedor_creditos')->count())->toBe(0);
});

test('no permite devolver dinero si no hay una caja abierta en la sucursal de la compra', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $compra = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 10, 1000);
    $compra->update(['gestionar_pagos' => true]);
    $compra->pagos()->create([
        'sucursal_id' => $this->sucursal->id, 'caja_apertura_id' => 1,
        'fecha' => now()->toDateString(), 'medio_pago' => 'efectivo', 'monto' => 2000,
    ]);

    $request = requestCompra([
        'fecha' => now()->toDateString(), 'monto_devuelto' => 2000,
        'credito_generado' => 0, 'medio_pago' => 'efectivo',
    ]);

    expect(fn () => app(CompraController::class)->anularConDevolucion($request, $compra))
        ->toThrow(ValidationException::class);
    expect((bool) $compra->fresh()->estado)->toBeTrue();
    expect(DB::table('compra_devoluciones')->count())->toBe(0);
});



test('el saldo de una compra descuenta el crédito antes de aceptar nuevos pagos', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);
    $origen = crearCompraExistente($proveedor, $this->sucursal, $producto, 2, 20, 1000);
    $destino = crearCompraExistente($proveedor, $this->sucursal, $producto, 5, 25, 1000);
    $destino->update(['gestionar_pagos' => true]);

    $devolucion = \App\Models\CompraDevolucion::create([
        'compra_id' => $origen->id, 'sucursal_id' => $this->sucursal->id,
        'fecha' => now()->toDateString(), 'monto_devuelto' => 0, 'credito_generado' => 3000,
    ]);
    $credito = \App\Models\ProveedorCredito::create([
        'proveedor_id' => $proveedor->id, 'compra_id' => $origen->id,
        'compra_devolucion_id' => $devolucion->id, 'fecha' => now()->toDateString(),
        'monto' => 3000, 'saldo' => 3000,
    ]);
    $credito->aplicaciones()->create([
        'compra_id' => $destino->id, 'fecha' => now()->toDateString(), 'monto' => 2500,
    ]);
    $credito->decrement('saldo', 2500);
    crearCajaAbiertaCompra($this->sucursal);

    $request = requestCompra([
        'fecha' => now()->toDateString(), 'medio_pago' => 'efectivo', 'monto' => 3000,
    ]);

    expect(fn () => app(CompraController::class)->pagar($request, $destino))
        ->toThrow(ValidationException::class);
    expect(DB::table('compra_pagos')->count())->toBe(0);
    expect($destino->fresh()->saldo_pendiente)->toBe(2500.0);
});


test('filtra los créditos de proveedores por el período seleccionado en la cuenta corriente', function () {
    [$categoria, $proveedor] = crearDatosCompra();
    $producto = crearProductoCompra($categoria, $proveedor);

    $compraAnterior = crearCompraExistente($proveedor, $this->sucursal, $producto, 1, 10);
    $compraEnPeriodo = crearCompraExistente($proveedor, $this->sucursal, $producto, 1, 10);
    $compraAnterior->update(['gestionar_pagos' => true]);
    $compraEnPeriodo->update(['gestionar_pagos' => true]);

    $devolucionAnterior = \\App\\Models\\CompraDevolucion::create([
        'compra_id' => $compraAnterior->id, 'sucursal_id' => $this->sucursal->id,
        'fecha' => '2026-11-15', 'monto_devuelto' => 0, 'credito_generado' => 1000,
    ]);
    $devolucionEnPeriodo = \\App\\Models\\CompraDevolucion::create([
        'compra_id' => $compraEnPeriodo->id, 'sucursal_id' => $this->sucursal->id,
        'fecha' => '2026-12-15', 'monto_devuelto' => 0, 'credito_generado' => 2000,
    ]);

    \\App\\Models\\ProveedorCredito::create([
        'proveedor_id' => $proveedor->id, 'compra_id' => $compraAnterior->id,
        'compra_devolucion_id' => $devolucionAnterior->id, 'fecha' => '2026-11-15',
        'monto' => 1000, 'saldo' => 1000,
    ]);
    $creditoEnPeriodo = \\App\\Models\\ProveedorCredito::create([
        'proveedor_id' => $proveedor->id, 'compra_id' => $compraEnPeriodo->id,
        'compra_devolucion_id' => $devolucionEnPeriodo->id, 'fecha' => '2026-12-15',
        'monto' => 2000, 'saldo' => 2000,
    ]);

    $vista = app(\\App\\Http\\Controllers\\Tenant\\CuentaCorrienteProveedorController::class)
        ->index(\\Illuminate\\Http\\Request::create('/cuenta-corriente', 'GET', [
            'desde' => '2026-12-01', 'hasta' => '2026-12-31',
        ]), $proveedor);

    $creditos = $vista->getData()['creditos'];
    expect($creditos)->toHaveCount(1);
    expect($creditos->first()->id)->toBe($creditoEnPeriodo->id);
    expect($vista->getData()['totalCreditoGenerado'])->toBe(2000.0);
    expect($vista->getData()['creditoDisponible'])->toBe(2000.0);
});
