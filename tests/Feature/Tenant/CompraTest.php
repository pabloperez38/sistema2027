
<?php

use App\Http\Controllers\Tenant\CompraController;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\Producto;
use App\Models\Compra;
use App\Models\CompraDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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

    $schema->create('productos', function ($table) {
        $table->id();
        $table->foreignId('categoria_id')->constrained('categorias');
        $table->string('codigo')->nullable();
        $table->string('nombre');
        $table->string('slug');
        $table->decimal('precio_compra', 12, 2)->default(0);
        $table->decimal('precio_venta', 12, 2);
        $table->foreignId('proveedor_id')->nullable()->constrained('proveedores');
        $table->integer('stock')->default(0);
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('compras', function ($table) {
        $table->id();
        $table->foreignId('proveedor_id')->constrained('proveedores');
        $table->date('fecha');
        $table->string('tipo_comprobante')->nullable();
        $table->string('numero_comprobante')->nullable();
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->decimal('impuestos', 12, 2)->default(0);
        $table->decimal('total', 12, 2)->default(0);
        $table->text('observaciones')->nullable();
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('compra_detalles', function ($table) {
        $table->id();
        $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
        $table->foreignId('producto_id')->constrained('productos');
        $table->unsignedInteger('cantidad');
        $table->decimal('precio_unitario', 12, 2);
        $table->decimal('descuento', 12, 2)->default(0);
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->timestamps();
    });
});

test('registrar una compra aumenta correctamente el stock', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bebidas',
        'slug' => 'bebidas',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor de prueba',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST001',
        'nombre' => 'Gaseosa',
        'slug' => 'gaseosa-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    // Ejecutar el método REAL del controlador.
    $controller = app(CompraController::class);
    $response = $controller->store($request);

    // Comprobar el stock.
    expect($producto->fresh()->stock)->toBe(15);

    // Comprobar la compra.
    expect(Compra::count())->toBe(1);

    expect((float) Compra::first()->total)->toBe(10000.00);

    // Comprobar el detalle.
    expect(CompraDetalle::count())->toBe(1);

    expect(CompraDetalle::first()->cantidad)->toBe(10);

    expect($response->getStatusCode())->toBe(302);
});


test('aplica correctamente el descuento general de una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Almacén',
        'slug' => 'almacen',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor descuento',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST002',
        'nombre' => 'Arroz',
        'slug' => 'arroz-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    $controller = app(CompraController::class);
    $response = $controller->store($request);

    $compra = Compra::first();

    // Subtotal: 10.000
    expect((float) $compra->subtotal)->toBe(10000.00);

    // Descuento general: 2.000
    expect((float) $compra->descuento)->toBe(2000.00);

    // Total: 10.000 - 2.000 = 8.000
    expect((float) $compra->total)->toBe(8000.00);

    // El stock también debe aumentar.
    expect($producto->fresh()->stock)->toBe(15);

    expect($response->getStatusCode())->toBe(302);
});

test('calcula correctamente los impuestos generales de una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Lácteos',
        'slug' => 'lacteos',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor impuestos',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST003',
        'nombre' => 'Leche',
        'slug' => 'leche-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    $controller = app(CompraController::class);
    $response = $controller->store($request);

    $compra = Compra::first();

    // Subtotal: 10.000
    expect((float) $compra->subtotal)->toBe(10000.00);

    // Descuento: 1.000
    expect((float) $compra->descuento)->toBe(1000.00);

    // Impuestos: 2.000
    expect((float) $compra->impuestos)->toBe(2000.00);

    // Total: 10.000 - 1.000 + 2.000 = 11.000
    expect((float) $compra->total)->toBe(11000.00);

    // Stock inicial 5 + 10 unidades compradas.
    expect($producto->fresh()->stock)->toBe(15);

    expect($response->getStatusCode())->toBe(302);
});

