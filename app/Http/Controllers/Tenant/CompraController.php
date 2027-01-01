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
        $compras = Compra::with(['proveedor', 'detalles', 'sucursal', 'pagos'])
            ->orderByDesc('id')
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
        $compra->load(['proveedor', 'detalles.producto', 'sucursal', 'pagos.apertura.caja', 'devolucion.apertura.caja', 'aplicacionesCredito.credito']);
        $creditosDisponibles = \App\Models\ProveedorCredito::where('proveedor_id', $compra->proveedor_id)->where('saldo', '>', 0)->orderBy('fecha')->get();

        $caja = Caja::where('sucursal_id', $compra->sucursal_id)->where('nombre', 'Caja principal')->first();
        $apertura = $caja?->aperturas()->whereNull('fecha_cierre')->latest('id')->first();

        return view('tenant.compras.show', compact('compra', 'apertura', 'creditosDisponibles'));
    }

    public function edit(Compra $compra)
    {
        if ($compra->pagos()->exists() || $compra->aplicacionesCredito()->exists()) {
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

            if ($compra->pagos()->exists() || $compra->aplicacionesCredito()->exists()) {
                throw ValidationException::withMessages(['compra' => 'No se puede editar una compra que ya tiene pagos o créditos aplicados.']);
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

            $apertura = $caja?->aperturas()
                ->whereNull('fecha_cierre')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if (!$apertura) {
                throw ValidationException::withMessages([
                    'caja' => 'Para registrar un pago debe haber una caja abierta en esta sucursal.',
                ]);
            }

            $pagado = (float) $compra->pagos()->sum('monto');
            $saldo = round((float) $compra->total - $pagado, 2);
            $monto = round((float) $validated['monto'], 2);

            if ($monto > $saldo) {
                throw ValidationException::withMessages([
                    'monto' => 'El pago no puede superar el saldo pendiente de '
                        . number_format($saldo, 2, ',', '.') . '.',
                ]);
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
                'concepto' => 'Pago de compra #' . $compra->id,
                'medio_pago' => $validated['medio_pago'],
                'monto' => $monto,
                'referencia_tipo' => 'compra_pago',
                'referencia_id' => $pago->id,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);
        });

        return redirect()
            ->route('compras.show', $compra)
            ->with('success', 'Pago registrado y egreso agregado a caja correctamente.');
    }


    /**
     * Anula una compra pagada registrando la devolución en efectivo/transferencia
     * y/o el crédito que el proveedor deja a favor del comercio.
     */
    public function anularConDevolucion(Request $request, Compra $compra)
    {
        abort_unless((int) $compra->sucursal_id === (int) session('sucursal_activa'), 404);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'monto_devuelto' => ['required', 'numeric', 'min:0'],
            'credito_generado' => ['required', 'numeric', 'min:0'],
            'medio_pago' => ['nullable', 'in:efectivo,transferencia,tarjeta'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((float) $validated['monto_devuelto'] > 0 && empty($validated['medio_pago'])) {
            throw ValidationException::withMessages(['medio_pago' => 'Indicá el medio por el que el proveedor devuelve el dinero.']);
        }

        DB::transaction(function () use ($compra, $validated) {
            $compra = Compra::whereKey($compra->id)->lockForUpdate()->firstOrFail();

            if (!$compra->estado || !$compra->gestionar_pagos) {
                throw ValidationException::withMessages(['compra' => 'La compra no admite esta operación.']);
            }

            if ($compra->devolucion()->exists()) {
                throw ValidationException::withMessages(['compra' => 'La devolución de esta compra ya fue registrada.']);
            }

            if ($compra->aplicacionesCredito()->exists()) {
                throw ValidationException::withMessages(['compra' => 'No se puede anular una compra que ya tiene créditos de proveedor aplicados.']);
            }

            $totalPagado = round((float) $compra->pagos()->sum('monto'), 2);
            $montoDevuelto = round((float) $validated['monto_devuelto'], 2);
            $credito = round((float) $validated['credito_generado'], 2);

            if ($totalPagado <= 0 || round($montoDevuelto + $credito, 2) !== $totalPagado) {
                throw ValidationException::withMessages([
                    'monto_devuelto' => 'La devolución y el crédito deben sumar exactamente el total pagado: $ ' . number_format($totalPagado, 2, ',', '.') . '.',
                ]);
            }

            $apertura = null;
            if ($montoDevuelto > 0) {
                $caja = Caja::where('sucursal_id', $compra->sucursal_id)
                    ->where('nombre', 'Caja principal')
                    ->lockForUpdate()
                    ->first();

                $apertura = $caja?->aperturas()
                    ->whereNull('fecha_cierre')
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                if (!$apertura) {
                    throw ValidationException::withMessages([
                        'caja' => 'Para registrar una devolución de dinero debe haber una caja abierta en la sucursal de la compra.',
                    ]);
                }
            }

            $devolucion = \App\Models\CompraDevolucion::create([
                'compra_id' => $compra->id,
                'sucursal_id' => $compra->sucursal_id,
                'usuario_id' => auth()->id(),
                'caja_apertura_id' => $apertura?->id,
                'fecha' => $validated['fecha'],
                'medio_pago' => $montoDevuelto > 0 ? $validated['medio_pago'] : null,
                'monto_devuelto' => $montoDevuelto,
                'credito_generado' => $credito,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            if ($montoDevuelto > 0) {
                $apertura->movimientos()->create([
                    'tipo' => 'ingreso',
                    'concepto' => 'Devolución del proveedor por compra #' . $compra->id,
                    'medio_pago' => $validated['medio_pago'],
                    'monto' => $montoDevuelto,
                    'referencia_tipo' => 'compra_devolucion',
                    'referencia_id' => $devolucion->id,
                    'observaciones' => $validated['observaciones'] ?? null,
                ]);
            }

            if ($credito > 0) {
                \App\Models\ProveedorCredito::create([
                    'proveedor_id' => $compra->proveedor_id,
                    'compra_id' => $compra->id,
                    'compra_devolucion_id' => $devolucion->id,
                    'usuario_id' => auth()->id(),
                    'fecha' => $validated['fecha'],
                    'monto' => $credito,
                    'saldo' => $credito,
                    'observaciones' => $validated['observaciones'] ?? 'Crédito generado por anulación de compra #' . $compra->id,
                ]);
            }

            $movimientosStock = app(MovimientoStockService::class);
            $compra->load('detalles');
            foreach ($compra->detalles as $detalle) {
                $producto = Producto::whereKey($detalle->producto_id)->lockForUpdate()->firstOrFail();
                $movimientosStock->aplicar(
                    $producto->id,
                    $compra->sucursal_id,
                    -((int) $detalle->cantidad),
                    'anulacion_compra',
                    $compra,
                    "Salida por anulación de compra #{$compra->id}."
                );
            }

            $compra->update(['estado' => false]);
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Compra anulada. Se registraron la devolución y/o el crédito del proveedor y se revirtió el stock.');
    }

    /**
     * Aplica crédito disponible del proveedor a una compra pendiente.
     * Es una compensación contable: no genera movimientos de caja.
     */
    public function aplicarCredito(Request $request, Compra $compra)
    {
        abort_unless((int) $compra->sucursal_id === (int) session('sucursal_activa'), 404);

        $validated = $request->validate([
            'proveedor_credito_id' => ['required', 'integer', 'exists:proveedor_creditos,id'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'fecha' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($compra, $validated) {
            $compra = Compra::whereKey($compra->id)->lockForUpdate()->firstOrFail();
            $credito = \App\Models\ProveedorCredito::whereKey($validated['proveedor_credito_id'])->lockForUpdate()->firstOrFail();

            if (!$compra->estado || !$compra->gestionar_pagos || (int) $compra->proveedor_id !== (int) $credito->proveedor_id) {
                throw ValidationException::withMessages(['compra' => 'El crédito debe pertenecer al mismo proveedor y la compra debe estar vigente.']);
            }

            $monto = round((float) $validated['monto'], 2);
            $saldoCompra = $compra->saldo_pendiente;
            $saldoCredito = round((float) $credito->saldo, 2);

            if ($monto > $saldoCompra || $monto > $saldoCredito) {
                throw ValidationException::withMessages([
                    'monto' => 'El importe supera el saldo pendiente de la compra o el crédito disponible.',
                ]);
            }

            $credito->aplicaciones()->create([
                'compra_id' => $compra->id,
                'usuario_id' => auth()->id(),
                'fecha' => $validated['fecha'],
                'monto' => $monto,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $credito->decrement('saldo', $monto);
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Crédito aplicado correctamente. No se generó ningún movimiento de caja.');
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
                throw ValidationException::withMessages([
                    'compra' => 'Esta compra tiene pagos. Para anularla, registrá la devolución del dinero y/o el crédito desde el detalle de la compra.',
                ]);
            }

            if ($compra->aplicacionesCredito()->exists()) {
                throw ValidationException::withMessages([
                    'compra' => 'Esta compra tiene créditos de proveedor aplicados. Primero debe revertirse esa compensación.',
                ]);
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

            $compra->update(['estado' => false]);
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Compra anulada correctamente y stock actualizado.');
    }
}
