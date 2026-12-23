<?php

use App\Http\Controllers\Tenant\DashboardController;
use App\Models\Categoria;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Tenancy;

beforeEach(function () {

    // Guardamos la conexión original.
    $this->conexionOriginal = DB::getDefaultConnection();

    // Configuramos SQLite para el tenant.
    config([
        'database.connections.tenant_testing' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge('tenant_testing');

    // La conexión predeterminada será la del tenant.
    DB::setDefaultConnection('tenant_testing');

    // --------------------------------------------------
    // BASE CENTRAL: PLANES
    // --------------------------------------------------

    $schemaCentral = DB::connection($this->conexionOriginal)
        ->getSchemaBuilder();

    $schemaCentral->create('planes', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->text('descripcion')->nullable();
        $table->decimal('precio', 10, 2)->default(0);
        $table->string('intervalo')->default('mensual');
        $table->unsignedInteger('limite_productos')->nullable();
        $table->unsignedInteger('limite_categorias')->nullable();
        $table->unsignedInteger('limite_sucursales')->nullable();
        $table->string('color')->default('primary');
        $table->boolean('soporte_whatsapp')->default(false);
        $table->boolean('dominio_personalizado')->default(false);
        $table->boolean('destacado')->default(false);
        $table->boolean('activo')->default(true);
        $table->timestamps();
    });

    // --------------------------------------------------
    // BASE TENANT: SUCURSALES, CATEGORÍAS Y PRODUCTOS
    // --------------------------------------------------

    $schemaTenant = DB::connection('tenant_testing')
        ->getSchemaBuilder();

    $schemaTenant->create('sucursales', function ($table) {
        $table->id();
        $table->string('nombre', 150);
        $table->string('direccion')->nullable();
        $table->string('telefono', 30)->nullable();
        $table->string('email')->nullable();
        $table->boolean('principal')->default(false);
        $table->boolean('activa')->default(true);
        $table->timestamps();
    });

    // Sucursal principal.
    DB::connection('tenant_testing')
        ->table('sucursales')
        ->insert([
            'nombre' => 'Sucursal Principal',
            'principal' => true,
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    $schemaTenant->create('categorias', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug')->nullable();
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    // Tabla de proveedores: necesaria por la clave foránea
    // de la migración real de productos.
    $schemaTenant->create('proveedores', function ($table) {
        $table->id();
    });

    // Productos: estructura actual, sin precios ni stock.
    $schemaTenant->create('productos', function ($table) {
        $table->id();

        $table->foreignId('categoria_id')
            ->constrained('categorias')
            ->onDelete('cascade');

        $table->string('codigo')->nullable()->unique();
        $table->string('nombre');
        $table->string('slug')->unique();
        $table->boolean('estado')->default(true);

        $table->foreignId('proveedor_id')
            ->nullable()
            ->constrained('proveedores')
            ->nullOnDelete();

        $table->timestamps();
    });

    // --------------------------------------------------
    // CATEGORÍAS
    // --------------------------------------------------

    $this->categoria = Categoria::create([
        'nombre' => 'Electrónica',
        'slug' => 'electronica',
        'estado' => true,
    ]);

    $this->categoriaDos = Categoria::create([
        'nombre' => 'Informática',
        'slug' => 'informatica',
        'estado' => true,
    ]);

    // --------------------------------------------------
    // PRODUCTOS
    // --------------------------------------------------

    $this->producto = Producto::create([
        'categoria_id' => $this->categoria->id,
        'codigo' => 'PROD001',
        'nombre' => 'Teclado',
        'slug' => 'teclado',
        'estado' => true,
    ]);

    $this->productoDos = Producto::create([
        'categoria_id' => $this->categoriaDos->id,
        'codigo' => 'PROD002',
        'nombre' => 'Mouse',
        'slug' => 'mouse',
        'estado' => true,
    ]);

    // --------------------------------------------------
    // PLAN CENTRAL
    // --------------------------------------------------

    $this->plan = Plan::on($this->conexionOriginal)->create([
        'nombre' => 'Plan de prueba',
        'slug' => 'plan-prueba',
        'precio' => 1000,
        'intervalo' => 'mensual',
        'limite_productos' => 10,
        'limite_categorias' => 5,
        'activo' => true,
    ]);

    // --------------------------------------------------
    // CONFIGURAR TENANT
    // --------------------------------------------------

    $this->configurarTenant = function (?int $planId) {
        $tenant = new Tenant([
            'id' => 'tenant-prueba',
            'plan_id' => $planId,
        ]);

        app(Tenancy::class)->tenant = $tenant;
    };
});

afterEach(function () {

    app(Tenancy::class)->tenant = null;

    DB::disconnect('tenant_testing');
    DB::purge('tenant_testing');

    DB::setDefaultConnection($this->conexionOriginal);
});

// --------------------------------------------------
// DASHBOARD
// --------------------------------------------------

it('muestra la pantalla principal del dashboard', function () {

    ($this->configurarTenant)($this->plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->name())->toBe('tenant.dashboard');
});

it('cuenta correctamente los productos y categorías', function () {

    ($this->configurarTenant)($this->plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['totalProductos'])->toBe(2)
        ->and($response->getData()['totalCategorias'])->toBe(2)
        ->and($response->getData()['totalSucursales'])->toBe(1);
});

it('obtiene correctamente los límites del plan contratado', function () {

    ($this->configurarTenant)($this->plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['limiteProductos'])->toBe(10)
        ->and($response->getData()['limiteCategorias'])->toBe(5);
});

it('calcula correctamente los porcentajes de utilización', function () {

    ($this->configurarTenant)($this->plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['porcentajeProductos'])->toBe(20.0)
        ->and($response->getData()['porcentajeCategorias'])->toBe(40.0);
});

it('no permite que los porcentajes superen el 100 por ciento', function () {

    ($this->configurarTenant)($this->plan->id);

    for ($i = 3; $i <= 12; $i++) {
        Producto::create([
            'categoria_id' => $this->categoria->id,
            'codigo' => 'PROD' . $i,
            'nombre' => 'Producto ' . $i,
            'slug' => 'producto-' . $i,
            'estado' => true,
        ]);
    }

    for ($i = 3; $i <= 6; $i++) {
        Categoria::create([
            'nombre' => 'Categoría ' . $i,
            'slug' => 'categoria-' . $i,
            'estado' => true,
        ]);
    }

    $response = app(DashboardController::class)->index();

    expect($response->getData()['porcentajeProductos'])->toBe(100)
        ->and($response->getData()['porcentajeCategorias'])->toBe(100);
});

it('muestra cero por ciento cuando los límites son cero', function () {

    $plan = Plan::on($this->conexionOriginal)->create([
        'nombre' => 'Plan sin límites',
        'slug' => 'plan-sin-limites-cero',
        'limite_productos' => 0,
        'limite_categorias' => 0,
    ]);

    ($this->configurarTenant)($plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['porcentajeProductos'])->toBe(0)
        ->and($response->getData()['porcentajeCategorias'])->toBe(0);
});

it('muestra cero por ciento cuando los límites son ilimitados', function () {

    $plan = Plan::on($this->conexionOriginal)->create([
        'nombre' => 'Plan ilimitado',
        'slug' => 'plan-ilimitado',
        'limite_productos' => null,
        'limite_categorias' => null,
    ]);

    ($this->configurarTenant)($plan->id);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['limiteProductos'])->toBeNull()
        ->and($response->getData()['limiteCategorias'])->toBeNull()
        ->and($response->getData()['porcentajeProductos'])->toBe(0)
        ->and($response->getData()['porcentajeCategorias'])->toBe(0);
});

it('funciona cuando el tenant no tiene un plan asignado', function () {

    ($this->configurarTenant)(null);

    $response = app(DashboardController::class)->index();

    expect($response->getData()['tenant']->plan)->toBeNull()
        ->and($response->getData()['limiteProductos'])->toBeNull()
        ->and($response->getData()['limiteCategorias'])->toBeNull()
        ->and($response->getData()['porcentajeProductos'])->toBe(0)
        ->and($response->getData()['porcentajeCategorias'])->toBe(0);
});