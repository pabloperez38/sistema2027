<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CajaMovimiento;
use App\Models\Compra;
use App\Models\Gasto;
use App\Models\Sucursal;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class InformeFinancieroController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'sucursal_id' => ['nullable', 'string'],
        ]);

        $desde = $validated['desde'] ?? now()->startOfMonth()->toDateString();
        $hasta = $validated['hasta'] ?? now()->toDateString();
        $sucursalSeleccionada = $validated['sucursal_id'] ?? (string) session('sucursal_activa');

        if ($sucursalSeleccionada !== 'todas' && ! ctype_digit($sucursalSeleccionada)) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'La sucursal seleccionada no es válida.',
            ]);
        }

        if ($sucursalSeleccionada === 'todas') {
            $sucursalId = null;
            $sucursalNombre = 'Todas las sucursales';
        } else {
            $sucursal = Sucursal::findOrFail((int) $sucursalSeleccionada);
            $sucursalId = $sucursal->id;
            $sucursalNombre = $sucursal->nombre;
        }

        $sucursales = Sucursal::orderBy('nombre')->get();

        // El flujo de dinero se obtiene exclusivamente de caja_movimientos.
        // No se vuelven a sumar pagos de ventas, compras o gastos.
        $movimientos = CajaMovimiento::query()
            ->with('apertura.caja.sucursal')
            ->whereBetween('created_at', [
                Carbon::parse($desde)->startOfDay(),
                Carbon::parse($hasta)->endOfDay(),
            ])
            ->when($sucursalId, fn ($query) => $query->whereHas(
                'apertura.caja',
                fn ($caja) => $caja->where('sucursal_id', $sucursalId)
            ))
            ->get();

        $ingresos = (float) $movimientos->where('tipo', 'ingreso')->sum('monto');
        $egresos = (float) $movimientos->where('tipo', 'egreso')->sum('monto');
        $flujoNeto = round($ingresos - $egresos, 2);

        $ingresosPorMedio = $movimientos
            ->where('tipo', 'ingreso')
            ->groupBy(fn ($movimiento) => $movimiento->medio_pago ?: 'sin_especificar')
            ->map(fn ($grupo) => (float) $grupo->sum('monto'));

        $egresosPorMedio = $movimientos
            ->where('tipo', 'egreso')
            ->groupBy(fn ($movimiento) => $movimiento->medio_pago ?: 'sin_especificar')
            ->map(fn ($grupo) => (float) $grupo->sum('monto'));

        // Las ventas se informan por su importe comercial. Su saldo se calcula
        // restando pagos asociados, pero los pagos no se agregan al flujo de caja.
        $ventas = Venta::query()
            ->with('pagos')
            ->where('estado', 'confirmada')
            ->whereBetween('fecha', [
                Carbon::parse($desde)->startOfDay(),
                Carbon::parse($hasta)->endOfDay(),
            ])
            ->when($sucursalId, fn ($query) => $query->where('sucursal_id', $sucursalId))
            ->get();

        $totalVentas = (float) $ventas->sum('total');
        $totalCobradoVentas = (float) $ventas->sum(fn ($venta) => $venta->pagos->sum('monto'));
        $saldoVentas = max(0, round($totalVentas - $totalCobradoVentas, 2));

        // Solo participan compras nuevas con gestión de pagos habilitada.
        $compras = Compra::query()
            ->with(['pagos', 'aplicacionesCredito'])
            ->where('gestionar_pagos', true)
            ->where('estado', true)
            ->whereBetween('fecha', [$desde, $hasta])
            ->when($sucursalId, fn ($query) => $query->where('sucursal_id', $sucursalId))
            ->get();

        $totalCompras = (float) $compras->sum('total');
        $totalPagadoCompras = (float) $compras->sum(fn ($compra) => $compra->pagos->sum('monto'));
        $creditosAplicados = (float) $compras->sum(fn ($compra) => $compra->aplicacionesCredito->sum('monto'));
        $saldoCompras = max(0, round($totalCompras - $totalPagadoCompras - $creditosAplicados, 2));

        $gastos = Gasto::query()
            ->with('pagos')
            ->where('estado', '!=', 'anulado')
            ->whereBetween('fecha', [$desde, $hasta])
            ->when($sucursalId, fn ($query) => $query->where('sucursal_id', $sucursalId))
            ->get();

        $totalGastos = (float) $gastos->sum('importe_total');
        $totalPagadoGastos = (float) $gastos->sum(fn ($gasto) => $gasto->pagos->sum('monto'));
        $saldoGastos = max(0, round($totalGastos - $totalPagadoGastos, 2));

        return view('tenant.informes.financieros', compact(
            'desde',
            'hasta',
            'sucursalSeleccionada',
            'sucursalNombre',
            'sucursales',
            'ingresos',
            'egresos',
            'flujoNeto',
            'ingresosPorMedio',
            'egresosPorMedio',
            'totalVentas',
            'totalCobradoVentas',
            'saldoVentas',
            'totalCompras',
            'totalPagadoCompras',
            'creditosAplicados',
            'saldoCompras',
            'totalGastos',
            'totalPagadoGastos',
            'saldoGastos',
            'movimientos',
            'ventas',
            'compras',
            'gastos'
        ));
    }
}
