
<?php

use App\Http\Controllers\Tenant\ProductoController;
use App\Models\Categoria;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\MovimientoStock;
use App\Services\MovimientoStockService;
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

    // Base de datos central independiente.
    $central = DB::connection(config('tenancy.database.central_connection'));
    $centralSchema = $central->getSchemaBuilder();

    $centralSchema->create('planes', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->text('descripcion')->nullable();
        $table->decimal('precio', 10, 2)->nullable();
        $table->string('intervalo')->nullable();
        $table->integer('limite_productos')->nullable();
        $table->timestamps();
    });

    $centralSchema->create('tenants', function ($table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('plan_id')->nullable();
        $table->string('estado_suscripcion')->nullable();
        $table->date('fecha_inicio_suscripcion')->nullable();
        $table->date('fecha_fin_suscripcion')->nullable();
        $table->longText('data')->nullable();
    });

    /*
    |--------------------------------------------------------------------------
    | Tablas centrales necesarias para las pruebas
    |--------------------------------------------------------------------------
    */

    $schema->create('planes', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->text('descripcion')->nullable();
        $table->decimal('precio', 10, 2)->nullable();
        $table->string('intervalo')->nullable();
        $table->integer('limite_productos')->nullable();
        $table->timestamps();
    });

    $schema->create('tenants', function ($table) {
        $table->string('id')->primary();
        $table->unsignedBigInteger('plan_id')->nullable();
        $table->string('estado_suscripcion')->nullable();
        $table->date('fecha_inicio_suscripcion')->nullable();
        $table->date('fecha_fin_suscripcion')->nullable();
        $table->longText('data')->nullable();
    });

    /*
    |--------------------------------------------------------------------------
    | Tablas del tenant
    |--------------------------------------------------------------------------
    */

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

        $table->foreignId('categoria_id')
            ->constrained('categorias');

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
        $table->boolean('activa')->default(true);
        $table->boolean('predeterminada')->default(false);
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

    /*
    |--------------------------------------------------------------------------
    | Datos iniciales
    |--------------------------------------------------------------------------
    */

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

    $this->listaPrecio = DB::table('listas_precios')->insertGetId([
        'nombre' => 'Minorista',
        'activa' => true,
        'predeterminada' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->producto = Producto::create([
        'categoria_id' => $this->categoria->id,
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'slug' => 'teclado',
        'proveedor_id' => $this->proveedor->id,
        'estado' => true,
    ]);

    DB::table('lista_precio_producto')->insert([
        'lista_precio_id' => $this->listaPrecio,
        'producto_id' => $this->producto->id,
        'precio' => 1500,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->producto->sucursales()->attach($this->sucursal->id, [
        'stock' => 10,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Configuración del tenant y plan
    |--------------------------------------------------------------------------
    */
    $this->configurarTenant = function (?int $limiteProductos, bool $conPlan = true) {

        $central = DB::connection(config('tenancy.database.central_connection'));

        $planId = null;
        $plan = null;

        if ($conPlan) {
            $planId = $central->table('planes')->insertGetId([
                'nombre' => 'Plan de prueba',
                'slug' => 'plan-prueba-' . uniqid(),
                'limite_productos' => $limiteProductos,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $datosPlan = $central->table('planes')
                ->where('id', $planId)
                ->first();

            $plan = new Plan();

            $plan->setRawAttributes((array) $datosPlan, true);
            $plan->exists = true;
        }

        $central->table('tenants')->insert([
            'id' => 'tenant-prueba',
            'plan_id' => $planId,
        ]);

        $tenant = new Tenant();

        $tenant->setRawAttributes([
            'id' => 'tenant-prueba',
            'plan_id' => $planId,
        ], true);

        if ($plan) {
            $tenant->setRelation('plan', $plan);
        }

        app(Tenancy::class)->tenant = $tenant;

        return $tenant;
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

    session(['sucursal_activa' => $this->sucursal->id]);

    $response = (new ProductoController)->index(
        Request::create('/productos', 'GET')
    );

    expect($response->name())->toBe('tenant.productos.index');

    expect($response->getData()['productos']->total())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| CREATE
|--------------------------------------------------------------------------
*/

it('muestra el formulario de creación de productos', function () {

    ($this->configurarTenant)(10);

    session(['sucursal_activa' => $this->sucursal->id]);

    $response = (new ProductoController)->create();

    expect($response)->toBeInstanceOf(\Illuminate\View\View::class);

    expect($response->name())->toBe('tenant.productos.create');
});

/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

it('muestra el formulario de edición de un producto', function () {

    session(['sucursal_activa' => $this->sucursal->id]);

    $response = (new ProductoController)->edit($this->producto);

    expect($response)->toBeInstanceOf(\Illuminate\View\View::class);

    expect($response->name())->toBe('tenant.productos.edit');

    expect($response->getData()['producto']->id)
        ->toBe($this->producto->id);

    expect($response->getData()['categorias'])->toHaveCount(1);

    expect($response->getData()['sucursales'])->toHaveCount(1);

    expect($response->getData()['producto']->sucursales)->toHaveCount(1);
});

/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza los datos del producto sin modificar directamente el stock', function () {

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado mecánico',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precios' => [
            $this->listaPrecio => 1800,
        ],
        'stocks' => [
            $this->sucursal->id => 15,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->update($request, $this->producto);

    $this->producto->refresh();

    $stockSucursal = $this->producto->sucursales()
        ->where('sucursales.id', $this->sucursal->id)
        ->first()
        ->pivot
        ->stock;

    expect($this->producto->nombre)->toBe('Teclado mecánico');

    expect($this->producto->slug)->toBe('teclado-mecanico');

    expect((int) $stockSucursal)->toBe(10);

    expect((float) $this->producto->listasPrecios()->first()->pivot->precio)
        ->toBe(1800.0);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('conserva el slug si el nombre no cambia', function () {

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    (new ProductoController)->update($request, $this->producto);

    $this->producto->refresh();

    expect($this->producto->slug)->toBe('teclado');
});

it('permite quitar el proveedor de un producto', function () {

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => null,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    (new ProductoController)->update($request, $this->producto);

    $this->producto->refresh();

    expect($this->producto->proveedor_id)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| VALIDACIONES DE UPDATE
|--------------------------------------------------------------------------
*/

it('rechaza un producto sin nombre', function () {

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => '',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn() => (new ProductoController)->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

it('no modifica el stock desde la edición del producto', function () {

    $stockAnterior = (int) DB::table('sucursal_producto')
        ->where('sucursal_id', $this->sucursal->id)
        ->where('producto_id', $this->producto->id)
        ->value('stock');

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => -5,
        ],
        'estado' => 1,
    ]);

    (new ProductoController)->update($request, $this->producto);

    $stockNuevo = (int) DB::table('sucursal_producto')
        ->where('sucursal_id', $this->sucursal->id)
        ->where('producto_id', $this->producto->id)
        ->value('stock');

    expect($stockNuevo)->toBe($stockAnterior);
});

it('rechaza una categoría inexistente', function () {

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'categoria_id' => 999,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn() => (new ProductoController)->update($request, $this->producto))
        ->toThrow(ValidationException::class);
});

it('registra entradas y salidas con saldo anterior y posterior', function () {
    $service = app(MovimientoStockService::class);

    $entrada = $service->aplicar(
        $this->producto->id,
        $this->sucursal->id,
        4,
        'ajuste_manual',
        null,
        'Diferencia positiva en conteo físico.'
    );

    $salida = $service->aplicar(
        $this->producto->id,
        $this->sucursal->id,
        -3,
        'ajuste_manual',
        null,
        'Corrección de unidades dañadas.'
    );

    expect($entrada->stock_anterior)->toBe(10)
        ->and($entrada->stock_posterior)->toBe(14)
        ->and($entrada->sentido)->toBe('entrada')
        ->and($salida->stock_anterior)->toBe(14)
        ->and($salida->stock_posterior)->toBe(11)
        ->and($salida->sentido)->toBe('salida')
        ->and((int) DB::table('sucursal_producto')->where('sucursal_id', $this->sucursal->id)->where('producto_id', $this->producto->id)->value('stock'))->toBe(11)
        ->and(MovimientoStock::where('producto_id', $this->producto->id)->count())->toBe(2);
});

it('rechaza un movimiento de salida que dejaría stock negativo', function () {
    $service = app(MovimientoStockService::class);

    expect(fn () => $service->aplicar(
        $this->producto->id,
        $this->sucursal->id,
        -11,
        'ajuste_manual',
        null,
        'Prueba de salida superior al saldo.'
    ))->toThrow(ValidationException::class);

    expect((int) DB::table('sucursal_producto')
        ->where('sucursal_id', $this->sucursal->id)
        ->where('producto_id', $this->producto->id)
        ->value('stock'))->toBe(10)
        ->and(MovimientoStock::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| DESTROY
|--------------------------------------------------------------------------
*/

it('elimina un producto que no tiene movimientos', function () {

    $response = (new ProductoController)->destroy($this->producto);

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

    $response = (new ProductoController)->destroy($this->producto);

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

    $response = (new ProductoController)->destroy($this->producto);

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

    $response = (new ProductoController)->destroy($this->producto);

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

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse inalámbrico',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precios' => [
            $this->listaPrecio => 2500,
        ],
        'stocks' => [
            $this->sucursal->id => 20,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->store($request);

    $producto = Producto::where('codigo', 'PROD002')->first();

    expect($producto)->not->toBeNull();

    expect($producto->nombre)->toBe('Mouse inalámbrico');

    expect($producto->slug)->toBe('mouse-inalambrico');

    expect((int) $producto->sucursales()->first()->pivot->stock)
        ->toBe(20);

    $movimientoInicial = MovimientoStock::where('producto_id', $producto->id)->first();

    expect($movimientoInicial)->not->toBeNull()
        ->and($movimientoInicial->tipo)->toBe('saldo_inicial')
        ->and($movimientoInicial->stock_anterior)->toBe(0)
        ->and($movimientoInicial->stock_posterior)->toBe(20);

    expect((float) $producto->listasPrecios()->first()->pivot->precio)
        ->toBe(2500.0);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('rechaza un código duplicado al crear un producto', function () {

    ($this->configurarTenant)(10);

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD001',
        'nombre' => 'Otro teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    expect(fn() => (new ProductoController)->store($request))
        ->toThrow(ValidationException::class);

    expect(Producto::count())->toBe(1);
});

it('rechaza un código que pertenece a otro producto al actualizar', function () {

    $otroProducto = Producto::create([
        'categoria_id' => $this->categoria->id,
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'slug' => 'mouse',
        'proveedor_id' => $this->proveedor->id,
        'estado' => true,
    ]);

    $otroProducto->sucursales()->attach($this->sucursal->id, [
        'stock' => 5,
    ]);

    $request = Request::create('/productos/1', 'PUT', [
        'codigo' => 'PROD002',
        'nombre' => 'Teclado',
        'categoria_id' => $this->categoria->id,
        'proveedor_id' => $this->proveedor->id,
        'precios' => [
            $this->listaPrecio => 1500,
        ],
        'stocks' => [
            $this->sucursal->id => 10,
        ],
        'estado' => 1,
    ]);

    expect(fn() => (new ProductoController)->update($request, $this->producto))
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

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->store($request);

    expect(Producto::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('error');
});

it('permite crear productos mientras no se alcance el límite del plan', function () {

    ($this->configurarTenant)(2);

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->store($request);

    expect(Producto::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('impide superar el límite de productos del plan', function () {

    ($this->configurarTenant)(1);

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->store($request);

    expect(Producto::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('mantiene el límite de productos ante dos solicitudes consecutivas', function () {

    ($this->configurarTenant)(2);

    $controller = new ProductoController;

    $primeraSolicitud = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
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
        'precios' => [
            $this->listaPrecio => 3500,
        ],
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

    ($this->configurarTenant)(null);

    $request = Request::create('/productos', 'POST', [
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'categoria_id' => $this->categoria->id,
        'precios' => [
            $this->listaPrecio => 2000,
        ],
        'stocks' => [
            $this->sucursal->id => 5,
        ],
        'estado' => 1,
    ]);

    $response = (new ProductoController)->store($request);

    expect(Producto::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});
