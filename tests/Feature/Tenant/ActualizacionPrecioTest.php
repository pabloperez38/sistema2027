<?php

use App\Http\Controllers\Tenant\ActualizacionPrecioController;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        $table->timestamps();
    });

    $schema->create('proveedores', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->timestamps();
    });

    $schema->create('productos', function ($table) {
        $table->id();
        $table->foreignId('categoria_id')
            ->constrained('categorias')
            ->cascadeOnDelete();

        $table->string('codigo')->nullable()->unique();
        $table->string('nombre');
        $table->string('slug')->unique();

        $table->foreignId('proveedor_id')
            ->nullable()
            ->constrained('proveedores')
            ->nullOnDelete();

        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('listas_precios', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('lista_precio_producto', function ($table) {
        $table->id();

        $table->foreignId('lista_precio_id')
            ->constrained('listas_precios')
            ->cascadeOnDelete();

        $table->foreignId('producto_id')
            ->constrained('productos')
            ->cascadeOnDelete();

        $table->decimal('precio', 10, 2);
        $table->timestamps();

        $table->unique(['lista_precio_id', 'producto_id']);
    });

    $this->categoria = Categoria::create([
        'nombre' => 'Electrónica',
    ]);

    $this->otraCategoria = Categoria::create([
        'nombre' => 'Informática',
    ]);

    $this->proveedor = Proveedor::create([
        'nombre' => 'Proveedor A',
    ]);

    $this->otroProveedor = Proveedor::create([
        'nombre' => 'Proveedor B',
    ]);

    $this->listaMinorista = DB::table('listas_precios')->insertGetId([
        'nombre' => 'Minorista',
        'estado' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->listaMayorista = DB::table('listas_precios')->insertGetId([
        'nombre' => 'Mayorista',
        'estado' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->producto = crearProducto([
        'nombre' => 'Teclado',
        'slug' => 'teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
    ]);

    $this->productoDos = crearProducto([
        'nombre' => 'Mouse',
        'slug' => 'mouse',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
    ]);

    $this->productoTres = crearProducto([
        'nombre' => 'Monitor',
        'slug' => 'monitor',
        'categoria_id' => $this->otraCategoria->id,
        'proveedor_id' => $this->otroProveedor->id,
    ]);

    // Cada producto tiene precio en ambas listas.
    crearPrecio($this->listaMinorista, $this->producto->id, 1000);
    crearPrecio($this->listaMayorista, $this->producto->id, 800);

    crearPrecio($this->listaMinorista, $this->productoDos->id, 2000);
    crearPrecio($this->listaMayorista, $this->productoDos->id, 1600);

    crearPrecio($this->listaMinorista, $this->productoTres->id, 3000);
    crearPrecio($this->listaMayorista, $this->productoTres->id, 2400);
});

afterEach(function () {
    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});


/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function crearProducto(array $datos = []): Producto
{
    static $contador = 0;
    $contador++;

    return Producto::create(array_merge([
        'categoria_id' => 1,
        'codigo' => 'COD-' . $contador,
        'nombre' => 'Producto ' . $contador,
        'slug' => 'producto-' . $contador,
        'proveedor_id' => null,
        'estado' => true,
    ], $datos));
}

function crearPrecio(int $listaId, int $productoId, float $precio): void
{
    DB::table('lista_precio_producto')->insert([
        'lista_precio_id' => $listaId,
        'producto_id' => $productoId,
        'precio' => $precio,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function obtenerPrecio(int $listaId, int $productoId): float
{
    return (float) DB::table('lista_precio_producto')
        ->where('lista_precio_id', $listaId)
        ->where('producto_id', $productoId)
        ->value('precio');
}


/*
|--------------------------------------------------------------------------
| INDEX
|--------------------------------------------------------------------------
*/

it('muestra la pantalla de actualización de precios', function () {

    $controller = new ActualizacionPrecioController();

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.actualizacion-precios.index');

    expect($response->getData()['proveedores'])
        ->toHaveCount(2);

    expect($response->getData()['categorias'])
        ->toHaveCount(2);
});


it('muestra proveedores y categorías ordenados por nombre', function () {

    Proveedor::create(['nombre' => 'AAA Proveedor']);
    Categoria::create(['nombre' => 'AAA Categoría']);

    $controller = new ActualizacionPrecioController();

    $response = $controller->index();

    expect($response->getData()['proveedores']->first()->nombre)
        ->toBe('AAA Proveedor');

    expect($response->getData()['categorias']->first()->nombre)
        ->toBe('AAA Categoría');
});


/*
|--------------------------------------------------------------------------
| PREVISUALIZAR
|--------------------------------------------------------------------------
*/


it('previsualiza correctamente un aumento en todas las listas', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(6);

    // Teclado
    expect((float) $productos->firstWhere(
        fn($item) => $item->producto_id == $this->producto->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(1100.0);

    expect((float) $productos->firstWhere(
        fn($item) => $item->producto_id == $this->producto->id
            && $item->lista_precio_id == $this->listaMayorista
    )->precio_nuevo)->toBe(880.0);

    // Mouse
    expect((float) $productos->firstWhere(
        fn($item) => $item->producto_id == $this->productoDos->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(2200.0);

    // Monitor
    expect((float) $productos->firstWhere(
        fn($item) => $item->producto_id == $this->productoTres->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(3300.0);
});



it('previsualiza correctamente una disminución en todas las listas', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(6);

    // Teclado - Minorista: 1000 - 10% = 900
    expect((float) $productos->first(
        fn($item) => $item->producto_id == $this->producto->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(900.0);

    // Teclado - Mayorista: 800 - 10% = 720
    expect((float) $productos->first(
        fn($item) => $item->producto_id == $this->producto->id
            && $item->lista_precio_id == $this->listaMayorista
    )->precio_nuevo)->toBe(720.0);

    // Mouse - Minorista: 2000 - 10% = 1800
    expect((float) $productos->first(
        fn($item) => $item->producto_id == $this->productoDos->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(1800.0);

    // Monitor - Minorista: 3000 - 10% = 2700
    expect((float) $productos->first(
        fn($item) => $item->producto_id == $this->productoTres->id
            && $item->lista_precio_id == $this->listaMinorista
    )->precio_nuevo)->toBe(2700.0);
});


it('previsualiza los precios de los productos de un proveedor específico', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'proveedor',
        'proveedor_id' => $this->proveedor->id,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(4);

    expect($productos->pluck('producto_id')->unique()->all())
        ->toContain($this->producto->id, $this->productoDos->id);

    expect($productos->pluck('producto_id')->all())
        ->not->toContain($this->productoTres->id);
});


it('previsualiza los precios de los productos de una categoría específica', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'categoria',
        'categoria_id' => $this->categoria->id,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(4);

    expect($productos->pluck('producto_id')->unique()->all())
        ->toContain($this->producto->id, $this->productoDos->id);

    expect($productos->pluck('producto_id')->all())
        ->not->toContain($this->productoTres->id);
});


it('no modifica los precios originales durante la previsualización', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 20,
    ]);

    $controller->previsualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(1000.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(800.0);
});


it('redondea correctamente los nuevos precios a dos decimales', function () {

    $producto = crearProducto([
        'nombre' => 'Producto decimal',
        'slug' => 'producto-decimal',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
    ]);

    crearPrecio($this->listaMinorista, $producto->id, 100.55);

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    $precio = $productos->firstWhere(
        'producto_id',
        $producto->id
    );

    expect((float) $precio->precio_nuevo)->toBe(110.61);
});


/*
|--------------------------------------------------------------------------
| ACTUALIZAR
|--------------------------------------------------------------------------
*/

it('actualiza todos los precios correctamente con un aumento', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(1100.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(880.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoDos->id))
        ->toBe(2200.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoDos->id))
        ->toBe(1760.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoTres->id))
        ->toBe(3300.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoTres->id))
        ->toBe(2640.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 6 precios correctamente en todas las listas.');
});


it('actualiza todos los precios correctamente con una disminución', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 10,
    ]);

    $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(900.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(720.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoDos->id))
        ->toBe(1800.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoDos->id))
        ->toBe(1440.0);
});


it('actualiza solamente los productos de un proveedor en todas las listas', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'proveedor',
        'proveedor_id' => $this->proveedor->id,
        'operacion' => 'aumentar',
        'porcentaje' => 20,
    ]);

    $response = $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(1200.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(960.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoDos->id))
        ->toBe(2400.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoDos->id))
        ->toBe(1920.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoTres->id))
        ->toBe(3000.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoTres->id))
        ->toBe(2400.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 4 precios correctamente en todas las listas.');
});


