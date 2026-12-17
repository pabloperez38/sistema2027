<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compras = Compra::with(['proveedor', 'detalles'])
            ->orderBy('fecha', 'desc')
            ->paginate(10);

        return view('tenant.compras.index', compact('compras'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $proveedores = Proveedor::orderBy('nombre')
            ->get();

        $productos = Producto::where('estado', true)
            ->orderBy('nombre')
            ->get();

        $ajuste = Ajuste::first();

        return view('tenant.compras.create', compact(
            'proveedores',
            'productos',
            'ajuste'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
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

        DB::transaction(function () use ($validated) {

            $subtotal = 0;

            foreach ($validated['detalles'] as $detalle) {
                $subtotal +=
                    $detalle['cantidad'] * $detalle['precio_unitario'];
            }

            $descuento = $validated['descuento'] ?? 0;
            $impuestos = $validated['impuestos'] ?? 0;

            $total = $subtotal - $descuento + $impuestos;

            if ($total < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'descuento' => 'El descuento no puede superar el importe de la compra.',
                ]);
            }

            $compra = Compra::create([
                'proveedor_id' => $validated['proveedor_id'],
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

                $cantidad = $detalle['cantidad'];
                $precio = $detalle['precio_unitario'];

                $subtotalDetalle = $cantidad * $precio;

                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotalDetalle,
                ]);

                $producto->increment('stock', $cantidad);
            }
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Compra registrada correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Compra $compra)
    {
        $compra->load(['proveedor', 'detalles.producto']);

        return view('tenant.compras.show', compact('compra'));
    }


    public function edit(Compra $compra)
    {
        // No permitir editar compras anuladas.
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'No se puede editar una compra anulada.');
        }

        $compra->load('detalles');

        $proveedores = Proveedor::orderBy('nombre')->get();

        // Incluimos productos activos y también los que ya están
        // en la compra, aunque actualmente estén inactivos.
        $idsProductos = $compra->detalles->pluck('producto_id');

        $productos = Producto::where('estado', true)
            ->orWhereIn('id', $idsProductos)
            ->orderBy('nombre')
            ->get();

        $ajuste = Ajuste::first();

        return view('tenant.compras.edit', compact(
            'compra',
            'proveedores',
            'productos',
            'ajuste'
        ));
    }

    public function update(Request $request, Compra $compra)
    {
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'No se puede editar una compra anulada.');
        }

        // Obtener los productos que ya pertenecen a esta compra.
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

                    // Si el producto ya pertenecía a la compra,
                    // permitimos conservarlo aunque esté inactivo.
                    if (in_array($value, $productosAnteriores)) {
                        return;
                    }

                    // Si es un producto nuevo, debe estar activo.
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

            // Cantidades originales agrupadas por producto.
            $cantidadesAnteriores = $compra->detalles()
                ->selectRaw('producto_id, SUM(cantidad) as cantidad')
                ->groupBy('producto_id')
                ->pluck('cantidad', 'producto_id')
                ->toArray();

            // Cantidades nuevas agrupadas por producto.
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
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'descuento' => 'El descuento no puede superar el importe de la compra.',
                ]);
            }

            // Bloquear los productos involucrados para evitar
            // modificaciones simultáneas del stock.
            $idsProductos = collect(array_keys($cantidadesAnteriores))
                ->merge(array_keys($cantidadesNuevas))
                ->unique()
                ->sort()
                ->values();

            $productosBloqueados = Producto::whereIn('id', $idsProductos)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Ajustar solamente la diferencia entre cantidades.
            foreach ($idsProductos as $productoId) {

                $producto = $productosBloqueados->get($productoId);

                if (!$producto) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'detalles' => 'Uno de los productos seleccionados ya no existe.',
                    ]);
                }

                $cantidadAnterior = (int) ($cantidadesAnteriores[$productoId] ?? 0);
                $cantidadNueva = (int) ($cantidadesNuevas[$productoId] ?? 0);

                $diferencia = $cantidadNueva - $cantidadAnterior;

                $nuevoStock = (int) $producto->stock + $diferencia;

                if ($nuevoStock < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'detalles' => "No hay stock suficiente de {$producto->nombre} para reducir esta compra.",
                    ]);
                }

                if ($diferencia > 0) {
                    $producto->increment('stock', $diferencia);
                } elseif ($diferencia < 0) {
                    $producto->decrement('stock', abs($diferencia));
                }
            }

            // Actualizar los datos generales.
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

            // Reemplazar los detalles anteriores por los nuevos.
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


    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Compra $compra)
    {
        // Si ya está anulada, no hacemos nada
        if (!$compra->estado) {
            return redirect()->route('compras.index')
                ->with('error', 'La compra ya se encuentra anulada.');
        }

        DB::transaction(function () use ($compra) {

            // Cargar los detalles de la compra
            $compra->load('detalles');

            foreach ($compra->detalles as $detalle) {

                $producto = Producto::whereKey($detalle->producto_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Comprobar que exista stock suficiente
                if ($producto->stock < $detalle->cantidad) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'stock' => "No hay stock suficiente del producto {$producto->nombre} para anular esta compra."
                    ]);
                }

                // Descontar del stock las unidades compradas
                $producto->decrement('stock', $detalle->cantidad);
            }

            // Marcar la compra como anulada
            $compra->update([
                'estado' => false
            ]);
        });

        return redirect()->route('compras.index')
            ->with('success', 'Compra anulada correctamente y stock actualizado.');
    }
}
