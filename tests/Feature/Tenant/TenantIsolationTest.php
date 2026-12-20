
<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Tenancy;

beforeEach(function () {
    $this->conexionOriginal = config('database.default');
    $this->configSQLiteOriginal = config('database.connections.sqlite');
    $this->conexionCentralOriginal = config('tenancy.database.central_connection');
    $this->conexionPlantillaOriginal = config('tenancy.database.template_tenant_connection');

    $this->basesTemporales = [
        'tenant_test_remeras.sqlite',
        'tenant_test_ropas.sqlite',
    ];

    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'tenancy.database.central_connection' => 'sqlite',
        'tenancy.database.template_tenant_connection' => 'sqlite',
    ]);

    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');

    DB::connection('sqlite')->getSchemaBuilder()->create('users', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    DB::connection('sqlite')->table('users')->insert([
        'name' => 'Administrador general',
        'email' => 'admin@ventanexo.com.ar',
        'password' => bcrypt('password'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ($this->basesTemporales as $archivo) {
        $ruta = database_path($archivo);

        if (file_exists($ruta)) {
            unlink($ruta);
        }

        touch($ruta);
    }
});

afterEach(function () {
    $tenancy = app(Tenancy::class);

    if ($tenancy->initialized) {
        $tenancy->end();
    }

    DB::purge('tenant');
    DB::purge('sqlite');

    foreach ($this->basesTemporales as $archivo) {
        $ruta = database_path($archivo);

        if (file_exists($ruta)) {
            unlink($ruta);
        }
    }

    config([
        'database.default' => $this->conexionOriginal,
        'database.connections.sqlite' => $this->configSQLiteOriginal,
        'tenancy.database.central_connection' => $this->conexionCentralOriginal,
        'tenancy.database.template_tenant_connection' => $this->conexionPlantillaOriginal,
    ]);

    DB::setDefaultConnection($this->conexionOriginal);
});

function crearTenantDePrueba(string $id, string $archivo): Tenant
{
    $tenant = new Tenant(['id' => $id]);
    $tenant->tenancy_db_name = $archivo;

    app(Tenancy::class)->initialize($tenant);

    return $tenant;
}

function crearTablaUsuariosTenant(): void
{
    DB::connection('tenant')->getSchemaBuilder()->create('users', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('email');
        $table->timestamps();
    });
}

function crearTablaProductosTenant(): void
{
    DB::connection('tenant')->getSchemaBuilder()->create('productos', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->decimal('precio', 12, 2);
        $table->timestamps();
    });
}

it('mantiene al administrador general en la base central', function () {
    expect(DB::connection('sqlite')->table('users')->count())->toBe(1);

    expect(
        DB::connection('sqlite')
            ->table('users')
            ->where('email', 'admin@ventanexo.com.ar')
            ->exists()
    )->toBeTrue();
});

it('mantiene separados los usuarios de dos tenants', function () {
    // Base del tenant Remeras
    crearTenantDePrueba('remeras', 'tenant_test_remeras.sqlite');

    crearTablaUsuariosTenant();

    DB::connection('tenant')->table('users')->insert([
        'name' => 'Usuario Remeras',
        'email' => 'remeras@test.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::connection('tenant')->table('users')->count())->toBe(1);

    // Finalizamos Remeras y cambiamos a Ropas
    app(Tenancy::class)->end();

    crearTenantDePrueba('ropas', 'tenant_test_ropas.sqlite');

    // Ropas no debe tener la tabla de Remeras
    expect(
        DB::connection('tenant')->getSchemaBuilder()->hasTable('users')
    )->toBeFalse();

    // Cada tenant tiene su propia tabla
    crearTablaUsuariosTenant();

    DB::connection('tenant')->table('users')->insert([
        'name' => 'Usuario Ropas',
        'email' => 'ropas@test.com',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::connection('tenant')->table('users')->count())->toBe(1);
});

it('no comparte productos entre dos tenants', function () {
    // Base del tenant Remeras
    crearTenantDePrueba('remeras', 'tenant_test_remeras.sqlite');

    crearTablaProductosTenant();

    DB::connection('tenant')->table('productos')->insert([
        'nombre' => 'Remera deportiva',
        'precio' => 15000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::connection('tenant')->table('productos')->count())->toBe(1);

    // Finalizamos Remeras y cambiamos a Ropas
    app(Tenancy::class)->end();

    crearTenantDePrueba('ropas', 'tenant_test_ropas.sqlite');

    // Ropas no debe tener la tabla de Remeras
    expect(
        DB::connection('tenant')->getSchemaBuilder()->hasTable('productos')
    )->toBeFalse();

    crearTablaProductosTenant();

    DB::connection('tenant')->table('productos')->insert([
        'nombre' => 'Pantalón',
        'precio' => 25000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::connection('tenant')->table('productos')->count())->toBe(1);
});
