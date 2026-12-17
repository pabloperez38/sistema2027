<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Categoria;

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

        // Límites del plan
        $limiteProductos = $tenant->plan?->limite_productos;
        $limiteCategorias = $tenant->plan?->limite_categorias;

        // Porcentajes de utilización
        $porcentajeProductos = $limiteProductos !== null && $limiteProductos > 0
            ? min(100, round(($totalProductos / $limiteProductos) * 100))
            : 0;

        $porcentajeCategorias = $limiteCategorias !== null && $limiteCategorias > 0
            ? min(100, round(($totalCategorias / $limiteCategorias) * 100))
            : 0;

        return view('tenant.dashboard', compact(
            'tenant',
            'totalProductos',
            'totalCategorias',
            'limiteProductos',
            'limiteCategorias',
            'porcentajeProductos',
            'porcentajeCategorias'
        ));
    }
}