test('rechaza una compra cuyo descuento supera el subtotal', function () {

    $categoria = Categoria::create([
        'nombre' => 'Limpieza',
        'slug' => 'limpieza',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor de limpieza',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST004',
        'nombre' => 'Detergente',
        'slug' => 'detergente-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        $this->fail('La compra debería haber sido rechazada.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('descuento');
    }

    // No debe haberse guardado ninguna compra.
    expect(Compra::count())->toBe(0);

    // El stock debe permanecer sin cambios.
    expect($producto->fresh()->stock)->toBe(5);
});

test('actualiza una compra y ajusta el stock según la diferencia de cantidades', function () {

    $categoria = Categoria::create([
        'nombre' => 'Electrónica',
        'slug' => 'electronica',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor actualización',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST005',
        'nombre' => 'Mouse',
        'slug' => 'mouse-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 15,
        'estado' => true,
    ]);

    // Compra original: 10 unidades.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    // El stock ya incluye las 10 unidades de la compra original.
    // Ahora modificamos la compra para que sean 15 unidades.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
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
    ]);

    $controller = app(CompraController::class);
    $response = $controller->update($request, $compra);

    // Stock anterior: 15.
    // Diferencia: +5.
    // Stock final: 20.
    expect($producto->fresh()->stock)->toBe(20);

    // Comprobar importes actualizados.
    expect((float) $compra->fresh()->subtotal)->toBe(18000.00);
    expect((float) $compra->fresh()->total)->toBe(18000.00);

    // Comprobar que se reemplazó el detalle.
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->cantidad)->toBe(15);

    // Redirección al detalle de la compra.
    expect($response->getStatusCode())->toBe(302);
});

test('reduce las cantidades de una compra y descuenta la diferencia del stock', function () {

    $categoria = Categoria::create([
        'nombre' => 'Perfumería',
        'slug' => 'perfumeria',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor perfumería',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST006',
        'nombre' => 'Jabón',
        'slug' => 'jabon-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 20,
        'estado' => true,
    ]);

    // Compra original de 15 unidades.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 15000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 15000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 15,
        'precio_unitario' => 1000,
        'subtotal' => 15000,
    ]);

    // Modificamos la compra: ahora son solamente 8 unidades.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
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
    ]);

    $controller = app(CompraController::class);
    $response = $controller->update($request, $compra);

    // Stock anterior: 20.
    // Diferencia: -7.
    // Stock final: 13.
    expect($producto->fresh()->stock)->toBe(13);

    // Comprobar importes.
    expect((float) $compra->fresh()->subtotal)->toBe(8000.00);
    expect((float) $compra->fresh()->total)->toBe(8000.00);

    // Comprobar el detalle actualizado.
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->cantidad)->toBe(8);

    expect($response->getStatusCode())->toBe(302);
});

test('rechaza reducir una compra cuando no hay stock suficiente', function () {

    $categoria = Categoria::create([
        'nombre' => 'Accesorios',
        'slug' => 'accesorios',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor accesorios',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST007',
        'nombre' => 'Cable USB',
        'slug' => 'cable-usb-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 15000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 15000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 15,
        'precio_unitario' => 1000,
        'subtotal' => 15000,
    ]);

    // Intentamos reducir la compra de 15 a 3 unidades.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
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
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        $this->fail('La modificación debería haber sido rechazada.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles');
    }

    // El stock debe permanecer intacto.
    expect($producto->fresh()->stock)->toBe(5);

    // La compra debe conservar sus 15 unidades originales.
    expect($compra->fresh()->detalles()->first()->cantidad)->toBe(15);

    expect((float) $compra->fresh()->total)->toBe(15000.00);
});

