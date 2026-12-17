<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Cobro;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
    /**
     * Listar ventas.
     */
    public function index()
    {
        $ventas = Venta::with(['cliente', 'detalles'])
            ->orderBy('fecha', 'desc')
            ->paginate(10);

        return view('tenant.ventas.index', compact('ventas'));
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create()
    {
        // Verificar que la caja esté abierta
        $caja = Caja::where('nombre', 'Caja principal')->first();

        $apertura = $caja?->aperturas()
            ->whereNull('fecha_cierre')
            ->first();

        if (!$apertura) {
            return redirect()
                ->route('caja.index')
                ->with('error', 'Debés abrir la caja antes de registrar una venta.');
        }

        $clientes = Cliente::orderByDesc('es_consumidor_final')
            ->orderBy('nombre')
            ->get();

        $productos = Producto::where('estado', true)
            ->orderBy('nombre')
            ->get();

        $ajuste = Ajuste::first();

        return view('tenant.ventas.create', compact(
            'clientes',
            'productos',
            'ajuste'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'descuento_porcentaje' => 'nullable|numeric|min:0|max:100',
            'impuestos' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',

            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1',
            'detalles.*.precio_unitario' => 'required|numeric|min:0',

            'pagos' => 'nullable|array',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
        ]);

        DB::transaction(function () use ($validated) {

            // -------------------------------------------------
            // 1. Obtener y bloquear el cliente
            // -------------------------------------------------

            $cliente = Cliente::whereKey($validated['cliente_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // -------------------------------------------------
            // 2. Calcular subtotal
            // -------------------------------------------------

            $subtotal = 0;

            foreach ($validated['detalles'] as $detalle) {

                $subtotal +=
                    $detalle['cantidad'] * $detalle['precio_unitario'];
            }

            $subtotal = round($subtotal, 2);

            // -------------------------------------------------
            // 3. Calcular descuento e impuestos
            // -------------------------------------------------

            $descuentoPorcentaje = $validated['descuento_porcentaje'] ?? 0;

            $descuento = round(
                $subtotal * $descuentoPorcentaje / 100,
                2
            );

            $impuestos = round($validated['impuestos'] ?? 0, 2);

            $total = round($subtotal - $descuento + $impuestos, 2);

            if ($total <= 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'detalles' => 'El total de la venta debe ser mayor a cero.',
                ]);
            }

            // -------------------------------------------------
            // 4. Controlar stock disponible
            // -------------------------------------------------

            $cantidades = [];

            foreach ($validated['detalles'] as $detalle) {

                $productoId = $detalle['producto_id'];

                $cantidades[$productoId] = (
                    $cantidades[$productoId] ?? 0
                ) + $detalle['cantidad'];
            }

            $productosBloqueados = Producto::whereIn(
                'id',
                array_keys($cantidades)
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cantidades as $productoId => $cantidad) {

                $producto = $productosBloqueados->get($productoId);

                if (!$producto || !$producto->estado) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'detalles' => 'Uno de los productos seleccionados no está disponible.',
                    ]);
                }

                if ($producto->stock < $cantidad) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'detalles' => "Stock insuficiente para {$producto->nombre}. Disponible: {$producto->stock}. Solicitado: {$cantidad}.",
                    ]);
                }
            }

            // -------------------------------------------------
            // 5. Calcular pagos y saldo pendiente
            // -------------------------------------------------

            $pagos = $validated['pagos'] ?? [];

            $saldoRestante = $total;
            $pagosAplicados = [];
            $cambioDevolver = 0;

            foreach ($pagos as $pago) {

                $entregado = round((float) $pago['monto'], 2);

                $medioPago = $pago['medio_pago'];

                $aplicado = min($entregado, $saldoRestante);

                // Transferencia y tarjeta no pueden superar
                // el saldo pendiente.

                if (
                    $medioPago !== 'efectivo' &&
                    $entregado > $saldoRestante
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'pagos' => 'El importe de una transferencia o tarjeta no puede superar el saldo pendiente.',
                    ]);
                }

                // El excedente de efectivo es el cambio.

                if ($medioPago === 'efectivo') {

                    $cambioDevolver += $entregado - $aplicado;
                }

                if ($aplicado > 0) {

                    $pagosAplicados[] = [
                        'medio_pago' => $medioPago,
                        'monto' => $aplicado,
                    ];
                }

                $saldoRestante = round($saldoRestante - $aplicado, 2);
            }

            $saldoPendiente = max(0, $saldoRestante);

            // Consumidor Final no puede tener deuda.

            if ($cliente->es_consumidor_final && $saldoPendiente > 0) {

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'pagos' => 'Consumidor Final no puede registrar ventas con saldo pendiente. Debe abonar el total de la venta.',
                ]);
            }

            // -------------------------------------------------
            // 6. Verificar que la Caja esté abierta
            // -------------------------------------------------

            $apertura = $this->obtenerAperturaCaja();

            if (count($pagosAplicados) > 0) {

                $caja = Caja::where('nombre', 'Caja principal')
                    ->lockForUpdate()
                    ->first();

                if (!$caja) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'caja' => 'No se encontró la caja principal.',
                    ]);
                }

                $apertura = $caja->aperturas()
                    ->whereNull('fecha_cierre')
                    ->lockForUpdate()
                    ->first();

                if (!$apertura) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'caja' => 'No se pueden registrar cobros porque la caja está cerrada.',
                    ]);
                }
            }

            // -------------------------------------------------
            // 7. Generar número correlativo
            // -------------------------------------------------

            $ultimaVenta = Venta::orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $siguienteNumero = $ultimaVenta
                ? ((int) substr($ultimaVenta->numero, 2)) + 1
                : 1;

            $numero = 'V-' . str_pad(
                $siguienteNumero,
                6,
                '0',
                STR_PAD_LEFT
            );

            // -------------------------------------------------
            // 8. Registrar la venta
            // -------------------------------------------------

            $venta = Venta::create([
                'numero' => $numero,
                'cliente_id' => $cliente->id,
                'fecha' => $validated['fecha'],
                'subtotal' => $subtotal,
                'descuento_porcentaje' => $descuentoPorcentaje,
                'descuento' => $descuento,
                'impuestos' => $impuestos,
                'total' => $total,
                'observaciones' => $validated['observaciones'] ?? null,
                'estado' => 'confirmada',
            ]);

            // -------------------------------------------------
            // 9. Registrar detalles y descontar stock
            // -------------------------------------------------

            foreach ($validated['detalles'] as $detalle) {

                $producto = $productosBloqueados->get(
                    $detalle['producto_id']
                );

                $cantidad = $detalle['cantidad'];
                $precio = $detalle['precio_unitario'];

                $subtotalDetalle = round($cantidad * $precio, 2);

                VentaDetalle::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotalDetalle,
                ]);

                $producto->decrement('stock', $cantidad);
            }

            // -------------------------------------------------
            // 10. Registrar pagos e ingresos en Caja
            // -------------------------------------------------

            foreach ($pagosAplicados as $pago) {

                // Guardar solamente el importe aplicado.
                // El cambio no se registra como pago.

                $venta->pagos()->create([
                    'fecha' => $validated['fecha'],
                    'medio_pago' => $pago['medio_pago'],
                    'monto' => $pago['monto'],
                ]);

                // Registrar el cobro en Caja.

                $apertura->movimientos()->create([
                    'tipo' => 'ingreso',
                    'concepto' => 'Venta ' . $venta->numero,
                    'medio_pago' => $pago['medio_pago'],
                    'monto' => $pago['monto'],
                    'observaciones' => 'Cobro de venta ' . $venta->numero,
                    'referencia_tipo' => 'venta',
                    'referencia_id' => $venta->id,
                ]);
            }
        });

        return redirect()
            ->route('ventas.index')
            ->with('success', 'Venta registrada correctamente.');
    }

    public function show(Venta $venta)
    {
        $venta->load([
            'cliente',
            'detalles.producto',
            'pagos',
        ]);

        // Saldo pendiente de esta venta
        $totalPagadoVenta = $venta->pagos->sum('monto');

        $saldoVenta = round($venta->total - $totalPagadoVenta, 2);

        return view('tenant.ventas.show', compact(
            'venta',
            'totalPagadoVenta',
            'saldoVenta'
        ));
    }

    private function obtenerAperturaCaja()
    {
        $caja = Caja::where('nombre', 'Caja principal')
            ->lockForUpdate()
            ->first();            

        if (!$caja) {
            throw ValidationException::withMessages([
                'caja' => 'No se encontró la caja principal.',
            ]);
        }

        $apertura = $caja->aperturas()
            ->whereNull('fecha_cierre')
            ->lockForUpdate()
            ->first();

        if (!$apertura) {
            throw ValidationException::withMessages([
                'caja' => 'No se pueden registrar cobros porque la caja está cerrada.',
            ]);
        }

        return $apertura;
    }

    private function registrarMovimientoCobro(
        $apertura,
        Cobro $cobro,
        string $medioPago,
        float $monto
    ): void {
        $apertura->movimientos()->create([
            'tipo' => 'ingreso',
            'concepto' => 'Cobro ' . $cobro->numero,
            'medio_pago' => $medioPago,
            'monto' => $monto,
            'observaciones' => 'Cobro de cuenta corriente. Operación ' . $cobro->numero,
            'referencia_tipo' => 'cobro',
            'referencia_id' => $cobro->id,
        ]);
    }

    public function registrarPagoVenta(Request $request, Venta $venta)
    {
        $validated = $request->validate([
            'pagos' => 'required|array|min:1',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $venta) {

            $venta = Venta::whereKey($venta->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($venta->estado !== 'confirmada') {
                throw ValidationException::withMessages([
                    'venta' => 'Solo se pueden cobrar ventas confirmadas.',
                ]);
            }

            $pagado = $venta->pagos()->sum('monto');
            $saldo = round($venta->total - $pagado, 2);

            if ($saldo <= 0) {
                throw ValidationException::withMessages([
                    'pagos' => 'Esta venta ya está completamente pagada.',
                ]);
            }

            $totalCobro = round(collect($validated['pagos'])
                ->sum('monto'), 2);

            if ($totalCobro > $saldo) {
                throw ValidationException::withMessages([
                    'pagos' => 'El importe ingresado supera el saldo pendiente de la venta.',
                ]);
            }

            $apertura = $this->obtenerAperturaCaja();

            $cobro = Cobro::create([
                'numero' => 'C-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'cliente_id' => $venta->cliente_id,
                'fecha' => now(),
                'total' => $totalCobro,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            foreach ($validated['pagos'] as $pago) {

                $monto = round((float) $pago['monto'], 2);

                $venta->pagos()->create([
                    'cobro_id' => $cobro->id,
                    'fecha' => now(),
                    'medio_pago' => $pago['medio_pago'],
                    'monto' => $monto,
                    'observaciones' => $validated['observaciones'] ?? null,
                ]);

                $this->registrarMovimientoCobro(
                    $apertura,
                    $cobro,
                    $pago['medio_pago'],
                    $monto
                );
            }
        });

        return back()->with('success', 'Pago registrado correctamente.');
    }

    public function saldarCuenta(Request $request, Cliente $cliente)
    {
        $validated = $request->validate([
            'pagos' => 'required|array|min:1',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $cliente) {

            $cliente = Cliente::whereKey($cliente->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cliente->es_consumidor_final) {
                throw ValidationException::withMessages([
                    'cliente' => 'Consumidor Final no puede tener cuenta corriente.',
                ]);
            }

            // Buscar las ventas pendientes, de la más antigua a la más nueva.
            $ventas = Venta::where('cliente_id', $cliente->id)
                ->where('estado', 'confirmada')
                ->orderBy('fecha')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $ventas->load('pagos');

            // Calcular el saldo de cada venta.
            $deudas = [];

            foreach ($ventas as $venta) {

                $pagado = $venta->pagos->sum('monto');
                $saldo = round($venta->total - $pagado, 2);

                if ($saldo > 0) {
                    $deudas[] = [
                        'venta' => $venta,
                        'saldo' => $saldo,
                    ];
                }
            }

            $deudaTotal = round(collect($deudas)->sum('saldo'), 2);

            if ($deudaTotal <= 0) {
                throw ValidationException::withMessages([
                    'pagos' => 'El cliente no tiene deudas pendientes.',
                ]);
            }

            $totalCobro = round(collect($validated['pagos'])
                ->sum('monto'), 2);

            if ($totalCobro > $deudaTotal) {
                throw ValidationException::withMessages([
                    'pagos' => 'El importe ingresado supera la deuda total del cliente.',
                ]);
            }

            $apertura = $this->obtenerAperturaCaja();

            // Crear la operación general de cobro.
            $cobro = Cobro::create([
                'numero' => 'C-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'cliente_id' => $cliente->id,
                'fecha' => now(),
                'total' => $totalCobro,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            // Distribuir cada medio de pago entre las ventas pendientes.
            foreach ($validated['pagos'] as $pago) {

                $restante = round((float) $pago['monto'], 2);

                foreach ($deudas as &$deuda) {

                    if ($restante <= 0) {
                        break;
                    }

                    if ($deuda['saldo'] <= 0) {
                        continue;
                    }

                    $aplicado = min($restante, $deuda['saldo']);

                    $deuda['venta']->pagos()->create([
                        'cobro_id' => $cobro->id,
                        'fecha' => now(),
                        'medio_pago' => $pago['medio_pago'],
                        'monto' => $aplicado,
                        'observaciones' => $validated['observaciones'] ?? null,
                    ]);

                    $deuda['saldo'] = round(
                        $deuda['saldo'] - $aplicado,
                        2
                    );

                    $restante = round($restante - $aplicado, 2);
                }

                unset($deuda);

                // Un movimiento de Caja por cada medio de pago recibido.
                $this->registrarMovimientoCobro(
                    $apertura,
                    $cobro,
                    $pago['medio_pago'],
                    (float) $pago['monto']
                );
            }
        });

        return back()->with('success', 'Cuenta corriente actualizada correctamente.');
    }

    public function cuentaCorriente(Cliente $cliente)
    {
        if ($cliente->es_consumidor_final) {
            return redirect()->route('clientes.index')
                ->with('error', 'Consumidor Final no puede tener cuenta corriente.');
        }

        // Obtener las ventas confirmadas del cliente.
        $ventasCliente = Venta::with('pagos.cobro')
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        // Resumen general de la cuenta.
        $totalVentas = $ventasCliente->sum('total');

        $totalPagado = $ventasCliente->sum(function ($venta) {
            return $venta->pagos->sum('monto');
        });

        $saldoCuenta = round($totalVentas - $totalPagado, 2);

        return view('tenant.ventas.cuenta-corriente', compact(
            'cliente',
            'ventasCliente',
            'totalVentas',
            'totalPagado',
            'saldoCuenta'
        ));
    }

    public function anular(Venta $venta)
    {
        try {
            DB::transaction(function () use ($venta) {

                // Bloqueamos la venta para evitar anulaciones simultáneas.
                $venta = Venta::whereKey($venta->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($venta->estado !== 'confirmada') {
                    throw ValidationException::withMessages([
                        'venta' => 'Esta venta no se puede anular porque no está confirmada.',
                    ]);
                }

                // Cargamos los detalles y pagos originales.
                $venta->load(['detalles', 'pagos']);

                // 1. Recuperar el stock.
                $productoIds = $venta->detalles
                    ->pluck('producto_id')
                    ->unique()
                    ->sort()
                    ->values();

                $productos = Producto::whereIn('id', $productoIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($venta->detalles as $detalle) {
                    $producto = $productos->get($detalle->producto_id);

                    if (!$producto) {
                        throw ValidationException::withMessages([
                            'venta' => 'No se encontró uno de los productos de la venta.',
                        ]);
                    }

                    $producto->increment('stock', $detalle->cantidad);
                }

                // 2. Calcular lo que realmente pagó el cliente,
                // agrupando los importes por medio de pago.
                $pagosPorMedio = $venta->pagos
                    ->groupBy('medio_pago');

                $totalDevolucion = (float) $venta->pagos->sum('monto');

                // 3. Registrar las devoluciones en caja.
                if ($totalDevolucion > 0) {

                    $caja = Caja::where('nombre', 'Caja principal')
                        ->lockForUpdate()
                        ->firstOrFail();

                    $apertura = $caja->aperturas()
                        ->whereNull('fecha_cierre')
                        ->lockForUpdate()
                        ->first();

                    if (!$apertura) {
                        throw ValidationException::withMessages([
                            'venta' => 'No se puede anular esta venta porque no hay una caja abierta para registrar la devolución.',
                        ]);
                    }

                    foreach ($pagosPorMedio as $medioPago => $pagos) {

                        $monto = round((float) $pagos->sum('monto'), 2);

                        if ($monto <= 0) {
                            continue;
                        }

                        $apertura->movimientos()->create([
                            'tipo' => 'egreso',
                            'concepto' => 'Devolución por anulación de venta ' . $venta->numero,
                            'medio_pago' => $medioPago,
                            'monto' => $monto,
                            'referencia_tipo' => 'venta_anulacion',
                            'referencia_id' => $venta->id,
                            'observaciones' => 'Devolución de los pagos registrados para esta venta.',
                        ]);
                    }
                }

                // 4. Anular la venta.
                // Al dejar de estar confirmada, ya no se considera deuda pendiente.
                $venta->update([
                    'estado' => 'anulada',
                ]);
            });

            return redirect()
                ->route('ventas.show', $venta->id)
                ->with('swal', [
                    'icon' => 'success',
                    'title' => 'Venta anulada',
                    'text' => 'La venta fue anulada, se recuperó el stock y se registraron las devoluciones correspondientes.',
                ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {

            report($e);

            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'No se pudo anular la venta',
                'text' => 'Ocurrió un error al procesar la anulación. No se realizaron cambios parciales.',
            ]);
        }
    }
}
