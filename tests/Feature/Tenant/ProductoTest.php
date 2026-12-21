
<?php

use App\Http\Controllers\Tenant\ProductoController;
use App\Models\Categoria;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Tenancy;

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
        $table->string('slug')->nullable();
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
        $table->string('codigo')->nullable()->unique();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->decimal('precio_compra', 12, 2)->default(0);
        $table->decimal('precio_venta', 12, 2);
        $table->foreignId('proveedor_id')
            ->nullable()
            ->constrained('proveedores')
            ->nullOnDelete();
        $table->integer('stock')->default(0);
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // Sucursales
    $schema->create('sucursales', function ($table) {
        $table->id();
        $table->string('nombre', 150);
        $table->string('direccion')->nullable();
        $table->string('telefono', 30)->nullable();
        $table->string('email')->nullable();
        $table->boolean('principal')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    // Stock independiente por sucursal
    $schema->create('sucursal_producto', function ($table) {
        $table->id();

        $table->foreignId('sucursal_id')
            ->constrained('sucursales')
            ->cascadeOnDelete();

        $table->foreignId('producto_id')
            ->constrained('productos')
            ->cascadeOnDelete();

        $table->unsignedInteger('stock')->default(0);

        $table->timestamps();

        $table->unique(['sucursal_id', 'producto_id']);
    });

    $schema->create('compra_detalles', function ($table) {
        $table->id();
        $table->foreignId('producto_id')->constrained('productos');
        $table->timestamps();
    });

    $schema->create('venta_detalles', function ($table) {
        $table->id();
        $table->foreignId('producto_id')->constrained('productos');
        $table->timestamps();
    });

    // Crear la sucursal principal, como hace la migración real.
    $this->sucursal = Sucursal::create([
        'nombre' => 'Sucursal Principal',
        'principal' => true,
        'activa' => true,
    ]);

    $this->categoria = Categoria::create([
        'nombre' => 'Electrónica',
        'slug' => 'electronica',
        'estado' => true,
    ]);

    $this->proveedor = Proveedor::create([
        'nombre' => 'Proveedor de prueba',
    ]);

    $this->producto = Producto::create([
        'categoria_id' => $this->categoria->id,
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'slug' => 'teclado',
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'proveedor_id' => $this->proveedor->id,
        'stock' => 10,
        'estado' => true,
    ]);

    // Asociar el producto con la sucursal y asignar su stock.
    $this->producto->sucursales()->attach($this->sucursal->id, [
        'stock' => 10,
    ]);

    // Helper para configurar un tenant y su plan de prueba.
    $this->configurarTenant = function (?int $limiteProductos, bool $conPlan = true) {

        $tenant = new Tenant([
            'id' => 'tenant-prueba',
        ]);

        $plan = $conPlan
            ? new Plan([
                'nombre' => 'Plan de prueba',
                'slug' => 'plan-prueba',
                'limite_productos' => $limiteProductos,
            ])
            : null;

        $tenant->setRelation('plan', $plan);

        app(Tenancy::class)->tenant = $tenant;
    };
});

afterEach(function () {
    app(Tenancy::class)->tenant = null;

    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});

/*
|--------------------------------------------------------------------------
| INDEX
|--------------------------------------------------------------------------
*/

it('muestra el listado de productos', function () {
    $controller = new ProductoController;

    // Simular la sucursal activa.
    session(['sucursal_activa' => $this->sucursal->id]);

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.productos.index');

    expect($response->getData()['productos']->total())
        ->toBe(1);
});

/*
|--------------------------------------------------------------------------
| CREATE
|--------------------------------------------------------------------------
*/

it('muestra el formulario de creación de productos', function () {
    $controller = new ProductoController;

    $response = $controller->create();

    expect($response->getName())
        ->toBe('tenant.productos.create');

    expect($response->getData()['categorias'])
        ->toHaveCount(1);

    expect($response->getData()['proveedores'])
        ->toHaveCount(1);

    expect($response->getData()['sucursales'])
        ->toHaveCount(1);
});

/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

it('muestra el formulario de edición de un producto', function () {
    $controller = new ProductoController;

    $response = $controller->edit($this->producto);

    expect($response->getName())
        ->toBe('tenant.productos.edit');

    expect($response->getData()['producto']->id)
        ->toBe($this->producto->id);

    expect($response->getData()['categorias'])
        ->toHaveCount(1);

    expect($response->getData()['sucursales'])
        ->toHaveCount(1);

    expect($response->getData()['producto']->sucursales)
        ->toHaveCount(1);
});

/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza los datos de un producto', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado mecánico',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precio_compra' => 2000,
        'precio_venta' => 3000,
        'stocks' => [
            $this->sucursal->id => 15,
        ],
        'estado' => 1,
    ]);

    $response = $controller->update($request, $this->producto);

    $this->producto->refresh();

    $stockSucursal = $this->producto->sucursales()
        ->where('sucursales.id', $this->sucursal->id)
        ->first()
        ->pivot
        ->stock;

    expect($this->producto->nombre)->toBe('Teclado mecánico');
    expect($this->producto->slug)->toBe('teclado-mecanico');
    expect((int) $stockSucursal)->toBe(15);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('conserva el slug si el nombre no cambia', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precio_compra' => 1000,
        'precio_venta' => 1800,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    $controller->update($request, $this->producto);

    $this->producto->refresh();

    expect($this->producto->slug)->toBe('teclado');
});

