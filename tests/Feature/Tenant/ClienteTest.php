
<?php

use App\Http\Controllers\Tenant\ClienteController;
use App\Models\Cliente;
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

    // Listas de precios
    $schema->create('listas_precios', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->boolean('activa')->default(true);
        $table->boolean('predeterminada')->default(false);
        $table->timestamps();
    });

    // Creamos una lista activa para las pruebas
    $this->listaPrecioId = DB::table('listas_precios')->insertGetId([
        'nombre' => 'Minorista',
        'activa' => true,
        'predeterminada' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $schema->create('clientes', function ($table) {
        $table->id();
        $table->string('nombre');
        $table->string('telefono')->nullable();
        $table->string('direccion')->nullable();
        $table->boolean('es_consumidor_final')->default(false);
        $table->string('tipo_documento', 10)->nullable();
        $table->string('numero_documento', 20)->nullable();
        $table->unsignedSmallInteger('condicion_iva')->nullable();
        $table->foreignId('lista_precio_id')
            ->nullable()
            ->constrained('listas_precios');
        $table->timestamps();
    });

    $schema->create('cobros', function ($table) {
        $table->id();
        $table->foreignId('cliente_id')->constrained('clientes');
        $table->timestamps();
    });

    // Ventas: el controlador consulta si el cliente tiene movimientos antes de eliminarlo.
    $schema->create('ventas', function ($table) {
        $table->id();
        $table->foreignId('cliente_id')->constrained('clientes');
        $table->timestamps();
    });

    // Consumidor Final: debe ser siempre el ID 1
    $this->consumidorFinal = Cliente::create([
        'nombre' => 'Consumidor Final',
        'es_consumidor_final' => true,
    ]);

    // Cliente común: tendrá el ID 2
    $this->cliente = Cliente::create([
        'nombre' => 'Juan Pérez',
        'telefono' => '3456123456',
        'direccion' => 'Concordia, Entre Ríos',
        'lista_precio_id' => $this->listaPrecioId,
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

it('muestra el listado de clientes', function () {

    $controller = new ClienteController();

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.clientes.index');

    expect($response->getData()['clientes']->total())
        ->toBe(2);
});


/*
|--------------------------------------------------------------------------
| CREATE
|--------------------------------------------------------------------------
*/

it('muestra el formulario de creación de clientes', function () {

    $controller = new ClienteController();

    $response = $controller->create();

    expect($response->getName())
        ->toBe('tenant.clientes.create');
});


/*
|--------------------------------------------------------------------------
| SHOW
|--------------------------------------------------------------------------
*/

it('muestra los datos de un cliente', function () {

    $controller = new ClienteController();

    $response = $controller->show($this->cliente);

    expect($response->getName())
        ->toBe('tenant.clientes.show');

    expect($response->getData()['cliente']->id)
        ->toBe($this->cliente->id);
});


/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

it('muestra el formulario de edición de un cliente común', function () {

    $controller = new ClienteController();

    $response = $controller->edit($this->cliente);

    expect($response->getName())
        ->toBe('tenant.clientes.edit');

    expect($response->getData()['cliente']->id)
        ->toBe($this->cliente->id);
});


it('impide editar al Consumidor Final', function () {

    $controller = new ClienteController();

    $response = $controller->edit($this->consumidorFinal);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');

    expect($response->getSession()->get('swal')['title'])
        ->toBe('Cliente protegido');

    expect($response->getTargetUrl())
        ->toContain('clientes');
});


it('impide editar al cliente con ID 1 aunque no tenga la marca de Consumidor Final', function () {

    $this->consumidorFinal->update([
        'es_consumidor_final' => false,
    ]);

    $controller = new ClienteController();

    $response = $controller->edit($this->consumidorFinal);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});


/*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

it('crea un cliente correctamente', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => 'María González',
        'telefono' => '3456987654',
        'direccion' => 'Calle Principal 123',
        'lista_precio_id' => $this->listaPrecioId,
    ]);

    $response = $controller->store($request);

    $cliente = Cliente::where('nombre', 'María González')->first();

    expect($cliente)->not->toBeNull();
    expect($cliente->telefono)->toBe('3456987654');
    expect($cliente->direccion)->toBe('Calle Principal 123');
    expect($cliente->es_consumidor_final)->toBeFalse();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('permite crear un cliente sin teléfono ni dirección', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => 'Cliente nuevo',
        'lista_precio_id' => $this->listaPrecioId,
    ]);

    $response = $controller->store($request);

    $cliente = Cliente::where('nombre', 'Cliente nuevo')->first();

    expect($cliente)->not->toBeNull();
    expect($cliente->telefono)->toBeNull();
    expect($cliente->direccion)->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('rechaza crear un cliente sin nombre', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => '',
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Cliente::count())->toBe(2);
});


it('rechaza crear un cliente con nombre superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear un cliente con teléfono superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => 'Cliente nuevo',
        'telefono' => str_repeat('1', 256),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


it('rechaza crear un cliente con dirección superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes', 'POST', [
        'nombre' => 'Cliente nuevo',
        'direccion' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);
});


/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza correctamente un cliente', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => 'Juan actualizado',
        'telefono' => '3456999999',
        'direccion' => 'Nueva dirección 456',
        'lista_precio_id' => $this->listaPrecioId,
    ]);

    $response = $controller->update($request, $this->cliente);

    $this->cliente->refresh();

    expect($this->cliente->nombre)->toBe('Juan actualizado');
    expect($this->cliente->telefono)->toBe('3456999999');
    expect($this->cliente->direccion)->toBe('Nueva dirección 456');
    expect($this->cliente->lista_precio_id)->toBe($this->listaPrecioId);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('permite conservar los datos opcionales vacíos al actualizar', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => 'Juan Pérez',
        'telefono' => '',
        'direccion' => '',
        'lista_precio_id' => $this->listaPrecioId,
    ]);

    $response = $controller->update($request, $this->cliente);

    $cliente = $this->cliente->fresh();

    expect($cliente->telefono)->toBe('');
    expect($cliente->direccion)->toBe('');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('rechaza actualizar un cliente sin nombre', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => '',
    ]);

    expect(fn() => $controller->update($request, $this->cliente))
        ->toThrow(ValidationException::class);

    expect($this->cliente->fresh()->nombre)
        ->toBe('Juan Pérez');
});


it('rechaza actualizar un cliente con nombre superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->update($request, $this->cliente))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar un cliente con teléfono superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => 'Juan Pérez',
        'telefono' => str_repeat('1', 256),
    ]);

    expect(fn() => $controller->update($request, $this->cliente))
        ->toThrow(ValidationException::class);
});


it('rechaza actualizar un cliente con dirección superior a 255 caracteres', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/1', 'PUT', [
        'nombre' => 'Juan Pérez',
        'direccion' => str_repeat('A', 256),
    ]);

    expect(fn() => $controller->update($request, $this->cliente))
        ->toThrow(ValidationException::class);
});


it('impide modificar al Consumidor Final', function () {

    $controller = new ClienteController();

    $request = Request::create('/clientes/2', 'PUT', [
        'nombre' => 'Nombre modificado',
        'telefono' => '1111111111',
        'direccion' => 'Dirección modificada',
    ]);

    $response = $controller->update($request, $this->consumidorFinal);

    expect($this->consumidorFinal->fresh()->nombre)
        ->toBe('Consumidor Final');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});


it('impide modificar al cliente con ID 1 aunque no tenga la marca de Consumidor Final', function () {

    $this->consumidorFinal->update([
        'es_consumidor_final' => false,
    ]);

    $controller = new ClienteController();

    $request = Request::create('/clientes/2', 'PUT', [
        'nombre' => 'Nombre modificado',
    ]);

    $response = $controller->update($request, $this->consumidorFinal);

    expect($this->consumidorFinal->fresh()->nombre)
        ->toBe('Consumidor Final');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});


/*
|--------------------------------------------------------------------------
| DESTROY
|--------------------------------------------------------------------------
*/

it('elimina correctamente un cliente común', function () {

    $controller = new ClienteController();

    $response = $controller->destroy($this->cliente);

    expect(Cliente::find($this->cliente->id))
        ->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});


it('impide eliminar al Consumidor Final', function () {

    $controller = new ClienteController();

    $response = $controller->destroy($this->consumidorFinal);

    expect(Cliente::find($this->consumidorFinal->id))
        ->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});


it('impide eliminar al cliente con ID 1 aunque no tenga la marca de Consumidor Final', function () {

    $this->consumidorFinal->update([
        'es_consumidor_final' => false,
    ]);

    $controller = new ClienteController();

    $response = $controller->destroy($this->consumidorFinal);

    expect(Cliente::find($this->consumidorFinal->id))
        ->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});


/*
|--------------------------------------------------------------------------
| RELACIONES
|--------------------------------------------------------------------------
*/

it('permite consultar la relación de cobros de un cliente', function () {

    $this->cliente->cobros()->create([]);

    expect($this->cliente->cobros()->count())
        ->toBe(1);
});
