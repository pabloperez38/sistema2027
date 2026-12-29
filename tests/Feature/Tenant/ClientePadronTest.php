<?php

use App\Http\Controllers\Tenant\ClienteController;
use App\Services\Arca\PadronArcaService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Pabloperez38\Facturas\Exceptions\ArcaSoapFaultException;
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
            'personType' => null,
            'address' => 'Calle 123, Concordia, 3200, Entre Ríos',
            'condition' => null,
            'taxes' => [],
            'activities' => [],
            'errors' => [],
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

it('devuelve las observaciones de ARCA cuando no puede mostrar los datos del contribuyente', function () {
    $mensaje = 'La CUIT registra pendiente la constitución del domicilio fiscal electrónico de acuerdo a lo normado en la RG 4280/18 AFIP.';
    $padron = mock(PadronArcaService::class, function (MockInterface $mock) use ($mensaje) {
        $mock->expects('consultarCuit')
            ->with('27255820422')
            ->andReturn([
                'taxId' => '27255820422',
                'name' => null,
                'address' => null,
                'errors' => [$mensaje],
                'raw' => ['errorConstancia' => ['error' => $mensaje]],
            ]);
    });

    $response = (new ClienteController)->consultarCuit(
        Request::create('/clientes/consultar-cuit', 'POST', [
            'cuit' => '27255820422',
        ]),
        $padron
    );

    expect($response->getStatusCode())->toBe(200);
    expect($response->getData(true))->toBe([
        'data' => [
            'taxId' => '27255820422',
            'name' => null,
            'personType' => null,
            'address' => null,
            'condition' => null,
            'taxes' => [],
            'activities' => [],
            'errors' => [$mensaje],
        ],
    ]);
});

it('devuelve 502 cuando ARCA rechaza la autenticación', function () {
    $error = new ArcaSoapFaultException('Servicio no autorizado', 'soap:Server');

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
    expect($response->getData(true))->toBe([
        'message' => 'No se pudo consultar el Padrón de ARCA.',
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
