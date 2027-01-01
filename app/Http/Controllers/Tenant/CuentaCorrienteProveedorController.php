<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Proveedor;
use Illuminate\Http\Request;

class CuentaCorrienteProveedorController extends Controller
{
    public function index(Request $request, Proveedor $proveedor)
    {
        $compras = Compra::with('pagos')
            ->where('proveedor_id', $proveedor->id)
            ->where('gestionar_pagos', true)
            ->where('estado', true)
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $totalComprado = (float) $compras->sum('total');
        $totalPagado = (float) $compras->sum(fn ($compra) => $compra->pagos->sum('monto'));
        $saldoPendiente = max(0, round($totalComprado - $totalPagado, 2));

        return view('tenant.proveedores.cuenta-corriente', compact(
            'proveedor', 'compras', 'totalComprado', 'totalPagado', 'saldoPendiente'
        ));
    }
}
