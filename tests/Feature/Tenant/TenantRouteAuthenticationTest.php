<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Tenancy;

beforeEach(function () {
    $this->conexionOriginal = config('database.default');
    $this->configSQLiteOriginal = config('database.connections.sqlite');
    $this->conexionCentralOriginal = config('tenancy.database.central_connection');
    $this->conexionPlantillaOriginal = config('tenancy.database.template_tenant_connection');
    $this->dominiosCentralesOriginal = config('tenancy.central_domains');

    $this->basesTemporales = [
        'tenant_http_remeras.sqlite',
    ];

    $hostCentral = parse_url(config('app.url'), PHP_URL_HOST)
        ?: 'sistemadeventas.localhost';

    $this->dominioTenant = 'remeras.'.$hostCentral;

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
        'tenancy.central_domains' => [$hostCentral],
    ]);

    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');

    // Tabla central de tenants.
    DB::connection('sqlite')->getSchemaBuilder()->create('tenants', function ($table) {
        $table->string('id')->primary();
        $table->json('data')->nullable();
        $table->unsignedBigInteger('plan_id')->nullable();
        $table->string('estado_suscripcion')->nullable();
        $table->date('fecha_inicio_suscripcion')->nullable();
        $table->date('fecha_fin_suscripcion')->nullable();
        $table->timestamps();
    });

    // Tabla central de dominios.
    DB::connection('sqlite')->getSchemaBuilder()->create('domains', function ($table) {
        $table->id();
        $table->string('domain')->unique();
        $table->string('tenant_id');
        $table->timestamps();

        $table->foreign('tenant_id')
            ->references('id')
            ->on('tenants')
            ->onDelete('cascade');
    });

    // Preparamos la base SQLite del tenant.
    foreach ($this->basesTemporales as $archivo) {
        $ruta = database_path($archivo);

        if (file_exists($ruta)) {
            unlink($ruta);
        }

        touch($ruta);
    }

    // Registramos el tenant sin disparar TenantCreated.
    $tenant = new Tenant([
        'id' => 'remeras',
    ]);

    $tenant->tenancy_db_name = 'tenant_http_remeras.sqlite';
    $tenant->saveQuietly();

    // Registramos su subdominio.
    $domain = new Domain;
    $domain->domain = $this->dominioTenant;
    $domain->tenant_id = $tenant->id;
    $domain->save();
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
        'tenancy.central_domains' => $this->dominiosCentralesOriginal,
    ]);

    DB::setDefaultConnection($this->conexionOriginal);
});

test('tenant business routes redirect guests to login', function (string $method, string $uri) {
    $url = 'http://'.$this->dominioTenant.$uri;

    $this->call($method, $url)
        ->assertRedirect('/login');
})->with([
    'purchases index' => ['GET', '/compras'],
    'purchase details' => ['POST', '/compras/1/detalles'],
    'cash register' => ['GET', '/caja'],
    'sales index' => ['GET', '/ventas'],
    'customer registry lookup' => ['POST', '/clientes/consultar-cuit'],
    'tenant backup download' => ['GET', '/respaldos/descargar'],
]);
