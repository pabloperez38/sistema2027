<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Services\MovimientoStockService;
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
        $movimientosStock = app(MovimientoStockService::class);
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

        DB::transaction(function () use ($validated, $sucursal, $movimientosStock) {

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
                'gestionar_pagos' => true,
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

                $movimientosStock->aplicar(
                    $producto->id,
                    $sucursal->id,
                    $cantidad,
                    'compra',
                    $compra,
                    "Ingreso por compra #{$compra->id}."
                );
            }
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Compra registrada correctamente.');
    }

    public function show(Compra $compra)
    {
        $compra->load(['proveedor', 'detalles.producto', 'sucursal', 'pagos.apertura.caja']);

        $caja = Caja::where('sucursal_id', $compra->sucursal_id)->where('nombre', 'Caja principal')->first();
        $apertura = $caja?->aperturas()->whereNull('fecha_cierre')->latest('id')->first();

        return view('tenant.compras.show', compact('compra', 'apertura'));
    }

    public function edit(Compra $compra)
    {
        if ($compra->pagos()->exists()) {
            return redirect()->route('compras.show', $compra)->with('error', 'No se puede editar una compra que ya tiene pagos registrados.');
        }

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
        $movimientosStock = app(MovimientoStockService::class);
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

        DB::transaction(function () use ($validated, $compra, $movimientosStock) {

            $compra = Compra::whereKey($compra->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$compra->estado) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra ya se encuentra anulada.',
                ]);
            }

            if ($compra->pagos()->exists()) {
                throw ValidationException::withMessages(['compra' => 'No se puede editar una compra que ya tiene pagos registrados.']);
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

                if ($diferencia !== 0) {
                    $movimientosStock->aplicar(
                        (int) $productoId,
                        (int) $sucursalId,
                        $diferencia,
                        'correccion_compra',
                        $compra,
                        "Diferencia de cantidades al editar la compra #{$compra->id}."
                    );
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

    public function pagar(Request $request, Compra $compra)
    {
        abort_unless((int) $compra->sucursal_id === (int) session('sucursal_activa'), 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'medio_pago' => ['required', 'in:efectivo,transferencia,tarjeta'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($compra, $validated) {
            $compra = Compra::whereKey($compra->id)->lockForUpdate()->firstOrFail();

            if (!$compra->estado || !$compra->gestionar_pagos) {
                throw ValidationException::withMessages(['compra' => 'Esta compra no admite pagos.']);
            }

            $caja = Caja::where('sucursal_id', $compra->sucursal_id)
                ->where('nombre', 'Caja principal')
                ->lockForUpdate()
                ->first();
            $apertura = $caja?->aperturas()->whereNull('fecha_cierre')->lockForUpdate()->latest('id')->first();

            if (!$apertura) {
                throw ValidationException::withMessages(['caja' => 'Para registrar un pago debe haber una caja abierta en esta sucursal.']);
            }

            $pagado = (float) $compra->pagos()->sum('monto');
            $saldo = round((float) $compra->total - $pagado, 2);
            $monto = round((float) $validated['monto'], 2);

            if ($monto > $saldo) {
                throw ValidationException::withMessages(['monto' => 'El pago no puede superar el saldo pendiente de     {
        $movimientosStock = app(MovimientoStockService::class);
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'La compra ya se encuentra anulada.');
        }

        DB::transaction(function () use ($compra, $movimientosStock) {

            $compra = Compra::whereKey($compra->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$compra->estado) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra ya se encuentra anulada.',
                ]);
            }

            if ($compra->pagos()->exists()) {
                throw ValidationException::withMessages(['compra' => 'No se puede anular una compra que ya tiene pagos registrados. Primero debe resolverse su devolución o compensación.']);
            }

            $compra->load('detalles');

            foreach ($compra->detalles as $detalle) {

                $producto = Producto::whereKey($detalle->producto_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $movimientosStock->aplicar(
                    $producto->id,
                    $compra->sucursal_id,
                    -((int) $detalle->cantidad),
                    'anulacion_compra',
                    $compra,
                    "Salida por anulación de compra #{$compra->id}."
                );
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
.number_format($saldo, 2, ',', '.').'.']);
            }

            $pago = $compra->pagos()->create([
                'sucursal_id' => $compra->sucursal_id,
                'caja_apertura_id' => $apertura->id,
                'usuario_id' => auth()->id(),
                'fecha' => $validated['fecha'],
                'medio_pago' => $validated['medio_pago'],
                'monto' => $monto,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $apertura->movimientos()->create([
                'tipo' => 'egreso',
                'concepto' => 'Pago de compra #'.$compra->id,
                'medio_pago' => $validated['medio_pago'],
                'monto' => $monto,
                'referencia_tipo' => 'compra_pago',
                'referencia_id' => $pago->id,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);
        });

        return redirect()->route('compras.show', $compra)->with('success', 'Pago registrado y egreso agregado a caja correctamente.');
    }

    public function destroy(Compra $compra)
    {
        $movimientosStock = app(MovimientoStockService::class);
        if (!$compra->estado) {
            return redirect()
                ->route('compras.index')
                ->with('error', 'La compra ya se encuentra anulada.');
        }

        DB::transaction(function () use ($compra, $movimientosStock) {

            $compra = Compra::whereKey($compra->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$compra->estado) {
                throw ValidationException::withMessages([
                    'compra' => 'La compra ya se encuentra anulada.',
                ]);
            }

            if ($compra->pagos()->exists()) {
                throw ValidationException::withMessages(['compra' => 'No se puede anular una compra que ya tiene pagos registrados. Primero debe resolverse su devolución o compensación.']);
            }

            $compra->load('detalles');

            foreach ($compra->detalles as $detalle) {

                $producto = Producto::whereKey($detalle->producto_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $movimientosStock->aplicar(
                    $producto->id,
                    $compra->sucursal_id,
                    -((int) $detalle->cantidad),
                    'anulacion_compra',
                    $compra,
                    "Salida por anulación de compra #{$compra->id}."
                );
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
