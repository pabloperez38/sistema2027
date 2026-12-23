
<?php

use App\Http\Controllers\Tenant\CategoriaController;
use App\Models\Categoria;
use App\Models\Plan;
use App\Models\Producto;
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
        $table->string('nombre')->unique();
        $table->string('slug')->unique();
        $table->boolean('estado')->default(true);
        $table->timestamps();
    });

    $schema->create('productos', function ($table) {
        $table->id();
        $table->foreignId('categoria_id')
            ->constrained('categorias');
        $table->string('codigo')->nullable();
        $table->string('nombre');
        $table->timestamps();
    });

    $this->categoria = Categoria::create([
        'nombre' => 'Electrónica',
        'slug' => 'electronica',
        'estado' => true,
    ]);

    // Helper para configurar un tenant y su plan de prueba.
    $this->configurarTenant = function (?int $limiteCategorias, bool $conPlan = true) {

        $tenant = new Tenant([
            'id' => 'tenant-prueba',
        ]);

        $plan = $conPlan
            ? new Plan([
                'nombre' => 'Plan de prueba',
                'slug' => 'plan-prueba',
                'limite_categorias' => $limiteCategorias,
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

it('muestra el listado de categorías', function () {

    $controller = new CategoriaController;

    $response = $controller->index();

    expect($response->getName())
        ->toBe('tenant.categorias.index');

    expect($response->getData()['categorias']->total())
        ->toBe(1);
});

/*
|--------------------------------------------------------------------------
| CREATE
|--------------------------------------------------------------------------
*/
it('muestra el formulario de creación de categorías', function () {

    // Configuramos un tenant con un plan que permite crear categorías.
    ($this->configurarTenant)(10);

    $controller = new CategoriaController;

    $response = $controller->create();

    expect($response->getName())
        ->toBe('tenant.categorias.create');
});

/*
|--------------------------------------------------------------------------
| EDIT
|--------------------------------------------------------------------------
*/

it('muestra el formulario de edición de una categoría', function () {

    $controller = new CategoriaController;

    $response = $controller->edit($this->categoria->id);

    expect($response->getName())
        ->toBe('tenant.categorias.edit');

    expect($response->getData()['categoria']->id)
        ->toBe($this->categoria->id);
});

/*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

it('crea una categoría correctamente', function () {

    ($this->configurarTenant)(10);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    $categoria = Categoria::where('nombre', 'Informática')->first();

    expect($categoria)->not->toBeNull();
    expect($categoria->slug)->toBe('informatica');
    expect((bool) $categoria->estado)->toBeTrue();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('rechaza la creación de una categoría sin nombre', function () {

    ($this->configurarTenant)(10);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => '',
        'estado' => 1,
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Categoria::count())->toBe(1);
});

it('rechaza la creación de una categoría con nombre duplicado', function () {

    ($this->configurarTenant)(10);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Electrónica',
        'estado' => 1,
    ]);

    expect(fn() => $controller->store($request))
        ->toThrow(ValidationException::class);

    expect(Categoria::count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| UPDATE
|--------------------------------------------------------------------------
*/

it('actualiza correctamente una categoría', function () {

    $controller = new CategoriaController;

    $request = Request::create('/categorias/1', 'PUT', [
        'nombre' => 'Tecnología',
        'estado' => 0,
    ]);

    $response = $controller->update($request, $this->categoria);

    $this->categoria->refresh();

    expect($this->categoria->nombre)->toBe('Tecnología');
    expect($this->categoria->slug)->toBe('tecnologia');
    expect((bool) $this->categoria->estado)->toBeFalse();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('permite conservar el mismo nombre al actualizar una categoría', function () {

    $controller = new CategoriaController;

    $request = Request::create('/categorias/1', 'PUT', [
        'nombre' => 'Electrónica',
        'estado' => 1,
    ]);

    $response = $controller->update($request, $this->categoria);

    $this->categoria->refresh();

    expect($this->categoria->nombre)->toBe('Electrónica');
    expect($this->categoria->slug)->toBe('electronica');

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('rechaza actualizar una categoría sin nombre', function () {

    $controller = new CategoriaController;

    $request = Request::create('/categorias/1', 'PUT', [
        'nombre' => '',
        'estado' => 1,
    ]);

    expect(fn() => $controller->update($request, $this->categoria))
        ->toThrow(ValidationException::class);
});

it('rechaza actualizar una categoría con el nombre de otra existente', function () {

    $otraCategoria = Categoria::create([
        'nombre' => 'Hogar',
        'slug' => 'hogar',
        'estado' => true,
    ]);

    $controller = new CategoriaController;

    $request = Request::create('/categorias/1', 'PUT', [
        'nombre' => 'Hogar',
        'estado' => 1,
    ]);

    expect(fn() => $controller->update($request, $this->categoria))
        ->toThrow(ValidationException::class);

    expect($this->categoria->fresh()->nombre)
        ->toBe('Electrónica');
});

/*
|--------------------------------------------------------------------------
| DESTROY
|--------------------------------------------------------------------------
*/

it('elimina una categoría que no tiene productos asociados', function () {

    $controller = new CategoriaController;

    $response = $controller->destroy($this->categoria->id);

    expect(Categoria::find($this->categoria->id))
        ->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('no permite eliminar una categoría que tiene productos asociados', function () {

    Producto::create([
        'categoria_id' => $this->categoria->id,
        'nombre' => 'Teclado',
    ]);

    $controller = new CategoriaController;

    $response = $controller->destroy($this->categoria->id);

    expect(Categoria::find($this->categoria->id))
        ->not->toBeNull();

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('error');
});

/*
|--------------------------------------------------------------------------
| LÍMITES DEL PLAN
|--------------------------------------------------------------------------
*/

it('rechaza la creación cuando el tenant no tiene un plan', function () {

    ($this->configurarTenant)(null, false);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Categoria::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('error');
});

it('permite crear categorías mientras no se alcance el límite del plan', function () {

    // Ya existe una categoría. El plan permite 2.
    ($this->configurarTenant)(2);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Categoria::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});

it('impide superar el límite de categorías del plan', function () {

    // Ya existe una categoría y el límite contratado es 1.
    ($this->configurarTenant)(1);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Categoria::count())->toBe(1);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('mantiene el limite de categorias ante dos solicitudes consecutivas', function () {
    // Ya existe una categoría y el plan permite crear una adicional.
    ($this->configurarTenant)(2);

    $controller = new CategoriaController;

    $primeraSolicitud = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $primeraRespuesta = $controller->store($primeraSolicitud);

    expect($primeraRespuesta->getSession()->get('swal')['icon'])
        ->toBe('success');

    $segundaSolicitud = Request::create('/categorias', 'POST', [
        'nombre' => 'Oficina',
        'estado' => 1,
    ]);

    $segundaRespuesta = $controller->store($segundaSolicitud);

    expect(Categoria::count())->toBe(2);
    expect($segundaRespuesta->getSession()->get('swal')['icon'])
        ->toBe('warning');
});

it('permite crear categorías cuando el plan es ilimitado', function () {

    // NULL significa ilimitado.
    ($this->configurarTenant)(null);

    $controller = new CategoriaController;

    $request = Request::create('/categorias', 'POST', [
        'nombre' => 'Informática',
        'estado' => 1,
    ]);

    $response = $controller->store($request);

    expect(Categoria::count())->toBe(2);

    expect($response->getSession()->get('swal')['icon'])
        ->toBe('success');
});
