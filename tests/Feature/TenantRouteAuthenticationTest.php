<?php

use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

test('tenant business routes redirect guests to login', function (string $method, string $uri) {
    $this->withoutMiddleware([
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
    ]);

    $this->call($method, $uri)->assertRedirect('/login');
})->with([
    'purchases index' => ['GET', '/compras'],
    'purchase details' => ['POST', '/compras/1/detalles'],
    'cash register' => ['GET', '/caja'],
    'sales index' => ['GET', '/ventas'],
]);
