<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Services\MovimientoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompraDetalleController extends Controller
{
    public function store(Request $request, Compra $compra)
    {
        $movimientosStock = app(MovimientoStockService::class);
        $validated = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
            'precio_unitario' => 'required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0',
        ]);

        if (!$compra->estado) {
            return back()->with('error', 'La compra está anulada.');
        }

        DB::transaction(function () use ($validated, $compra, $movimientosStock) {

            $cantidad = $validated['cantidad'];
            $precio = $validated['precio_unitario'];
            $descuento = $validated['descuento'] ?? 0;

            $subtotal = ($cantidad * $precio) - $descuento;

            $compra->detalles()->create([
                'producto_id' => $validated['producto_id'],
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'descuento' => $descuento,
                'subtotal' => $subtotal,
            ]);

            $movimientosStock->aplicar(
                (int) $validated['producto_id'],
                (int) $compra->sucursal_id,
                (int) $cantidad,
                'compra',
                $compra,
                "Ingreso por agregado de detalle a la compra #{$compra->id}."
            );

            $this->actualizarTotal($compra);
        });

        return back()->with('success', 'Producto agregado correctamente.');
    }

    public function update(Request $request, Compra $compra, CompraDetalle $detalle)
    {
        $movimientosStock = app(MovimientoStockService::class);
        $validated = $request->validate([
            'cantidad' => 'required|integer|min:1',
            'precio_unitario' => 'required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0',
        ]);

        if (!$compra->estado) {
            return back()->with('error', 'La compra está anulada.');
        }

        $detalle = $compra->detalles()->findOrFail($detalle->id);

        DB::transaction(function () use ($validated, $compra, $detalle, $movimientosStock) {

            $cantidad = $validated['cantidad'];
            $precio = $validated['precio_unitario'];
            $descuento = $validated['descuento'] ?? 0;

            $subtotal = ($cantidad * $precio) - $descuento;
            $diferencia = (int) $cantidad - (int) $detalle->cantidad;

            if ($diferencia !== 0) {
                $movimientosStock->aplicar(
                    (int) $detalle->producto_id,
                    (int) $compra->sucursal_id,
                    $diferencia,
                    'correccion_compra',
                    $compra,
                    "Cambio de cantidad en un detalle de la compra #{$compra->id}."
                );
            }

            $detalle->update([
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'descuento' => $descuento,
                'subtotal' => $subtotal,
            ]);

            $this->actualizarTotal($compra);
        });

        return back()->with('success', 'Detalle actualizado correctamente.');
    }

    public function destroy(Compra $compra, CompraDetalle $detalle)
    {
        $movimientosStock = app(MovimientoStockService::class);
        if (!$compra->estado) {
            return back()->with('error', 'La compra está anulada.');
        }

        $detalle = $compra->detalles()->findOrFail($detalle->id);

        DB::transaction(function () use ($compra, $detalle, $movimientosStock) {

            $movimientosStock->aplicar(
                (int) $detalle->producto_id,
                (int) $compra->sucursal_id,
                -((int) $detalle->cantidad),
                'correccion_compra',
                $compra,
                "Salida por eliminación de detalle de la compra #{$compra->id}."
            );

            $detalle->delete();

            $this->actualizarTotal($compra);
        });

        return back()->with('success', 'Detalle eliminado correctamente.');
    }

    private function actualizarTotal(Compra $compra)
    {
        $subtotal = $compra->detalles()->sum('subtotal');

        $compra->update([
            'subtotal' => $subtotal,
            'total' => $subtotal - $compra->descuento + $compra->impuestos,
        ]);
    }
}
