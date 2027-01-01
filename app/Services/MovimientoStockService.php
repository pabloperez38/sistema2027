<?php

namespace App\Services;

use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovimientoStockService
{
    /**
     * Aplica una variación de stock y registra el movimiento en la misma transacción.
     * Un delta positivo representa una entrada y uno negativo una salida.
     */
    public function aplicar(
        int $productoId,
        int $sucursalId,
        int $delta,
        string $tipo,
        ?Model $referencia = null,
        ?string $observaciones = null
    ): MovimientoStock {
        if ($delta === 0) {
            throw ValidationException::withMessages([
                'cantidad' => 'El movimiento debe modificar el stock.',
            ]);
        }

        return DB::transaction(function () use (
            $productoId,
            $sucursalId,
            $delta,
            $tipo,
            $referencia,
            $observaciones
        ) {
            $producto = Producto::whereKey($productoId)
                ->lockForUpdate()
                ->firstOrFail();

            Sucursal::whereKey($sucursalId)
                ->lockForUpdate()
                ->firstOrFail();

            DB::table('sucursal_producto')->insertOrIgnore([
                'sucursal_id' => $sucursalId,
                'producto_id' => $productoId,
                'stock' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $filaStock = DB::table('sucursal_producto')
                ->where('sucursal_id', $sucursalId)
                ->where('producto_id', $productoId)
                ->lockForUpdate()
                ->first();

            if (!$filaStock) {
                throw ValidationException::withMessages([
                    'stock' => 'No se pudo consultar el stock del producto en la sucursal.',
                ]);
            }

            $stockAnterior = (int) $filaStock->stock;
            $stockPosterior = $stockAnterior + $delta;

            if ($stockPosterior < 0) {
                throw ValidationException::withMessages([
                    'stock' => "Stock insuficiente de {$producto->nombre}. Disponible: {$stockAnterior}.",
                ]);
            }

            DB::table('sucursal_producto')
                ->where('sucursal_id', $sucursalId)
                ->where('producto_id', $productoId)
                ->update([
                    'stock' => $stockPosterior,
                    'updated_at' => now(),
                ]);

            return MovimientoStock::create([
                'producto_id' => $productoId,
                'sucursal_id' => $sucursalId,
                'user_id' => auth()->id(),
                'tipo' => $tipo,
                'sentido' => $delta > 0 ? 'entrada' : 'salida',
                'cantidad' => abs($delta),
                'stock_anterior' => $stockAnterior,
                'stock_posterior' => $stockPosterior,
                'referencia_type' => $referencia?->getMorphClass(),
                'referencia_id' => $referencia?->getKey(),
                'observaciones' => $observaciones,
            ]);
        });
    }
}
