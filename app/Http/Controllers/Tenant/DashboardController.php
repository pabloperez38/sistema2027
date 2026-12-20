<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Sucursal;

class DashboardController extends Controller
{
    public function index()
    {
        // Tenant actual y plan contratado
        $tenant = tenant();
        $tenant->load('plan');

        // Recursos utilizados por la tienda
        $totalProductos = Producto::count();
        $totalCategorias = Categoria::count();
        $totalSucursales = Sucursal::count();

        // Límites del plan
        $limiteProductos = $tenant->plan?->limite_productos;
        $limiteCategorias = $tenant->plan?->limite_categorias;
        $limiteSucursales = $tenant->plan?->limite_sucursales;

        // Porcentajes de utilización
        $porcentajeProductos = $limiteProductos !== null && $limiteProductos > 0
            ? min(100, round(($totalProductos / $limiteProductos) * 100))
            : 0;

        $porcentajeCategorias = $limiteCategorias !== null && $limiteCategorias > 0
            ? min(100, round(($totalCategorias / $limiteCategorias) * 100))
            : 0;

        $porcentajeSucursales = $limiteSucursales !== null && $limiteSucursales > 0
            ? min(100, round(($totalSucursales / $limiteSucursales) * 100))
            : 0;

        return view('tenant.dashboard', compact(
            'tenant',
            'totalProductos',
            'totalCategorias',
            'totalSucursales',
            'limiteProductos',
            'limiteCategorias',
            'limiteSucursales',
            'porcentajeProductos',
            'porcentajeCategorias',
            'porcentajeSucursales'
        ));
    }
}