it('permite quitar el proveedor de un producto', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => null,
        'precio_compra' => 1000,
        'precio_venta' => 1800,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    $controller->update($request, $this->producto);

    $this->producto->refresh();

    expect($this->producto->proveedor_id)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| VALIDACIONES DE UPDATE
|--------------------------------------------------------------------------
*/

it('rechaza un producto sin nombre', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => '',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 1500,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

it('rechaza un precio de venta negativo', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => -100,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

it('rechaza un stock negativo', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 1500,
        'stocks' => [
            $this->sucursal->id => -5,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

it('rechaza una categoría inexistente', function () {
    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => 999,
        'precio_venta' => 1500,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| DESTROY
|--------------------------------------------------------------------------
*/

it('elimina un producto que no tiene movimientos', function () {
    $controller = new ProductoController;

    $response = $controller->destroy($this->producto);

    expect(Producto::find($this->producto->id))->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('no permite eliminar un producto que tiene compras', function () {
    DB::table('compra_detalles')->insert([
        'producto_id' => $this->producto->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $controller = new ProductoController;

    $response = $controller->destroy($this->producto);

    expect(Producto::find($this->producto->id))->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('no permite eliminar un producto que tiene ventas', function () {
    DB::table('venta_detalles')->insert([
        'producto_id' => $this->producto->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $controller = new ProductoController;

    $response = $controller->destroy($this->producto);

    expect(Producto::find($this->producto->id))->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('no permite eliminar un producto que tiene compras y ventas', function () {
    DB::table('compra_detalles')->insert([
        'producto_id' => $this->producto->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('venta_detalles')->insert([
        'producto_id' => $this->producto->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $controller = new ProductoController;

    $response = $controller->destroy($this->producto);

    expect(Producto::find($this->producto->id))->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

/*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

it('crea un producto correctamente', function () {
    ($this->configurarTenant)(10);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse inalámbrico',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precio_compra' => 2000,
        'precio_venta' => 3500,
        'stocks' => [
            $this->sucursal->id => 20,
        ],
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    $producto = Producto::where('codigo', 'PROD002')->first();

    expect($producto)->not->toBeNull();
    expect($producto->nombre)->toBe('Mouse inalámbrico');
    expect($producto->slug)->toBe('mouse-inalambrico');
    expect((float) $producto->precio_compra)->toBe(2000.0);
    expect((float) $producto->precio_venta)->toBe(3500.0);

    // Stock de la columna antigua, mantenido temporalmente.
    expect((int) $producto->stock)->toBe(20);

    // Stock real asociado a la sucursal.
    expect((int) $producto->sucursales()->first()->pivot->stock)
        ->toBe(20);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('rechaza un código duplicado al crear un producto', function () {
    ($this->configurarTenant)(10);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD001',
        'nombre' => 'Otro teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Producto::count())->toBe(1);
});

it('rechaza un código que pertenece a otro producto al actualizar', function () {

    $otroProducto = Producto::create([
        'categoria_id' => $this->categoria->id,
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'slug' => 'mouse',
        'precio_compra' => 1000,
        'precio_venta' => 2000,
        'proveedor_id' => $this->proveedor->id,
        'stock' => 5,
        'estado' => true,
    ]);

    $otroProducto->sucursales()->attach($this->sucursal->id, [
        'stock' => 5,
    ]);

    $controller = new ProductoController;

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD002',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precio_compra' => 1000,
        'precio_venta' => 1500,
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn () => $controller->update($request, $this->producto))
        ->toThrow(ValidationException::class);

    expect($this->producto->fresh()->codigo)->toBe('PROD001');
});

/*
|--------------------------------------------------------------------------
| LÍMITES DEL PLAN
|--------------------------------------------------------------------------
*/

it('rechaza la creación cuando el tenant no tiene un plan', function () {

    ($this->configurarTenant)(null, false);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 2000,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Producto::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('error');
});

it('permite crear productos mientras no se alcance el límite del plan', function () {

    // Ya existe un producto. El plan permite 2.
    ($this->configurarTenant)(2);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 2000,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Producto::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('impide superar el límite de productos del plan', function () {

    // Ya existe un producto y el límite contratado es 1.
    ($this->configurarTenant)(1);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 2000,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Producto::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('mantiene el limite de productos ante dos solicitudes consecutivas', function () {
    // Ya existe un producto y el plan permite crear uno adicional.
    ($this->configurarTenant)(2);

    $controller = new ProductoController;

    $primeraSolicitud = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 2000,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $primeraRespuesta = $controller->store($primeraSolicitud);

    expect($primeraRespuesta->getSession()->get('swal')['icon'])
        ->toBe('success');

    $segundaSolicitud = Request::create('/productos', 'POST', [
        'codigo' => 'PROD003',
        'nombre' => 'Monitor',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 3000,
        'stocks' => [
            $this->sucursal->id => 3,
        ],
        'estado' => 1,
    ]);

    $segundaRespuesta = $controller->store($segundaSolicitud);

    expect(Producto::count())->toBe(2);
    expect($segundaRespuesta->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('permite crear productos cuando el plan es ilimitado', function () {

    // NULL significa ilimitado.
    ($this->configurarTenant)(null);

    $controller = new ProductoController;

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precio_venta' => 2000,
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Producto::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});
