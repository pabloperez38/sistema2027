<?php

use App\Services\Arca\ComprobanteFiscalDestinatario;
use RuntimeException;

beforeEach(function () {
    $this->destinatario = new ComprobanteFiscalDestinatario();
});

it('permite Consumidor Final sin documento por debajo del umbral', function () {
    expect($this->destinatario->preparar('', '', 999_999_999))
        ->toBe(['condition' => 'consumidor_final']);
});

it('exige identificar al Consumidor Final desde los diez millones inclusive', function () {
    expect(fn () => $this->destinatario->preparar('', '', 1_000_000_000))
        ->toThrow(RuntimeException::class, 'ARCA exige identificar');
});

it('acepta DNI válido desde el umbral de identificación', function () {
    expect($this->destinatario->preparar('DNI', '12345678', 1_000_000_000))
        ->toBe(['condition' => 'consumidor_final', 'dni' => '12345678']);
});

it('acepta CUIT válido como identificación del Consumidor Final', function () {
    expect($this->destinatario->preparar('CUIT', '20123456789', 1_000_000_000))
        ->toBe(['condition' => 'consumidor_final', 'cuit' => '20123456789']);
});

it('rechaza documentos con formato inválido o no soportados por el SDK', function () {
    expect(fn () => $this->destinatario->preparar('DNI', '123', 500_000))
        ->toThrow(RuntimeException::class, 'DNI del cliente');

    expect(fn () => $this->destinatario->preparar('CUIL', '20123456789', 500_000))
        ->toThrow(RuntimeException::class, 'debe ser DNI o CUIT');
});
