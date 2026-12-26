<?php

use App\Http\Controllers\Tenant\ClienteController;
use App\Services\Arca\PadronArcaService;
use Facturas\Errors\ArcaAuthenticationError;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;

it('devuelve datos públicos del Padrón sin exponer la respuesta cruda', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarCuit')
            ->with('20-12345678-6')
            ->andReturn([
                'taxId' => '20123456786',
                'name' => 'Empresa de prueba',
                'address' => [
                    'street' => 'Calle 123',
                    'city' => 'Concordia',
                    'postalCode' => '3200',
                    'province' => 'Entre Ríos',
                ],
                'raw' => ['datosGenerales' => ['informacionInterna' => 'privada']],
            ]);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'cuit' => '20-12345678-6',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true))->toBe([
        'data' => [
            'taxId' => '20123456786',
            'name' => 'Empresa de prueba',
            'address' => 'Calle 123, Concordia, 3200, Entre Ríos',
        ],
    ]);
});

it('devuelve no encontrado cuando ARCA no tiene el CUIT', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarCuit')
            ->with('20123456786')
            ->andReturn(null);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'cuit' => '20123456786',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(404);
    expect($response->getData(true)['message'])
        ->toBe('ARCA no encontró información para ese CUIT.');
});

it('devuelve un diagnóstico seguro cuando ARCA rechaza la autenticación', function () {
    $error = new ArcaAuthenticationError('Servicio no autorizado', [
        'reason' => 'missing_relationship',
        'service' => 'padron-a5',
        'operation' => 'getPersona_v2',
    ]);

    $padron = mock(PadronArcaService::class, function (MockInterface $mock) use ($error) {
        $mock->expects('consultarCuit')
            ->with('20123456786')
            ->andThrow($error);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'cuit' => '20123456786',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(502);
    expect($response->getData(true)['diagnostico'])->toMatchArray([
        'code' => 'ARCA_AUTHENTICATION_ERROR',
        'service' => 'padron-a5',
        'operation' => 'getPersona_v2',
        'reason' => 'missing_relationship',
    ]);
});

it('rechaza caracteres no permitidos antes de consultar ARCA', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('consultarCuit');
    });

    expect(fn () => (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'cuit' => '20ABC12345678',
        ]),
        $padron
    ))->toThrow(ValidationException::class);
});
