
<?php

use App\Http\Middleware\VerificarSuscripcion;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00'));

    Route::middleware(VerificarSuscripcion::class)
        ->get('/__suscripcion-http-test', function () {
            return response('Acceso permitido', 200);
        });
});

afterEach(function () {
    Carbon::setTestNow();
});

it('no considera vencida una suscripcion con fecha futura', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    expect($tenant->estaVencido())->toBeFalse();
});

it('considera vencida una suscripcion con fecha anterior a hoy', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-17',
    ]);

    expect($tenant->estaVencido())->toBeTrue();
});

it('no considera vencida una suscripcion que finaliza hoy', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-18',
    ]);

    expect($tenant->estaVencido())->toBeFalse();
});

it('no considera vencida una suscripcion sin fecha de finalizacion', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => null,
    ]);

    expect($tenant->estaVencido())->toBeFalse();
});

it('devuelve null como dias restantes cuando no hay fecha de finalizacion', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => null,
    ]);

    expect($tenant->diasRestantes())->toBeNull();
});

it('calcula correctamente los dias restantes de una suscripcion', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    expect($tenant->diasRestantes())->toBe(7);
});

it('devuelve cero dias restantes cuando la suscripcion finaliza hoy', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-18',
    ]);

    expect($tenant->diasRestantes())->toBe(0);
});

it('devuelve dias restantes negativos cuando la suscripcion esta vencida', function () {
    $tenant = new Tenant([
        'fecha_fin_suscripcion' => '2026-12-15',
    ]);

    expect($tenant->diasRestantes())->toBe(-3);
});
it('permite el acceso cuando la suscripcion esta activa', function () {
    $tenant = new Tenant([
        'estado_suscripcion' => 'activa',
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    expect(in_array($tenant->estado_suscripcion, ['activa', 'prueba_gratis']))
        ->toBeTrue();

    expect($tenant->estaVencido())->toBeFalse();
});

it('permite el acceso cuando la suscripcion es de prueba gratis sin vencimiento', function () {
    $tenant = new Tenant([
        'estado_suscripcion' => 'prueba_gratis',
        'fecha_fin_suscripcion' => null,
    ]);

    expect(in_array($tenant->estado_suscripcion, ['activa', 'prueba_gratis']))
        ->toBeTrue();

    expect($tenant->estaVencido())->toBeFalse();
});

it('bloquea el acceso cuando la suscripcion esta cancelada', function () {
    $tenant = new Tenant([
        'estado_suscripcion' => 'cancelada',
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    expect(in_array($tenant->estado_suscripcion, ['activa', 'prueba_gratis']))
        ->toBeFalse();
});

it('bloquea el acceso cuando la suscripcion esta vencida', function () {
    $tenant = new Tenant([
        'estado_suscripcion' => 'activa',
        'fecha_fin_suscripcion' => '2026-12-17',
    ]);

    expect($tenant->estaVencido())->toBeTrue();
});
function ejecutarMiddlewareSuscripcion(Tenant $tenant): Response
{
    tenancy()->initialize($tenant);

    $request = Request::create('/dashboard', 'GET');

    $middleware = new VerificarSuscripcion();

    return $middleware->handle(
        $request,
        fn ($request) => new Response('Acceso permitido', 200)
    );
}

afterEach(function () {
    tenancy()->end();
});

it('ejecuta el middleware y permite una suscripcion activa', function () {
    $tenant = new Tenant([
        'id' => 'tenant-activo',
        'estado_suscripcion' => 'activa',
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    $response = ejecutarMiddlewareSuscripcion($tenant);

    expect($response->getStatusCode())->toBe(200);
});

it('ejecuta el middleware y permite una prueba gratis sin vencimiento', function () {
    $tenant = new Tenant([
        'id' => 'tenant-prueba',
        'estado_suscripcion' => 'prueba_gratis',
        'fecha_fin_suscripcion' => null,
    ]);

    $response = ejecutarMiddlewareSuscripcion($tenant);

    expect($response->getStatusCode())->toBe(200);
});

it('ejecuta el middleware y redirige una suscripcion cancelada', function () {
    $tenant = new Tenant([
        'id' => 'tenant-cancelado',
        'estado_suscripcion' => 'cancelada',
        'fecha_fin_suscripcion' => '2026-12-25',
    ]);

    $response = ejecutarMiddlewareSuscripcion($tenant);

    expect($response->isRedirect())->toBeTrue();
});

it('ejecuta el middleware y redirige una suscripcion vencida', function () {
    $tenant = new Tenant([
        'id' => 'tenant-vencido',
        'estado_suscripcion' => 'activa',
        'fecha_fin_suscripcion' => '2026-12-17',
    ]);

    $response = ejecutarMiddlewareSuscripcion($tenant);

    expect($response->isRedirect())->toBeTrue();
});

it('permite solicitudes HTTP segun estados de suscripcion permitidos', function (
    string $estado,
    ?string $fechaFin
) {
    $tenant = new Tenant([
        'id' => 'tenant-http-permitido',
        'estado_suscripcion' => $estado,
        'fecha_fin_suscripcion' => $fechaFin,
    ]);

    tenancy()->initialize($tenant);

    $this->get('/__suscripcion-http-test')
        ->assertOk()
        ->assertSeeText('Acceso permitido');
})->with([
    'activa con fecha futura' => ['activa', '2026-12-25'],
    'activa que vence hoy' => ['activa', '2026-12-18'],
    'activa sin fecha de fin' => ['activa', null],
    'prueba gratis vigente' => ['prueba_gratis', '2026-12-25'],
    'prueba gratis sin fecha de fin' => ['prueba_gratis', null],
]);

it('redirige solicitudes HTTP segun estados de suscripcion bloqueados', function (
    string $estado,
    ?string $fechaFin
) {
    $tenant = new Tenant([
        'id' => 'tenant-http-bloqueado',
        'estado_suscripcion' => $estado,
        'fecha_fin_suscripcion' => $fechaFin,
    ]);

    tenancy()->initialize($tenant);

    $this->get('/__suscripcion-http-test')
        ->assertRedirect(route('suscripcion.vencida'));
})->with([
    'activa vencida' => ['activa', '2026-12-17'],
    'prueba gratis vencida' => ['prueba_gratis', '2026-12-17'],
    'cancelada' => ['cancelada', '2026-12-25'],
    'vencida' => ['vencida', '2026-12-25'],
    'estado nulo' => ['', null],
]);