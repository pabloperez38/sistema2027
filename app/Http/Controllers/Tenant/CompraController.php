<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraController extends Controller
{
    public function index()
    {
        $compras = Compra::with(['proveedor', 'detalles', 'sucursal'])
            ->orderBy('fecha', 'desc')
            ->paginate(10);

        return view('tenant.compras.index', compact('compras'));
    }

    public function create()
    {
        $proveedores = Proveedor::orderBy('nombre')->get();

        $sucursalActiva = Sucursal::find(session('sucursal_activa'));

        $productos = Producto::where('estado', true)
            ->orderBy('nombre')
            ->get();

        $ajuste = Ajuste::first();

        return view('tenant.compras.create', compact(
            'proveedores',
            'productos',
            'ajuste',
            'sucursalActiva'
        ));
    }

    public function store(Request $request)
    {
        $sucursalId = session('sucursal_activa');

        $sucursal = Sucursal::where('id', $sucursalId)
            ->where('activa', true)
            ->first();

        if (!$sucursal) {
            return redirect()
                ->back()
                ->with('error', 'No hay una sucursal activa válida seleccionada.');
        }

        $validated = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'fecha' => 'required|date',
            'tipo_comprobante' => 'nullable|string|max:100',
            'numero_comprobante' => 'nullable|string|max:100',
            'descuento' => 'nullable|numeric|min:0',
            'impuestos' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',

            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => [
                'required',
                'exists:productos,id',
                function ($attribute, $value, $fail) {
                    $producto = Producto::find($value);

                    if ($producto && !$producto->estado) {
                        $fail('No se pueden agregar productos inactivos a una compra.');
                    }
                },
            ],
            'detalles.*.cantidad' => 'required|integer|min:1',
            'detalles.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $sucursal) {

            $subtotal = 0;

            foreach ($validated['detalles'] as $detalle) {
                $subtotal += $detalle['cantidad'] * $detalle['precio_unitario'];
            }

            $descuento = $validated['descuento'] ?? 0;
            $impuestos = $validated['impuestos'] ?? 0;

            $total = $subtotal - $descuento + $impuestos;

            if ($total < 0) {
                throw ValidationException::withMessages([
                    'descuento' => 'El descuento no puede superar el importe de la compra.',
                ]);
            }

            $compra = Compra::create([
                'proveedor_id' => $validated['proveedor_id'],
                'sucursal_id' => $sucursal->id,
                'fecha' => $validated['fecha'],
                'tipo_comprobante' => $validated['tipo_comprobante'] ?? null,
                'numero_comprobante' => $validated['numero_comprobante'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'impuestos' => $impuestos,
                'total' => $total,
                'observaciones' => $validated['observaciones'] ?? null,
                'estado' => true,
            ]);

            foreach ($validated['detalles'] as $detalle) {

                $producto = Producto::whereKey($detalle['producto_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $cantidad = (int) $detalle['cantidad'];
                $precio = $detalle['precio_unitario'];

                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $cantidad * $precio,
                ]);

                DB::table('sucursal_producto')->insertOrIgnore([
                    'sucursal_id' => $sucursal->id,
                    'producto_id' => $producto->id,
                    'stock' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('sucursal_producto')
                    ->where('sucursal_id', $sucursal->id)
                    ->where('producto_id', $producto->id)
                    ->increment('stock', $cantidad);
            }
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Compra registrada correctamente.');
    }

    public function show(Compra $compra)
    {
        $compra->load(['proveedor', 'detalles.producto', 'sucursal']);

        return view('tenant.compras.show', compact('compra'));
    }

    public function edit(Compra $compra)
    {
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'No se puede editar una compra anulada.');
        }

        $compra->load('detalles');

        $proveedores = Proveedor::orderBy('nombre')->get();

        $idsProductos = $compra->detalles->pluck('producto_id');

        $sucursalActiva = Sucursal::find(session('sucursal_activa'));

        $productos = Producto::where('estado', true)
            ->orWhereIn('id', $idsProductos)
            ->orderBy('nombre')
            ->get();

        $ajuste = Ajuste::first();

        return view('tenant.compras.edit', compact(
            'compra',
            'proveedores',
            'productos',
            'ajuste',
            'sucursalActiva'
        ));
    }

    public function update(Request $request, Compra $compra)
    {
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'No se puede editar una compra anulada.');
        }

        $productosAnteriores = $compra->detalles()
            ->pluck('producto_id')
            ->unique()
            ->toArray();

        $validated = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'fecha' => 'required|date',
            'tipo_comprobante' => 'nullable|string|max:100',
            'numero_comprobante' => 'nullable|string|max:100',
            'descuento' => 'nullable|numeric|min:0',
            'impuestos' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',
            'detalles' => 'required|array|min:1',

            'detalles.*.producto_id' => [
                'required',
                'exists:productos,id',
                function ($attribute, $value, $fail) use ($productosAnteriores) {
                    if (in_array($value, $productosAnteriores)) {
                        return;
                    }

                    $producto = Producto::find($value);

                    if ($producto && !$producto->estado) {
                        $fail('No se pueden agregar productos inactivos nuevos a una compra.');
                    }
                },
            ],

            'detalles.*.cantidad' => 'required|integer|min:1',
            'detalles.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $compra) {

            $compra = Compra::whereKey($compra->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$compra->estado) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra ya se encuentra anulada.',
                ]);
            }

            $sucursalId = $compra->sucursal_id;

            if (!$sucursalId || !Sucursal::whereKey($sucursalId)->exists()) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra no tiene una sucursal válida asignada.',
                ]);
            }

            $cantidadesAnteriores = $compra->detalles()
                ->selectRaw('producto_id, SUM(cantidad) as cantidad')
                ->groupBy('producto_id')
                ->pluck('cantidad', 'producto_id')
                ->toArray();

            $cantidadesNuevas = [];
            $subtotal = 0;

            foreach ($validated['detalles'] as $detalle) {
                $productoId = $detalle['producto_id'];
                $cantidad = (int) $detalle['cantidad'];
                $precio = (float) $detalle['precio_unitario'];

                $cantidadesNuevas[$productoId] =
                    ($cantidadesNuevas[$productoId] ?? 0) + $cantidad;

                $subtotal += $cantidad * $precio;
            }

            $descuento = $validated['descuento'] ?? 0;
            $impuestos = $validated['impuestos'] ?? 0;
            $total = $subtotal - $descuento + $impuestos;

            if ($total < 0) {
                throw ValidationException::withMessages([
                    'descuento' => 'El descuento no puede superar el importe de la compra.',
                ]);
            }

            $idsProductos = collect(array_keys($cantidadesAnteriores))
                ->merge(array_keys($cantidadesNuevas))
                ->unique()
                ->sort()
                ->values();

            $productos = Producto::whereIn('id', $idsProductos)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($idsProductos as $productoId) {

                $producto = $productos->get($productoId);

                if (!$producto) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Uno de los productos seleccionados ya no existe.',
                    ]);
                }

                $cantidadAnterior = (int) ($cantidadesAnteriores[$productoId] ?? 0);
                $cantidadNueva = (int) ($cantidadesNuevas[$productoId] ?? 0);

                $diferencia = $cantidadNueva - $cantidadAnterior;

                DB::table('sucursal_producto')->insertOrIgnore([
                    'sucursal_id' => $sucursalId,
                    'producto_id' => $productoId,
                    'stock' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stockActual = (int) DB::table('sucursal_producto')
                    ->where('sucursal_id', $sucursalId)
                    ->where('producto_id', $productoId)
                    ->lockForUpdate()
                    ->value('stock');

                $nuevoStock = $stockActual + $diferencia;

                if ($nuevoStock < 0) {
                    throw ValidationException::withMessages([
                        'detalles' => "No hay stock suficiente de {$producto->nombre} para modificar esta compra.",
                    ]);
                }

                if ($diferencia !== 0) {
                    DB::table('sucursal_producto')
                        ->where('sucursal_id', $sucursalId)
                        ->where('producto_id', $productoId)
                        ->update(['stock' => $nuevoStock]);
                }
            }

            $compra->update([
                'proveedor_id' => $validated['proveedor_id'],
                'fecha' => $validated['fecha'],
                'tipo_comprobante' => $validated['tipo_comprobante'] ?? null,
                'numero_comprobante' => $validated['numero_comprobante'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'impuestos' => $impuestos,
                'total' => $total,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $compra->detalles()->delete();

            foreach ($validated['detalles'] as $detalle) {

                $cantidad = (int) $detalle['cantidad'];
                $precio = (float) $detalle['precio_unitario'];

                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $detalle['producto_id'],
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $cantidad * $precio,
                ]);
            }
        });

        return redirect()
            ->route('compras.show', $compra->id)
            ->with('success', 'Compra actualizada correctamente.');
    }

    public function destroy(Compra $compra)
    {
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'La compra ya se encuentra anulada.');
        }

        DB::transaction(function () use ($compra) {

            $compra = Compra::whereKey($compra->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$compra->estado) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra ya se encuentra anulada.',
                ]);
            }

            $compra->load('detalles');

            foreach ($compra->detalles as $detalle) {

                $producto = Producto::whereKey($detalle->producto_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $filaStock = DB::table('sucursal_producto')
                    ->where('sucursal_id', $compra->sucursal_id)
                    ->where('producto_id', $producto->id)
                    ->lockForUpdate()
                    ->first();

                if (!$filaStock || $filaStock->stock < $detalle->cantidad) {
                    throw ValidationException::withMessages([
                        'stock' => "No hay stock suficiente de {$producto->nombre} en la sucursal para anular esta compra.",
                    ]);
                }

                DB::table('sucursal_producto')
                    ->where('sucursal_id', $compra->sucursal_id)
                    ->where('producto_id', $producto->id)
                    ->decrement('stock', $detalle->cantidad);
            }

            $compra->update([
                'estado' => false,
            ]);
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Compra anulada correctamente y stock actualizado.');
    }
}
