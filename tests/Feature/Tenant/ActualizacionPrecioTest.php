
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
        $table->foreignId('categoria_id')->constrained('categorias')->onDelete('cascade');
        $table->string('codigo')->nullable()->unique();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->decimal('precio_compra', 10, 2)->default(0);
        $table->decimal('precio_venta', 10, 2);
        $table->integer('stock')->default(0);
        $table->boolean('estado')->default(true);
        $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
        $table->timestamps();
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

    $this->producto = crearProducto([
        'nombre' => 'Teclado',
        'slug' => 'teclado',
        'precio_venta' => 1000,
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
    ]);

    $this->productoDos = crearProducto([
        'nombre' => 'Mouse',
        'slug' => 'mouse',
        'precio_venta' => 2000,
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
    ]);

    $this->productoTres = crearProducto([
        'nombre' => 'Monitor',
        'slug' => 'monitor',
        'precio_venta' => 3000,
        'categoria_id' => $this->otraCategoria->id,
        'proveedor_id' => $this->otroProveedor->id,
    ]);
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
        'precio_compra' => 500,
        'precio_venta' => 1000,
        'stock' => 10,
        'estado' => true,
    ], $datos));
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

    $proveedores = $response->getData()['proveedores'];
    $categorias = $response->getData()['categorias'];

    expect($proveedores->first()->nombre)
        ->toBe('AAA Proveedor');

    expect($categorias->first()->nombre)
        ->toBe('AAA Categoría');
});


/*
|--------------------------------------------------------------------------
| PREVISUALIZAR
|--------------------------------------------------------------------------
*/

it('previsualiza correctamente un aumento de precios', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($response->getName())
        ->toBe('tenant.actualizacion-precios.index');

    expect($productos)->toHaveCount(3);

    expect((float) $productos->firstWhere('id', $this->producto->id)->precio_nuevo)
        ->toBe(1100.0);

    expect((float) $productos->firstWhere('id', $this->productoDos->id)->precio_nuevo)
        ->toBe(2200.0);

    expect((float) $productos->firstWhere('id', $this->productoTres->id)->precio_nuevo)
        ->toBe(3300.0);
});


it('previsualiza correctamente una disminución de precios', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect((float) $productos->firstWhere('id', $this->producto->id)->precio_nuevo)
        ->toBe(900.0);

    expect((float) $productos->firstWhere('id', $this->productoDos->id)->precio_nuevo)
        ->toBe(1800.0);

    expect((float) $productos->firstWhere('id', $this->productoTres->id)->precio_nuevo)
        ->toBe(2700.0);
});


it('previsualiza los productos de un proveedor específico', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'proveedor',
        'proveedor_id' => $this->proveedor->id,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(2);

    expect($productos->pluck('id')->all())
        ->toContain($this->producto->id, $this->productoDos->id);

    expect($productos->pluck('id')->all())
        ->not->toContain($this->productoTres->id);
});


it('previsualiza los productos de una categoría específica', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'categoria',
        'categoria_id' => $this->categoria->id,
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect($productos)->toHaveCount(2);

    expect($productos->pluck('id')->all())
        ->toContain($this->producto->id, $this->productoDos->id);

    expect($productos->pluck('id')->all())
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

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(1000.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(2000.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
        ->toBe(3000.0);
});


it('redondea correctamente los nuevos precios a dos decimales', function () {

    $producto = crearProducto([
        'nombre' => 'Producto decimal',
        'slug' => 'producto-decimal',
        'precio_venta' => 100.55,
    ]);

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/previsualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'aumentar',
        'porcentaje' => 10,
    ]);

    $response = $controller->previsualizar($request);

    $productos = $response->getData()['productos'];

    expect((float) $productos->firstWhere('id', $producto->id)->precio_nuevo)
        ->toBe(110.61);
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

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(1100.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(2200.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
        ->toBe(3300.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 3 productos correctamente.');
});


it('actualiza todos los precios correctamente con una disminución', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 10,
    ]);

    $controller->actualizar($request);

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(900.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(1800.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
        ->toBe(2700.0);
});


it('actualiza solamente los productos de un proveedor', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'proveedor',
        'proveedor_id' => $this->proveedor->id,
        'operacion' => 'aumentar',
        'porcentaje' => 20,
    ]);

    $response = $controller->actualizar($request);

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(1200.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(2400.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
        ->toBe(3000.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 2 productos correctamente.');
});


it('actualiza solamente los productos de una categoría', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'categoria',
        'categoria_id' => $this->categoria->id,
        'operacion' => 'aumentar',
        'porcentaje' => 20,
    ]);

    $response = $controller->actualizar($request);

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(1200.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(2400.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
        ->toBe(3000.0);

    expect($response->getSession()->get('success'))
        ->toBe('Se actualizaron 2 productos correctamente.');
});


it('permite disminuir los precios hasta cero mediante un descuento del 100 por ciento', function () {

    $controller = new ActualizacionPrecioController();

    $request = Request::create('/actualizacion-precios/actualizar', 'POST', [
        'alcance' => 'todos',
        'operacion' => 'disminuir',
        'porcentaje' => 100,
    ]);

    $controller->actualizar($request);

    expect((float) $this->producto->fresh()->precio_venta)
        ->toBe(0.0);

    expect((float) $this->productoDos->fresh()->precio_venta)
        ->toBe(0.0);

    expect((float) $this->productoTres->fresh()->precio_venta)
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
