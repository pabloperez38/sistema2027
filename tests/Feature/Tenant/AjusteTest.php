
<?php

use App\Http\Controllers\Tenant\AjusteController;
use App\Models\Ajuste;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    $schema->create('ajustes', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('telefono')->nullable();
        $table->string('direccion')->nullable();
        $table->string('email')->nullable();
        $table->string('descripcion')->nullable();
        $table->string('logo')->nullable();
        $table->timestamps();
    });

    Storage::fake('public');
});

afterEach(function () {

    DB::disconnect('tenant_testing');
    DB::setDefaultConnection(config('database.default'));
});


/*
|--------------------------------------------------------------------------
| INDEX
|--------------------------------------------------------------------------
*/

it('muestra la pantalla de ajustes sin registros existentes', function () {

    $controller = new AjusteController();

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.ajustes.index');

    expect($response->getData()['ajustes'])
        ->toBeNull();
});


it('muestra los ajustes existentes', function () {

    $ajuste = Ajuste::create([
        'nombre' => 'Mi negocio',
        'telefono' => '3456123456',
        'direccion' => 'Concordia',
        'email' => 'negocio@example.com',
        'descripcion' => 'Descripción del negocio',
    ]);

    $controller = new AjusteController();

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.ajustes.index');

    expect($response->getData()['ajustes']->id)
        ->toBe($ajuste->id);

    expect($response->getData()['ajustes']->nombre)
        ->toBe('Mi negocio');
});


/*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

it('crea los ajustes correctamente cuando no existen', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'telefono' => '3456123456',
        'direccion' => 'Concordia, Entre Ríos',
        'email' => 'negocio@example.com',
        'descripcion' => 'Descripción del negocio',
    ]);

    $response = $controller->store($request);

    $ajuste = Ajuste::first();

    expect($ajuste)->not->toBeNull();
    expect($ajuste->nombre)->toBe('Mi negocio');
    expect($ajuste->telefono)->toBe('3456123456');
    expect($ajuste->direccion)->toBe('Concordia, Entre Ríos');
    expect($ajuste->email)->toBe('negocio@example.com');
    expect($ajuste->descripcion)->toBe('Descripción del negocio');

    expect(Ajuste::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');

    expect($response->getTargetUrl())
        ->toContain('ajustes');
});


it('permite crear los ajustes sin campos opcionales', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
    ]);

    $controller->store($request);

    $ajuste = Ajuste::first();

    expect($ajuste)->not->toBeNull();
    expect($ajuste->nombre)->toBe('Mi negocio');
    expect($ajuste->telefono)->toBeNull();
    expect($ajuste->direccion)->toBeNull();
    expect($ajuste->email)->toBeNull();
    expect($ajuste->descripcion)->toBeNull();
    expect($ajuste->logo)->toBeNull();
});


it('rechaza crear los ajustes sin nombre', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => '',
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Ajuste::count())->toBe(0);
});


it('rechaza crear los ajustes con nombre superior a 255 caracteres', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear los ajustes con teléfono superior a 20 caracteres', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'telefono' => str_repeat('1', 21),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear los ajustes con dirección superior a 255 caracteres', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'direccion' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear los ajustes con email inválido', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'email' => 'correo-invalido',
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear los ajustes con email superior a 255 caracteres', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'email' => str_repeat('a', 247) . '@test.com',
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear los ajustes con descripción superior a 500 caracteres', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
        'descripcion' => str_repeat('A', 501),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza los ajustes existentes correctamente', function () {

    $ajuste = Ajuste::create([
        'nombre' => 'Negocio anterior',
        'telefono' => '1111111111',
        'direccion' => 'Dirección anterior',
        'email' => 'anterior@example.com',
        'descripcion' => 'Descripción anterior',
    ]);

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Negocio actualizado',
        'telefono' => '3456999999',
        'direccion' => 'Nueva dirección',
        'email' => 'nuevo@example.com',
        'descripcion' => 'Nueva descripción',
    ]);

    $response = $controller->store($request);

    $ajuste->refresh();

    expect($ajuste->nombre)->toBe('Negocio actualizado');
    expect($ajuste->telefono)->toBe('3456999999');
    expect($ajuste->direccion)->toBe('Nueva dirección');
    expect($ajuste->email)->toBe('nuevo@example.com');
    expect($ajuste->descripcion)->toBe('Nueva descripción');

    expect(Ajuste::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('conserva el logo existente cuando no se carga uno nuevo', function () {

    Storage::disk('public')->put('logos/anterior.png', 'logo anterior');

    $ajuste = Ajuste::create([
        'nombre' => 'Mi negocio',
        'logo' => 'logos/anterior.png',
    ]);

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Negocio actualizado',
    ]);

    $controller->store($request);

    $ajuste->refresh();

    expect($ajuste->nombre)->toBe('Negocio actualizado');
    expect($ajuste->logo)->toBe('logos/anterior.png');

    Storage::disk('public')->assertExists('logos/anterior.png');
});


/*
|--------------------------------------------------------------------------
| LOGO
|--------------------------------------------------------------------------
*/

it('permite cargar un logo correctamente', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
    ], [], [
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);

    $controller->store($request);

    $ajuste = Ajuste::first();

    expect($ajuste)->not->toBeNull();
    expect($ajuste->logo)->not->toBeNull();
    expect($ajuste->logo)->toStartWith('logos/');

    Storage::disk('public')->assertExists($ajuste->logo);
});


it('reemplaza el logo anterior al cargar uno nuevo', function () {

    Storage::disk('public')->put('logos/anterior.png', 'logo anterior');

    $ajuste = Ajuste::create([
        'nombre' => 'Mi negocio',
        'logo' => 'logos/anterior.png',
    ]);

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio actualizado',
    ], [], [
        'logo' => UploadedFile::fake()->image('nuevo.png'),
    ]);

    $controller->store($request);

    $ajuste->refresh();

    expect($ajuste->logo)->not->toBe('logos/anterior.png');

    Storage::disk('public')->assertMissing('logos/anterior.png');
    Storage::disk('public')->assertExists($ajuste->logo);
});


it('rechaza cargar un archivo que no sea una imagen', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
    ], [], [
        'logo' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Ajuste::count())->toBe(0);
});


it('rechaza cargar un logo superior a 2 MB', function () {

    $controller = new AjusteController();

    $request = Request::create('/ajustes', 'POST', [
        'nombre' => 'Mi negocio',
    ], [], [
        'logo' => UploadedFile::fake()->image('logo.png')->size(2049),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Ajuste::count())->toBe(0);
});