test('anula una compra y descuenta del stock las unidades compradas', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST008',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 15,
        'estado' => true,
    ]);

    // Compra registrada de 10 unidades.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    // Anular la compra.
    $controller = app(CompraController::class);
    $response = $controller->destroy($compra);

    // Stock: 15 - 10 = 5.
    expect($producto->fresh()->stock)->toBe(5);

    // La compra debe quedar anulada.
    expect((int) $compra->fresh()->estado)->toBe(0);

    // El registro debe conservarse.
    expect(Compra::count())->toBe(1);

    // Los detalles también deben conservarse.
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);

    expect($response->getStatusCode())->toBe(302);
});
test('no descuenta nuevamente el stock al anular una compra ya anulada', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST009',
        'nombre' => 'Plato',
        'slug' => 'plato-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    $controller = app(CompraController::class);

    // Primera anulación.
    $controller->destroy($compra);

    expect($producto->fresh()->stock)->toBe(5);

    // Segunda anulación: no debe modificar nuevamente el stock.
    $controller->destroy($compra->fresh());

    expect($producto->fresh()->stock)->toBe(5);

    // La compra sigue anulada y se conserva.
    expect((int) $compra->fresh()->estado)->toBe(0);
    expect(Compra::count())->toBe(1);
});


test('no permite editar una compra anulada', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST010',
        'nombre' => 'Taza',
        'slug' => 'taza-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    // Crear una compra que ya está anulada.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => false,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    // Intentar modificar la compra anulada.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 15,
                'precio_unitario' => 1200,
            ],
        ],
    ]);

    $controller = app(CompraController::class);
    $response = $controller->update($request, $compra);

    // Debe redirigir al listado.
    expect($response->getStatusCode())->toBe(302);

    expect($response->headers->get('Location'))
        ->toContain('compras');

    // El stock debe permanecer igual.
    expect($producto->fresh()->stock)->toBe(5);

    // La compra debe continuar anulada.
    expect((int) $compra->fresh()->estado)->toBe(0);

    // Los datos originales deben conservarse.
    expect((float) $compra->fresh()->total)->toBe(10000.0);

    // Los detalles tampoco deben modificarse.
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->cantidad)
        ->toBe(10);
});

test('actualiza correctamente el proveedor de una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedorOriginal = Proveedor::create([
        'nombre' => 'Proveedor original',
    ]);

    $proveedorNuevo = Proveedor::create([
        'nombre' => 'Proveedor nuevo',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST011',
        'nombre' => 'Botella',
        'slug' => 'botella-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedorOriginal->id,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedorOriginal->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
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
    ]);

    $controller = app(CompraController::class);
    $controller->update($request, $compra);

    // Debe guardar el nuevo proveedor.
    expect($compra->fresh()->proveedor_id)
        ->toBe($proveedorNuevo->id);

    // El stock no debe cambiar porque la cantidad es la misma.
    expect($producto->fresh()->stock)->toBe(15);

    // El importe debe conservarse.
    expect((float) $compra->fresh()->total)->toBe(10000.0);

    // Debe conservar un solo detalle.
    expect(CompraDetalle::where('compra_id', $compra->id)->count())
        ->toBe(1);
});

test('al editar una compra permite quitar y agregar productos ajustando el stock', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $productoA = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST012A',
        'nombre' => 'Producto A',
        'slug' => 'producto-a-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 15,
        'estado' => true,
    ]);

    $productoB = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST012B',
        'nombre' => 'Producto B',
        'slug' => 'producto-b-test',
        'precio_compra' => 2000,
        'precio_venta' => 3000,
        'proveedor_id' => $proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    // Compra original: 10 unidades del producto A.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'subtotal' => 10000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 10000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $productoA->id,
        'cantidad' => 10,
        'precio_unitario' => 1000,
        'subtotal' => 10000,
    ]);

    // Editar: quitar A y agregar 8 unidades de B.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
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
    ]);

    $controller = app(CompraController::class);
    $controller->update($request, $compra);

    // Al quitar A, se descuentan las 10 unidades.
    expect($productoA->fresh()->stock)->toBe(5);

    // Al agregar B, se suman las 8 unidades.
    expect($productoB->fresh()->stock)->toBe(13);

    // La compra debe tener solamente el producto B.
    expect(CompraDetalle::where('compra_id', $compra->id)->count())
        ->toBe(1);

    expect(CompraDetalle::where('compra_id', $compra->id)->first()->producto_id)
        ->toBe($productoB->id);

    // El nuevo total debe ser 8 x 2000 = 16000.
    expect((float) $compra->fresh()->total)->toBe(16000.0);
});

