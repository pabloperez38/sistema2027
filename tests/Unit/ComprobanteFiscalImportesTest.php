<?php

use App\\Services\\Arca\\ComprobanteFiscalImportes;
use RuntimeException;

beforeEach(function () {
    $this->importes = new ComprobanteFiscalImportes();
});

it('distribuye el descuento proporcionalmente y conserva el total exacto', function () {
    $items = $this->importes->prepararItems(
        [['amount' => 6000], ['amount' => 4000]],
        10000,
        1000,
        0,
        9000
    );

    expect($items)->toBe([['amount' => 5400], ['amount' => 3600]]);
});

it('tolera y concilia una diferencia de redondeo de un centavo', function () {
    $items = $this->importes->prepararItems(
        [['amount' => 5000], ['amount' => 4999]],
        10000,
        0,
        0,
        10000
    );

    expect(array_sum(array_column($items, 'amount')))->toBe(10000);
});

it('rechaza diferencias de subtotal mayores a un centavo', function () {
    expect(fn () => $this->importes->prepararItems(
        [['amount' => 5000], ['amount' => 4998]],
        10000,
        0,
        0,
        10000
    ))->toThrow(RuntimeException::class, 'La suma de los productos no coincide');
});

it('rechaza ventas con impuestos hasta que exista soporte fiscal para ellos', function () {
    expect(fn () => $this->importes->prepararItems(
        [['amount' => 10000]],
        10000,
        0,
        2100,
        12100
    ))->toThrow(RuntimeException::class, 'La venta contiene impuestos');
});

it('rechaza un total que no coincide con subtotal menos descuento', function () {
    expect(fn () => $this->importes->prepararItems(
        [['amount' => 10000]],
        10000,
        1000,
        0,
        9500
    ))->toThrow(RuntimeException::class, 'El total de la venta no coincide');
});

it('rechaza descuentos negativos o superiores al subtotal', function () {
    expect(fn () => $this->importes->prepararItems(
        [['amount' => 10000]],
        10000,
        10001,
        0,
        0
    ))->toThrow(RuntimeException::class, 'Los importes de la venta no son válidos');
});

it('rechaza renglones vacíos o con importes negativos', function () {
    expect(fn () => $this->importes->prepararItems([], 10000, 0, 0, 10000))
        ->toThrow(RuntimeException::class, 'La venta no tiene productos');

    expect(fn () => $this->importes->prepararItems(
        [['amount' => -1]],
        10000,
        0,
        0,
        10000
    ))->toThrow(RuntimeException::class, 'importe de producto inválido');
});
