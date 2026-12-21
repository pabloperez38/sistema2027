
<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Tenancy;

beforeEach(function () {
    $this->conexionOriginal = config('database.default');
    $this->sqliteOriginal = config('database.connections.sqlite');
    $this->conexionCentralOriginal = config('tenancy.database.central_connection');
    $this->conexionPlantillaOriginal = config('tenancy.database.template_tenant_connection');
    $this->dominiosCentralesOriginal = config('tenancy.central_domains');

    $hostCentral = parse_url(config('app.url'), PHP_URL_HOST)
        ?: 'sistemadeventas.localhost';

    $this->dominioRemeras = 'remeras.'.$hostCentral;
    $this->dominioRopas = 'ropas.'.$hostCentral;

    $this->archivos = [
        'tenant_http_remeras.sqlite',
        'tenant_http_ropas.sqlite',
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
        'tenancy.central_domains' => [$hostCentral],
    ]);

    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');

    // Tablas centrales.
    DB::connection('sqlite')->getSchemaBuilder()->create('tenants', function ($table) {
        $table->string('id')->primary();
        $table->json('data')->nullable();
        $table->unsignedBigInteger('plan_id')->nullable();
        $table->string('estado_suscripcion')->nullable();
        $table->date('fecha_inicio_suscripcion')->nullable();
        $table->date('fecha_fin_suscripcion')->nullable();
        $table->timestamps();
    });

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

    // Creamos las dos bases SQLite independientes.
    foreach ($this->archivos as $archivo) {
        $ruta = database_path($archivo);

        if (file_exists($ruta)) {
            unlink($ruta);
        }

        $pdo = new PDO('sqlite:'.$ruta);

        $pdo->exec('
            CREATE TABLE productos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nombre VARCHAR(255) NOT NULL,
                precio DECIMAL(12,2) NOT NULL
            )
        ');
    }

    // Productos exclusivos de Remeras.
    $pdoRemeras = new PDO(
        'sqlite:'.database_path('tenant_http_remeras.sqlite')
    );

    $pdoRemeras->exec("
        INSERT INTO productos (nombre, precio)
        VALUES ('Remera deportiva', 15000)
    ");

    $pdoRemeras->exec('
        UPDATE productos
        SET id = 101
        WHERE nombre = "Remera deportiva"
    ');

    // Productos exclusivos de Ropas.
    $pdoRopas = new PDO(
        'sqlite:'.database_path('tenant_http_ropas.sqlite')
    );

    $pdoRopas->exec("
        INSERT INTO productos (nombre, precio)
        VALUES ('Pantalón', 25000)
    ");

    $pdoRopas->exec('
        UPDATE productos
        SET id = 202
        WHERE nombre = "Pantalón"
    ');

    // Registramos los tenants sin disparar TenantCreated.
    foreach ([
        'remeras' => [
            'dominio' => $this->dominioRemeras,
            'base' => 'tenant_http_remeras.sqlite',
        ],
        'ropas' => [
            'dominio' => $this->dominioRopas,
            'base' => 'tenant_http_ropas.sqlite',
        ],
    ] as $id => $datos) {
        $tenant = new Tenant(['id' => $id]);
        $tenant->tenancy_db_name = $datos['base'];
        $tenant->saveQuietly();

        $domain = new Domain;
        $domain->domain = $datos['dominio'];
        $domain->tenant_id = $id;
        $domain->save();
    }

    // Ruta de prueba temporal: utiliza el middleware real de tenancy.
    Route::middleware([
        'web',
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
    ])->get('/__tenant-http-isolation-test', function () {
        return response()->json([
            'tenant' => tenant('id'),
            'productos' => DB::connection('tenant')
                ->table('productos')
                ->pluck('nombre')
                ->all(),
        ]);
    });

    Route::middleware([
        'web',
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
    ])->get('/__tenant-product/{id}', function (int $id) {
        $producto = DB::connection('tenant')
            ->table('productos')
            ->where('id', $id)
            ->first();

        if (! $producto) {
            abort(404);
        }

        return response()->json([
            'tenant' => tenant('id'),
            'producto' => $producto,
        ]);
    });
});

afterEach(function () {
    $tenancy = app(Tenancy::class);

    if ($tenancy->initialized) {
        $tenancy->end();
    }

    DB::purge('tenant');
    DB::purge('sqlite');

    foreach ($this->archivos as $archivo) {
        $ruta = database_path($archivo);

        if (file_exists($ruta)) {
            unlink($ruta);
        }
    }

    config([
        'database.default' => $this->conexionOriginal,
        'database.connections.sqlite' => $this->sqliteOriginal,
        'tenancy.database.central_connection' => $this->conexionCentralOriginal,
        'tenancy.database.template_tenant_connection' => $this->conexionPlantillaOriginal,
        'tenancy.central_domains' => $this->dominiosCentralesOriginal,
    ]);

    DB::setDefaultConnection($this->conexionOriginal);
});

it('mantiene los productos aislados entre subdominios mediante HTTP', function () {
    // Solicitud HTTP al tenant Remeras.
    $respuestaRemeras = $this->getJson(
        'http://'.$this->dominioRemeras.'/__tenant-http-isolation-test'
    );

    $respuestaRemeras
        ->assertOk()
        ->assertJsonPath('tenant', 'remeras')
        ->assertJsonPath('productos', ['Remera deportiva']);

    if (app(Tenancy::class)->initialized) {
        app(Tenancy::class)->end();
    }

    DB::purge('tenant');

    // Solicitud HTTP al tenant Ropas.
    $respuestaRopas = $this->getJson(
        'http://'.$this->dominioRopas.'/__tenant-http-isolation-test'
    );

    $respuestaRopas
        ->assertOk()
        ->assertJsonPath('tenant', 'ropas')
        ->assertJsonPath('productos', ['Pantalón']);

    if (app(Tenancy::class)->initialized) {
        app(Tenancy::class)->end();
    }

    DB::purge('tenant');

    // Verificamos que ningún producto del otro tenant aparezca.
    expect($respuestaRemeras->json('productos'))
        ->not->toContain('Pantalón');

    expect($respuestaRopas->json('productos'))
        ->not->toContain('Remera deportiva');
});

it('rechaza un subdominio que no pertenece a ningún tenant', function () {
    $hostDesconocido = 'desconocido.'.
        parse_url(config('app.url'), PHP_URL_HOST);

    $respuesta = $this->getJson(
        'http://'.$hostDesconocido.'/__tenant-http-isolation-test'
    );

    expect($respuesta->status())->not->toBe(200);
});

it('no permite consultar mediante HTTP el producto de otro tenant', function () {
    $productoRemeras = $this->getJson(
        'http://'.$this->dominioRemeras.'/__tenant-product/101'
    );

    $productoRemeras
        ->assertOk()
        ->assertJsonPath('tenant', 'remeras')
        ->assertJsonPath('producto.nombre', 'Remera deportiva');

    if (app(Tenancy::class)->initialized) {
        app(Tenancy::class)->end();
    }

    DB::purge('tenant');

    $this->getJson(
        'http://'.$this->dominioRopas.'/__tenant-product/101'
    )->assertNotFound();

    if (app(Tenancy::class)->initialized) {
        app(Tenancy::class)->end();
    }

    DB::purge('tenant');

    $productoRopas = $this->getJson(
        'http://'.$this->dominioRopas.'/__tenant-product/202'
    );

    $productoRopas
        ->assertOk()
        ->assertJsonPath('tenant', 'ropas')
        ->assertJsonPath('producto.nombre', 'Pantalón');
});