test('rechaza registrar una compra con cantidad cero', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST013',
        'nombre' => 'Taza',
        'slug' => 'taza-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 0,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.cantidad');
    }

    // No debe modificar el stock.
    expect($producto->fresh()->stock)->toBe(10);

    // No debe guardar ninguna compra.
    expect(Compra::count())->toBe(0);

    // No debe guardar detalles.
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con cantidad negativa', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST014',
        'nombre' => 'Plato',
        'slug' => 'plato-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => -5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.cantidad');
    }

    expect($producto->fresh()->stock)->toBe(10);
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con precio unitario negativo', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST015',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => -1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.precio_unitario');
    }

    // El stock no debe modificarse.
    expect($producto->fresh()->stock)->toBe(10);

    // No debe registrarse ninguna compra ni detalle.
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con descuento general negativo', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST016',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('descuento');
    }

    // El stock debe permanecer sin cambios.
    expect($producto->fresh()->stock)->toBe(10);

    // No debe registrarse la compra ni sus detalles.
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con impuestos negativos', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST017',
        'nombre' => 'Botella',
        'slug' => 'botella-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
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

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('impuestos');
    }

    expect($producto->fresh()->stock)->toBe(10);
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con un proveedor inexistente', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST018',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => 9999,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('proveedor_id');
    }

    // El stock debe permanecer igual.
    expect($producto->fresh()->stock)->toBe(10);

    // No debe guardarse ninguna compra ni detalle.
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra con un producto inexistente', function () {

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => now()->toDateString(),
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => 9999,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.producto_id');
    }

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza registrar una compra sin fecha', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST020',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('fecha');
    }

    expect($producto->fresh()->stock)->toBe(10);
    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
});

test('rechaza actualizar una compra con cantidad cero', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST021',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 0,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.cantidad');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->total)->toBe(5000);
});
test('rechaza actualizar una compra con precio unitario negativo', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST022',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => -100,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.precio_unitario');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->total)->toBe(5000);
});
test('rechaza actualizar una compra con descuento general negativo', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST023',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('descuento');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->total)->toBe(5000);
});
test('rechaza actualizar una compra con impuestos negativos', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST024',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('impuestos');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->total)->toBe(5000);
});
test('rechaza actualizar una compra con un proveedor inexistente', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor original',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST025',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => 9999,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('proveedor_id');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->proveedor_id)->toBe($proveedor->id);
    expect($compra->fresh()->total)->toBe(5000);
});
test('rechaza actualizar una compra con un producto inexistente', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor original',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST026',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 5000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 5000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 5,
        'precio_unitario' => 1000,
        'subtotal' => 5000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => 9999,
                'cantidad' => 5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.producto_id');
    }

    expect($producto->fresh()->stock)->toBe(15);
    expect($compra->fresh()->total)->toBe(5000);
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(1);
    expect(CompraDetalle::where('compra_id', $compra->id)->first()->producto_id)
        ->toBe($producto->id);
});


test('al anular una compra con varios productos descuenta correctamente el stock de cada uno', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor bazar',
    ]);

    $producto1 = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST027A',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 15,
        'estado' => true,
    ]);

    $producto2 = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST027B',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test',
        'precio_compra' => 500,
        'precio_venta' => 800,
        'stock' => 20,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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

    $controller = app(CompraController::class);

    // Anular la compra
    $controller->destroy($compra);

    // Verificar el stock de cada producto
    expect($producto1->fresh()->stock)->toBe(10);
    expect($producto2->fresh()->stock)->toBe(16);

    // Verificar que la compra quedó anulada
    expect((bool) $compra->fresh()->estado)->toBeFalse();

    // Verificar que los detalles se conservaron
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(2);
});

