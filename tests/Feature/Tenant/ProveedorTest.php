
<?php

use App\Http\Controllers\Tenant\ProveedorController;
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

    $schema->create('proveedores', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('telefono')->nullable();
        $table->string('email')->nullable();
        $table->string('direccion')->nullable();
        $table->string('cuit')->nullable();
        $table->timestamps();
    });

    $schema->create('categorias', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('slug');
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('productos', function ($table) {
        $table->id();

        $table->foreignId('categoria_id')
            ->constrained('categorias');

        $table->foreignId('proveedor_id')
            ->nullable()
            ->constrained('proveedores')
            ->nullOnDelete();

        $table->string('nombre');
        $table->timestamps();
    });

    $this->proveedor = Proveedor::create([
        'nombre' => 'Proveedor de prueba',
        'telefono' => '3456123456',
        'email' => 'proveedor@prueba.com',
        'direccion' => 'Concordia, Entre Ríos',
        'cuit' => '20301234567',
    ]);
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

it('muestra el listado de proveedores', function () {

    $controller = new ProveedorController();

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.proveedores.index');

    expect($response->getData()['proveedores']->total())
        ->toBe(1);
});


/*
|--------------------------------------------------------------------------
| CREATE
|--------------------------------------------------------------------------
*/

it('muestra el formulario de creación de proveedores', function () {

    $controller = new ProveedorController();

    $response = $controller->create();

    expect($response->getName())
        ->toBe('tenant.proveedores.create');
});


/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

it('muestra el formulario de edición de un proveedor', function () {

    $controller = new ProveedorController();

    $response = $controller->edit($this->proveedor->id);

    expect($response->getName())
        ->toBe('tenant.proveedores.edit');

    expect($response->getData()['proveedor']->id)
        ->toBe($this->proveedor->id);
});


/*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

it('crea un proveedor correctamente', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Distribuidora Central',
        'telefono' => '3456123456',
        'email' => 'central@prueba.com',
        'direccion' => 'Calle Principal 123',
        'cuit' => '20309876543',
    ]);

    $response = $controller->store($request);

    $proveedor = Proveedor::where('nombre', 'Distribuidora Central')->first();

    expect($proveedor)->not->toBeNull();
    expect($proveedor->telefono)->toBe('3456123456');
    expect($proveedor->email)->toBe('central@prueba.com');
    expect($proveedor->direccion)->toBe('Calle Principal 123');
    expect($proveedor->cuit)->toBe('20309876543');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('permite crear un proveedor sin datos opcionales', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Proveedor nuevo',
    ]);

    $response = $controller->store($request);

    $proveedor = Proveedor::where('nombre', 'Proveedor nuevo')->first();

    expect($proveedor)->not->toBeNull();
    expect($proveedor->telefono)->toBeNull();
    expect($proveedor->email)->toBeNull();
    expect($proveedor->direccion)->toBeNull();
    expect($proveedor->cuit)->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('rechaza crear un proveedor sin nombre', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => '',
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Proveedor::count())->toBe(1);
});


it('rechaza crear un proveedor con nombre duplicado', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Proveedor de prueba',
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Proveedor::count())->toBe(1);
});


it('rechaza crear un proveedor con email inválido', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Otro proveedor',
        'email' => 'correo-invalido',
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Proveedor::count())->toBe(1);
});


it('rechaza crear un proveedor con email duplicado', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Otro proveedor',
        'email' => 'proveedor@prueba.com',
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Proveedor::count())->toBe(1);
});


it('rechaza crear un proveedor con CUIT duplicado', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores', 'POST', [
        'nombre' => 'Otro proveedor',
        'cuit' => '20301234567',
    ]);

    expect(fn () => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Proveedor::count())->toBe(1);
});


/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza correctamente un proveedor', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Proveedor actualizado',
        'telefono' => '3456987654',
        'email' => 'actualizado@prueba.com',
        'direccion' => 'Nueva dirección 456',
        'cuit' => '20305555555',
    ]);

    $response = $controller->update($request, $this->proveedor);

    $this->proveedor->refresh();

    expect($this->proveedor->nombre)->toBe('Proveedor actualizado');
    expect($this->proveedor->telefono)->toBe('3456987654');
    expect($this->proveedor->email)->toBe('actualizado@prueba.com');
    expect($this->proveedor->direccion)->toBe('Nueva dirección 456');
    expect($this->proveedor->cuit)->toBe('20305555555');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('permite conservar los mismos datos únicos al actualizar', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Proveedor de prueba',
        'telefono' => '3456123456',
        'email' => 'proveedor@prueba.com',
        'direccion' => 'Concordia, Entre Ríos',
        'cuit' => '20301234567',
    ]);

    $response = $controller->update($request, $this->proveedor);

    expect($this->proveedor->fresh()->nombre)
        ->toBe('Proveedor de prueba');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('rechaza actualizar un proveedor sin nombre', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => '',
    ]);

    expect(fn () => $controller->update($request, $this->proveedor))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar un proveedor con nombre de otro existente', function () {

    $otroProveedor = Proveedor::create([
        'nombre' => 'Otro proveedor',
    ]);

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Otro proveedor',
    ]);

    expect(fn () => $controller->update($request, $this->proveedor))
        ->toThrow(ValidationException::class);

    expect($this->proveedor->fresh()->nombre)
        ->toBe('Proveedor de prueba');
});


it('rechaza actualizar un proveedor con email inválido', function () {

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Proveedor de prueba',
        'email' => 'email-invalido',
    ]);

    expect(fn () => $controller->update($request, $this->proveedor))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar un proveedor con email de otro proveedor', function () {

    Proveedor::create([
        'nombre' => 'Otro proveedor',
        'email' => 'otro@prueba.com',
    ]);

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Proveedor de prueba',
        'email' => 'otro@prueba.com',
    ]);

    expect(fn () => $controller->update($request, $this->proveedor))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar un proveedor con CUIT de otro proveedor', function () {

    Proveedor::create([
        'nombre' => 'Otro proveedor',
        'cuit' => '20309999999',
    ]);

    $controller = new ProveedorController();

    $request = Request::create('/proveedores/1', 'PUT', [
        'nombre' => 'Proveedor de prueba',
        'cuit' => '20309999999',
    ]);

    expect(fn () => $controller->update($request, $this->proveedor))
        ->toThrow(ValidationException::class);
});


/*
|--------------------------------------------------------------------------
| DESTROY
|--------------------------------------------------------------------------
*/

it('elimina un proveedor correctamente', function () {

    $controller = new ProveedorController();

    $response = $controller->destroy($this->proveedor);

    expect(Proveedor::find($this->proveedor->id))
        ->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('al eliminar un proveedor conserva sus productos sin proveedor asociado', function () {

    $categoria = DB::table('categorias')->insertGetId([
        'nombre' => 'Electrónica',
        'slug' => 'electronica',
        'estado' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $productoId = DB::table('productos')->insertGetId([
        'categoria_id' => $categoria,
        'proveedor_id' => $this->proveedor->id,
        'nombre' => 'Teclado',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $controller = new ProveedorController();

    $response = $controller->destroy($this->proveedor);

    expect(Proveedor::find($this->proveedor->id))
        ->toBeNull();

    $producto = DB::table('productos')->find($productoId);

    expect($producto)->not->toBeNull();
    expect($producto->proveedor_id)->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});