it('actualiza solamente los productos de una categoría en todas las listas', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'categoria',
        'categoria_id' => $this->categoria->id,
        'operacion' => 'aumentar',
        'porcentaje' => 20,
    ]);

    $response = $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(1200.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(960.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoDos->id))
        ->toBe(2400.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoDos->id))
        ->toBe(1920.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoTres->id))
        ->toBe(3000.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoTres->id))
        ->toBe(2400.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 4 precios correctamente en todas las listas.');
});


it('actualiza también los precios de las listas inactivas', function () {

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(800.0);

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(880.0);
});


it('permite disminuir los precios hasta cero mediante un descuento del 100 por ciento', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 100,
    ]);

    $controller->actualizar($request);

    expect(obtenerPrecio($this->listaMinorista, $this->producto->id))
        ->toBe(0.0);

    expect(obtenerPrecio($this->listaMayorista, $this->producto->id))
        ->toBe(0.0);

    expect(obtenerPrecio($this->listaMinorista, $this->productoDos->id))
        ->toBe(0.0);

    expect(obtenerPrecio($this->listaMayorista, $this->productoTres->id))
        ->toBe(0.0);
});


/*
|--------------------------------------------------------------------------
| VALIDACIONES
|--------------------------------------------------------------------------
*/

it('rechaza una actualización sin alcance', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un alcance inválido', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'producto',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar por proveedor sin seleccionar proveedor', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'proveedor',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un proveedor inexistente', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'proveedor',
        'proveedor_id' => 999,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar por categoría sin seleccionar categoría', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'categoria',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza una categoría inexistente', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'categoria',
        'categoria_id' => 999,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza una operación inválida', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'multiplicar',
        'porcentaje' => 10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza una actualización sin porcentaje', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un porcentaje igual a cero', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 0,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un porcentaje negativo', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => -10,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un porcentaje superior a 100', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 100.01,
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});


it('rechaza un porcentaje que no sea numérico', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 'abc',
    ]);

    expect(fn() => $controller->actualizar($request))
        ->toThrow(ValidationException::class);
});