test('no permite anular una compra cuando no hay stock suficiente', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 28',
    ]);

    $producto1 = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST028A',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test-28',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $producto2 = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST028B',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test-28',
        'precio_compra' => 500,
        'precio_venta' => 800,
        'stock' => 2,
        'estado' => true,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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

    $controller = app(CompraController::class);

    try {
        $controller->destroy($compra);
        test()->fail('Se esperaba una excepción de validación por falta de stock.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('stock');
    }

    // Ningún producto debe haber sufrido modificaciones
    expect($producto1->fresh()->stock)->toBe(10);
    expect($producto2->fresh()->stock)->toBe(2);

    // La compra debe continuar activa
    expect((bool) $compra->fresh()->estado)->toBeTrue();

    // Los detalles deben conservarse
    expect(CompraDetalle::where('compra_id', $compra->id)->count())->toBe(2);
});

test('no permite registrar una compra sin productos', function () {

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 29',
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);

        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles');
    }

    // No debe haberse registrado ninguna compra
    expect(Compra::count())->toBe(0);

    // No debe haberse creado ningún detalle
    expect(CompraDetalle::count())->toBe(0);
});

test('no permite registrar una compra con cantidad decimal', function () {

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 30',
    ]);

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST030',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test-30',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 1.5,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('detalles.0.cantidad');
    }

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
    expect($producto->fresh()->stock)->toBe(10);
});

test('no permite registrar una compra sin proveedor', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST031',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test-31',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'fecha' => '2026-12-17',
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->store($request);
        test()->fail('Se esperaba una excepción de validación.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        expect($e->errors())->toHaveKey('proveedor_id');
    }

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
    expect($producto->fresh()->stock)->toBe(10);
});

