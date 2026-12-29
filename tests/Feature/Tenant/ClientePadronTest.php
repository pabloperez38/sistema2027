<?php

use App\\Http\\Controllers\\Tenant\\ClienteController;
use App\\Services\\Arca\\PadronArcaService;
use Illuminate\\Http\\Request;
use Illuminate\\Validation\\ValidationException;
use Pabloperez38\\Facturas\\Exceptions\\ArcaSoapFaultException;
use Mockery\\MockInterface;

function requestPadron(array $data)
{
    return (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', $data),
        app(PadronArcaService::class)
    );
}

it('devuelve datos públicos del Padrón sin exponer la respuesta cruda al consultar CUIT', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarDocumento')
            ->with('CUIT', '20-12345678-6', null)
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
            'tipo_documento' => 'CUIT',
            'numero_documento' => '20-12345678-6',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true)['data'])->toMatchArray([
        'taxId' => '20123456786',
        'name' => 'Empresa de prueba',
        'address' => 'Calle 123, Concordia, 3200, Entre Ríos',
    ]);
    expect($response->getData(true)['data'])->not->toHaveKey('raw');
});

it('resuelve un DNI y devuelve los datos del CUIT asociado', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarDocumento')
            ->with('DNI', '27529355', null)
            ->andReturn([
                'taxId' => '20275293556',
                'name' => 'Persona de prueba',
                'address' => null,
                'taxes' => [],
                'activities' => [],
            ]);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'tipo_documento' => 'DNI',
            'numero_documento' => '27529355',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true)['data']['taxId'])->toBe('20275293556');
});

it('solicita elegir un CUIT cuando un DNI tiene más de una coincidencia', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarDocumento')
            ->with('DNI', '27529355', null)
            ->andReturn([
                'multiple' => true,
                'taxIds' => ['20275293556', '27275293558'],
            ]);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'tipo_documento' => 'DNI',
            'numero_documento' => '27529355',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(409)
        ->and($response->getData(true)['taxIds'])->toBe(['20275293556', '27275293558']);
});

it('devuelve no encontrado cuando ARCA no tiene una persona asociada', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->expects('consultarDocumento')
            ->with('DNI', '27529355', null)
            ->andReturn(null);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'tipo_documento' => 'DNI',
            'numero_documento' => '27529355',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(404);
});

it('devuelve 502 cuando ARCA rechaza la autenticación', function () {
    $error = new ArcaSoapFaultException('Servicio no autorizado', 'soap:Server');

    $padron = mock(PadronArcaService::class, function (MockInterface $mock) use ($error) {
        $mock->expects('consultarDocumento')
            ->with('CUIT', '20123456786', null)
            ->andThrow($error);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'tipo_documento' => 'CUIT',
            'numero_documento' => '20123456786',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(502)
        ->and($response->getData(true)['message'])->toBe('No se pudo consultar el Padrón de ARCA.');
});

it('rechaza caracteres no permitidos antes de consultar ARCA', function () {
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('consultarDocumento');
    });

    expect(fn () => (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'tipo_documento' => 'DNI',
            'numero_documento' => '27ABC355',
        ]),
        $padron
    ))->toThrow(ValidationException::class);
});
