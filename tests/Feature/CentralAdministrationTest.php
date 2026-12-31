<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function crearUsuarioAdministradorCentral(): User
{
    $usuario = User::factory()->create();
    $usuario->forceFill(['es_admin' => true])->save();

    return $usuario;
}

function crearPlanCentral(array $atributos = []): Plan
{
    return Plan::create(array_merge([
        'nombre' => 'Plan Prueba',
        'slug' => 'plan-prueba',
        'precio' => 15000,
        'intervalo' => 'mensual',
        'limite_productos' => 100,
        'limite_categorias' => 20,
        'limite_listas_precios' => 5,
        'limite_sucursales' => 3,
        'color' => 'primary',
        'soporte_whatsapp' => false,
        'dominio_personalizado' => false,
        'destacado' => false,
        'activo' => true,
    ], $atributos));
}

function crearTenantCentralDePrueba(array $atributos): Tenant
{
    $tenant = new Tenant($atributos);
    $tenant->saveQuietly();

    return $tenant;
}

it('niega las rutas centrales a invitados y usuarios no administradores', function () {
    $this->get(route('admin.tenants.index'))
        ->assertRedirect('/login');

    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->get(route('admin.tenants.index'))
        ->assertRedirect('/');
});

it('muestra el alta de comercios sin solicitar una contraseña', function () {
    crearPlanCentral();

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->get(route('admin.tenants.create'))
        ->assertOk()
        ->assertViewIs('admin.tenants.create')
        ->assertSee('El administrador establecerá su propia contraseña.')
        ->assertDontSee('name="password"');
});

it('permite al administrador central listar tenants y planes', function () {
    crearPlanCentral();

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->get(route('admin.tenants.index'))
        ->assertOk()
        ->assertViewIs('admin.tenants.index');

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->get(route('admin.planes.index'))
        ->assertOk()
        ->assertViewIs('admin.planes.index');
});

it('crea y actualiza un plan desde la administracion central', function () {
    $administrador = crearUsuarioAdministradorCentral();

    $this->actingAs($administrador)
        ->post(route('admin.planes.store'), [
            'nombre' => 'Plan Empresarial',
            'slug' => 'plan-empresarial',
            'descripcion' => 'Plan para comercios',
            'precio' => 25000,
            'intervalo' => 'mensual',
            'limite_productos' => 500,
            'limite_categorias' => 50,
            'limite_listas_precios' => 10,
            'limite_sucursales' => 5,
            'color' => 'success',
            'activo' => '1',
        ])
        ->assertRedirect(route('admin.planes.index'));

    $plan = Plan::where('slug', 'plan-empresarial')->firstOrFail();

    expect($plan->nombre)->toBe('Plan Empresarial');
    expect((float) $plan->precio)->toBe(25000.0);
    expect((int) $plan->limite_listas_precios)->toBe(10);

    $this->actingAs($administrador)
        ->put(route('admin.planes.update', $plan), [
            'nombre' => 'Plan Empresarial Actualizado',
            'slug' => 'plan-empresarial',
            'descripcion' => 'Descripcion actualizada',
            'precio' => 30000,
            'intervalo' => 'anual',
            'limite_productos' => 600,
            'limite_categorias' => 60,
            'limite_listas_precios' => 15,
            'limite_sucursales' => 6,
            'color' => 'warning',
            'activo' => '1',
        ])
        ->assertRedirect(route('admin.planes.index'));

    $plan->refresh();

    expect($plan->nombre)->toBe('Plan Empresarial Actualizado');
    expect((float) $plan->precio)->toBe(30000.0);
    expect((int) $plan->limite_listas_precios)->toBe(15);
});

it('rechaza eliminar un plan que tiene tenants suscriptos', function () {
    $plan = crearPlanCentral();

    crearTenantCentralDePrueba([
        'id' => 'tienda-plan',
        'name' => 'Tienda Plan',
        'plan_id' => $plan->id,
        'estado_suscripcion' => 'activa',
        'fecha_inicio_suscripcion' => '2026-12-01',
        'fecha_fin_suscripcion' => '2026-12-31',
    ]);

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->delete(route('admin.planes.destroy', $plan))
        ->assertRedirect(route('admin.planes.index'));

    $this->assertDatabaseHas('planes', ['id' => $plan->id]);
});

it('informa disponibilidad, reserva y ocupacion de subdominios', function () {
    $administrador = crearUsuarioAdministradorCentral();

    crearTenantCentralDePrueba([
        'id' => 'tiendaexistente',
        'name' => 'Tienda Existente',
        'plan_id' => null,
        'estado_suscripcion' => 'activa',
    ]);

    $this->actingAs($administrador)
        ->getJson(route('admin.tenants.check-subdomain', [
            'subdomain' => 'admin',
        ]))
        ->assertOk()
        ->assertJsonPath('status', 'reserved');

    $this->actingAs($administrador)
        ->getJson(route('admin.tenants.check-subdomain', [
            'subdomain' => 'tiendaexistente',
        ]))
        ->assertOk()
        ->assertJsonPath('status', 'taken');

    $this->actingAs($administrador)
        ->getJson(route('admin.tenants.check-subdomain', [
            'subdomain' => 'tiendanueva',
        ]))
        ->assertOk()
        ->assertJsonPath('status', 'available');
});

it('renueva la suscripcion de un tenant desde administracion central', function () {
    $plan = crearPlanCentral();

    $tenant = crearTenantCentralDePrueba([
        'id' => 'tiendarenovada',
        'name' => 'Tienda Renovada',
        'plan_id' => $plan->id,
        'estado_suscripcion' => 'activa',
        'fecha_inicio_suscripcion' => '2026-01-01',
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    $this->travelTo('2026-12-21 12:00:00');

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->post(route('admin.tenants.renovar', $tenant), [
            'plan_id' => $plan->id,
            'meses' => 3,
        ])
        ->assertRedirect(route('admin.tenants.index'));

    $tenant->refresh();

    expect($tenant->estado_suscripcion)->toBe('activa');
    expect($tenant->fecha_fin_suscripcion)->toBe('2027-03-25');
    expect((int) $tenant->plan_id)->toBe($plan->id);
});

it('limpia el alta del comercio cuando falla la preparacion de la base tenant', function () {
    // Simula un fallo antes de que Stancl termine de crear y migrar la base.
    // El resto del flujo debe detectar el error y eliminar el tenant incompleto.
    Event::fake([
        \Stancl\Tenancy\Events\TenantCreated::class,
    ]);

    $plan = crearPlanCentral();

    $this->actingAs(crearUsuarioAdministradorCentral())
        ->post(route('admin.tenants.store'), [
            'name' => 'Tienda Fallida',
            'subdomain' => 'tiendafallida',
            'plan_id' => $plan->id,
            'dias_suscripcion' => 30,
            'owner_name' => 'Administrador',
            'email' => 'admin@tiendafallida.test',
        ])
        ->assertRedirect(route('admin.tenants.create'))
        ->assertSessionHas('swal.icon', 'error');

    $this->assertDatabaseMissing('tenants', [
        'id' => 'tiendafallida',
    ]);

    $this->assertDatabaseMissing('domains', [
        'domain' => 'tiendafallida.' . config('tenancy.central_domains.0'),
    ]);
});