test('permite registrar el mismo producto en varios renglones de una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 32',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST032',
        'nombre' => 'Jarra',
        'slug' => 'jarra-test-32',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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

    $controller = app(CompraController::class);
    $response = $controller->store($request);

    // Stock inicial: 10.
    // Unidades compradas: 2 + 3.
    expect($producto->fresh()->stock)->toBe(15);

    // Deben conservarse los dos renglones.
    expect(CompraDetalle::count())->toBe(2);

    // Cada renglón debe conservar su precio.
    $detalles = CompraDetalle::orderBy('id')->get();

    expect($detalles[0]->cantidad)->toBe(2);
    expect((float) $detalles[0]->precio_unitario)->toBe(1000.00);

    expect($detalles[1]->cantidad)->toBe(3);
    expect((float) $detalles[1]->precio_unitario)->toBe(1200.00);

    // Total: (2 x 1000) + (3 x 1200) = 5600.
    expect((float) Compra::first()->total)->toBe(5600.00);

    expect($response->getStatusCode())->toBe(302);
});
test('rechaza actualizar una compra cuyo descuento supera el subtotal', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 33',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST033',
        'nombre' => 'Taza',
        'slug' => 'taza-test-33',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    // Creamos una compra inicial.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 2000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 2000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 2,
        'precio_unitario' => 1000,
        'subtotal' => 2000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 2500,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    try {
        $controller->update($request, $compra);
    } catch (\Illuminate\Validation\ValidationException $e) {
        // Esperamos que rechace el descuento.
    }

    // La compra debe conservar sus valores originales.
    expect((float) $compra->fresh()->total)->toBe(2000.00);
    expect((float) $compra->fresh()->descuento)->toBe(0.00);

    // El stock debe permanecer sin cambios.
    expect($producto->fresh()->stock)->toBe(10);

    // El detalle original debe conservarse.
    expect(CompraDetalle::count())->toBe(1);
});
test('actualiza una compra con productos repetidos y ajusta correctamente el stock', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 34',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST034',
        'nombre' => 'Plato',
        'slug' => 'plato-test-34',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => true,
    ]);

    // Compra original: 2 unidades.
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 2000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 2000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 2,
        'precio_unitario' => 1000,
        'subtotal' => 2000,
    ]);

    // Simulamos que las 2 unidades de la compra original ya se sumaron al stock.
    $producto->increment('stock', 2);

    // Ahora editamos la compra y agregamos el mismo producto en dos renglones.
    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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
    ]);

    $controller = app(CompraController::class);
    $response = $controller->update($request, $compra);

    // Stock inicial: 10 + 2 unidades originales.
    // Nueva compra: 3 + 2 unidades.
    expect($producto->fresh()->stock)->toBe(15);

    // Deben conservarse los dos renglones.
    expect(CompraDetalle::count())->toBe(2);

    $detalles = CompraDetalle::orderBy('id')->get();

    expect($detalles[0]->cantidad)->toBe(3);
    expect((float) $detalles[0]->precio_unitario)->toBe(1000.00);

    expect($detalles[1]->cantidad)->toBe(2);
    expect((float) $detalles[1]->precio_unitario)->toBe(1200.00);

    // Total: (3 x 1000) + (2 x 1200) = 5400.
    expect((float) $compra->fresh()->total)->toBe(5400.00);

    expect($response->getStatusCode())->toBe(302);
});
test('rechaza registrar una compra con un producto inactivo', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 35',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST035',
        'nombre' => 'Producto inactivo',
        'slug' => 'producto-inactivo-35',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 10,
        'estado' => false,
    ]);

    $request = Request::create('/compras', 'POST', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1000,
            ],
        ],
    ]);

    $controller = app(CompraController::class);

    expect(fn () => $controller->store($request))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    expect(Compra::count())->toBe(0);
    expect(CompraDetalle::count())->toBe(0);
    expect($producto->fresh()->stock)->toBe(10);
});
test('permite conservar un producto inactivo al editar una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 36',
    ]);

    $producto = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST036',
        'nombre' => 'Vaso',
        'slug' => 'vaso-test-36',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 12,
        'estado' => false,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 2000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 2000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $producto->id,
        'cantidad' => 2,
        'precio_unitario' => 1000,
        'subtotal' => 2000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-18',
        'descuento' => 0,
        'impuestos' => 0,
        'detalles' => [
            [
                'producto_id' => $producto->id,
                'cantidad' => 2,
                'precio_unitario' => 1100,
            ],
        ],
    ]);

    $controller = app(CompraController::class);
    $response = $controller->update($request, $compra);

    expect($response->getStatusCode())->toBe(302);
    expect((float) $compra->fresh()->total)->toBe(2200.00);
    expect(CompraDetalle::count())->toBe(1);
    expect((float) CompraDetalle::first()->precio_unitario)->toBe(1100.00);
    expect($producto->fresh()->stock)->toBe(12);
});
test('rechaza agregar un producto inactivo nuevo al actualizar una compra', function () {

    $categoria = Categoria::create([
        'nombre' => 'Bazar',
        'slug' => 'bazar',
        'estado' => true,
    ]);

    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor prueba 37',
    ]);

    $productoOriginal = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST037A',
        'nombre' => 'Plato',
        'slug' => 'plato-test-37',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stock' => 12,
        'estado' => true,
    ]);

    $productoInactivo = Producto::create([
        'categoria_id' => $categoria->id,
        'codigo' => 'TEST037B',
        'nombre' => 'Vaso inactivo',
        'slug' => 'vaso-inactivo-37',
        'precio_compra' => 800,
        'precio_venta' => 1200,
        'stock' => 10,
        'estado' => false,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
        'subtotal' => 2000,
        'descuento' => 0,
        'impuestos' => 0,
        'total' => 2000,
        'estado' => true,
    ]);

    CompraDetalle::create([
        'compra_id' => $compra->id,
        'producto_id' => $productoOriginal->id,
        'cantidad' => 2,
        'precio_unitario' => 1000,
        'subtotal' => 2000,
    ]);

    $request = Request::create('/compras/' . $compra->id, 'PUT', [
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-12-17',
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
    ]);

    $controller = app(CompraController::class);

    expect(fn () => $controller->update($request, $compra))
        ->toThrow(\Illuminate\Validation\ValidationException::class);

    // La compra debe permanecer sin modificaciones.
    expect((float) $compra->fresh()->total)->toBe(2000.00);
    expect(CompraDetalle::count())->toBe(1);

    // Ningún stock debe modificarse.
    expect($productoOriginal->fresh()->stock)->toBe(12);
    expect($productoInactivo->fresh()->stock)->toBe(10);
});