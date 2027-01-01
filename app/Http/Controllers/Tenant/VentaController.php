<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\ListaPrecio;
use App\Services\MovimientoStockService;

class VentaController extends Controller
{
    /**
     * Obtener y validar la sucursal activa.
     */
    private function sucursalActivaId(): int
    {
        $sucursalId = session('sucursal_activa');

        $sucursal = Sucursal::where('activa', true)
            ->find($sucursalId);

        if (!$sucursal) {
            throw ValidationException::withMessages([
                'sucursal' => 'No hay una sucursal activa seleccionada.'
            ]);
        }

        return (int) $sucursal->id;
    }

    /**
     * Listar ventas de la sucursal activa.
     */
    public function index()
    {
        $sucursalId = $this->sucursalActivaId();

        $ventas = Venta::with(['cliente', 'detalles'])
            ->where('sucursal_id', $sucursalId)
            ->orderByDesc('id')
            ->paginate(10);

        return view('tenant.ventas.index', compact('ventas'));
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create()
    {
        $sucursalId = $this->sucursalActivaId();

        $caja = Caja::where('sucursal_id', $sucursalId)
            ->where('nombre', 'Caja principal')
            ->first();

        $apertura = $caja?->aperturas()
            ->whereNull('fecha_cierre')
            ->first();

        if (!$apertura) {
            return redirect()
                ->route('caja.index')
                ->with('error', 'Debés abrir la caja antes de registrar una venta.');
        }

        // Clientes con su lista de precios.
        $clientes = Cliente::with('listaPrecio')
            ->orderByDesc('es_consumidor_final')
            ->orderBy('nombre')
            ->get();

        // Lista predeterminada para clientes sin lista asignada.
        $listaPredeterminadaId = ListaPrecio::where('predeterminada', true)
            ->value('id');

        // Productos disponibles en la sucursal activa.
        $productos = Producto::where('estado', true)
            ->whereHas('sucursales', function ($query) use ($sucursalId) {
                $query->where('sucursales.id', $sucursalId);
            })
            ->with([
                'sucursales' => function ($query) use ($sucursalId) {
                    $query->where('sucursales.id', $sucursalId);
                },
                'listasPrecios'
            ])
            ->orderBy('nombre')
            ->get();

        foreach ($productos as $producto) {
            $producto->setAttribute(
                'stock',
                (int) $producto->sucursales->first()->pivot->stock
            );
        }

        $ajuste = Ajuste::first();

        return view('tenant.ventas.create', compact(
            'clientes',
            'productos',
            'ajuste',
            'listaPredeterminadaId'
        ));
    }

    /**
     * Registrar una venta.
     */

    public function store(Request $request)
    {
        $movimientosStock = app(MovimientoStockService::class);
        $validated = $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'descuento_porcentaje' => 'nullable|numeric|min:0|max:100',
            'impuestos' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1',

            // El precio NO se recibe del formulario.
            // Se obtiene directamente de la base de datos.

            'pagos' => 'nullable|array',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
        ]);

        DB::transaction(function () use ($validated, $movimientosStock) {

            $sucursalId = $this->sucursalActivaId();

            // 1. Obtener y bloquear el cliente.

            $cliente = Cliente::whereKey($validated['cliente_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Obtener la lista de precios del cliente.
            // Si no tiene una asignada, utilizar la predeterminada.

            $listaPrecioId = $cliente->lista_precio_id;

            if (!$listaPrecioId) {
                $listaPrecioId = ListaPrecio::where('predeterminada', true)
                    ->where('activa', true)
                    ->value('id');
            }

            if (!$listaPrecioId) {
                throw ValidationException::withMessages([
                    'cliente_id' => 'No existe una lista de precios activa y predeterminada.',
                ]);
            }

            $listaPrecio = ListaPrecio::whereKey($listaPrecioId)
                ->where('activa', true)
                ->first();

            if (!$listaPrecio) {
                throw ValidationException::withMessages([
                    'cliente_id' => 'La lista de precios asignada al cliente no está activa.',
                ]);
            }

            // 3. Obtener los precios reales desde la base de datos.

            foreach ($validated['detalles'] as &$detalle) {

                $precio = DB::table('lista_precio_producto')
                    ->where('lista_precio_id', $listaPrecioId)
                    ->where('producto_id', $detalle['producto_id'])
                    ->value('precio');

                if ($precio === null) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Uno de los productos no tiene precio cargado en la lista de precios "' . $listaPrecio->nombre . '".',
                    ]);
                }

                $detalle['precio_unitario'] = (float) $precio;
            }

            unset($detalle);

            // 4. Calcular subtotal.

            $subtotal = 0;

            foreach ($validated['detalles'] as $detalle) {
                $subtotal += $detalle['cantidad'] * $detalle['precio_unitario'];
            }

            $subtotal = round($subtotal, 2);

            // 5. Calcular descuento e impuestos.

            $descuentoPorcentaje = $validated['descuento_porcentaje'] ?? 0;

            $descuento = round(
                $subtotal * $descuentoPorcentaje / 100,
                2
            );

            // En ventas no se aplican impuestos.
            $total = round($subtotal - $descuento, 2);

            if ($total <= 0) {
                throw ValidationException::withMessages([
                    'detalles' => 'El total de la venta debe ser mayor a cero.',
                ]);
            }

            // 6. Agrupar cantidades por producto.

            $cantidades = [];

            foreach ($validated['detalles'] as $detalle) {

                $productoId = $detalle['producto_id'];

                $cantidades[$productoId] = (
                    $cantidades[$productoId] ?? 0
                ) + $detalle['cantidad'];
            }

            // 7. Bloquear productos en orden para reducir conflictos.

            $productosBloqueados = Producto::whereIn(
                'id',
                array_keys($cantidades)
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 8. Bloquear y verificar el stock de cada sucursal.

            foreach ($cantidades as $productoId => $cantidad) {

                $producto = $productosBloqueados->get($productoId);

                if (!$producto || !$producto->estado) {
                    throw ValidationException::withMessages([
                        'detalles' => 'Uno de los productos seleccionados no está disponible.',
                    ]);
                }

                $stockSucursal = DB::table('sucursal_producto')
                    ->where('sucursal_id', $sucursalId)
                    ->where('producto_id', $productoId)
                    ->lockForUpdate()
                    ->first();

                if (!$stockSucursal) {
                    throw ValidationException::withMessages([
                        'detalles' => "El producto {$producto->nombre} no está asociado a esta sucursal.",
                    ]);
                }

                if ($stockSucursal->stock < $cantidad) {
                    throw ValidationException::withMessages([
                        'detalles' => "Stock insuficiente para {$producto->nombre}. Disponible: {$stockSucursal->stock}. Solicitado: {$cantidad}.",
                    ]);
                }
            }

            // 9. Calcular pagos y saldo pendiente.

            $pagos = $validated['pagos'] ?? [];

            $saldoRestante = $total;
            $pagosAplicados = [];
            $cambioDevolver = 0;

            foreach ($pagos as $pago) {

                $entregado = round((float) $pago['monto'], 2);
                $medioPago = $pago['medio_pago'];

                $aplicado = min($entregado, $saldoRestante);

                if (
                    $medioPago !== 'efectivo' &&
                    $entregado > $saldoRestante
                ) {
                    throw ValidationException::withMessages([
                        'pagos' => 'El importe de una transferencia o tarjeta no puede superar el saldo pendiente.',
                    ]);
                }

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

            if (
                ($cliente->es_consumidor_final || $cliente->id == 1) &&
                $saldoPendiente > 0
            ) {
                throw ValidationException::withMessages([
                    'pagos' => 'Consumidor Final no puede registrar ventas con saldo pendiente. Debe abonar el total de la venta.',
                ]);
            }

            // 10. Verificar la apertura de caja de la sucursal.

            $apertura = $this->obtenerAperturaCaja($sucursalId);

            // 11. Generar número correlativo.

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

            // 12. Registrar la venta confirmada.

            $venta = Venta::create([
                'numero' => $numero,
                'sucursal_id' => $sucursalId,
                'cliente_id' => $cliente->id,
                'fecha' => $validated['fecha'],
                'subtotal' => $subtotal,
                'descuento_porcentaje' => $descuentoPorcentaje,
                'descuento' => $descuento,
                'total' => $total,
                'observaciones' => $validated['observaciones'] ?? null,
                'estado' => 'confirmada',
            ]);

            // 13. Registrar detalles y descontar stock.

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
                    'producto_nombre' => $producto->nombre,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotalDetalle,
                ]);

                $movimientosStock->aplicar(
                    $producto->id,
                    $sucursalId,
                    -((int) $cantidad),
                    'venta',
                    $venta,
                    "Salida por venta #{$venta->numero}."
                );
            }

            // 14. Registrar pagos e ingresos en caja.

            foreach ($pagosAplicados as $pago) {

                $venta->pagos()->create([
                    'fecha' => $validated['fecha'],
                    'medio_pago' => $pago['medio_pago'],
                    'monto' => $pago['monto'],
                ]);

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


    /**
     * Mostrar una venta de cualquier sucursal del comercio.
     */
    public function show(Venta $venta)
    {
        $sucursalId = $this->sucursalActivaId();

        // La cuenta corriente es global: se permite consultar ventas de otras sucursales.
        // Las operaciones de anulación siguen restringidas a la sucursal de origen.
        $puedeOperarVenta = (int) $venta->sucursal_id === $sucursalId;

        $venta->load([
            'cliente',
            'sucursal',
            'detalles.producto',
            'pagos.cobro.sucursal',
            'comprobantesFiscales.puntoVenta',
        ]);

        $totalPagadoVenta = $venta->pagos->sum('monto');

        $saldoVenta = round($venta->total - $totalPagadoVenta, 2);

        return view('tenant.ventas.show', compact(
            'venta',
            'totalPagadoVenta',
            'saldoVenta',
            'puedeOperarVenta'
        ));
    }

    /**
     * Obtener la apertura de caja de una sucursal.
     */
    private function obtenerAperturaCaja(int $sucursalId)
    {
        $caja = Caja::where('sucursal_id', $sucursalId)
            ->where('nombre', 'Caja principal')
            ->lockForUpdate()
            ->first();

        if (!$caja) {
            throw ValidationException::withMessages([
                'caja' => 'No se encontró la caja principal de esta sucursal.',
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

    /**
     * Registrar un movimiento de cobro en caja.
     */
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

    /**
     * Registrar un pago de una venta.
     */
    public function registrarPagoVenta(Request $request, Venta $venta)
    {
        $validated = $request->validate([
            'pagos' => 'required|array|min:1',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $venta) {

            $sucursalId = $this->sucursalActivaId();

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

            $totalCobro = round(
                collect($validated['pagos'])->sum('monto'),
                2
            );

            if ($totalCobro > $saldo) {
                throw ValidationException::withMessages([
                    'pagos' => 'El importe ingresado supera el saldo pendiente de la venta.',
                ]);
            }

            // El dinero se recibe en la sucursal activa.
            $apertura = $this->obtenerAperturaCaja($sucursalId);

            $cobro = Cobro::create([
                'numero' => 'C-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'sucursal_id' => $sucursalId,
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

    /**
     * Saldar cuenta corriente del cliente.
     * La deuda contempla todas las sucursales.
     */
    public function saldarCuenta(Request $request, Cliente $cliente)
    {
        $validated = $request->validate([
            'pagos' => 'required|array|min:1',
            'pagos.*.medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'pagos.*.monto' => 'required|numeric|gt:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $cliente) {

            $sucursalId = $this->sucursalActivaId();

            $cliente = Cliente::whereKey($cliente->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cliente->es_consumidor_final || $cliente->id == 1) {
                throw ValidationException::withMessages([
                    'cliente' => 'Consumidor Final no puede tener cuenta corriente.',
                ]);
            }

            // Buscar las ventas pendientes de todas las sucursales.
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

            $deudaTotal = round(
                collect($deudas)->sum('saldo'),
                2
            );

            if ($deudaTotal <= 0) {
                throw ValidationException::withMessages([
                    'pagos' => 'El cliente no tiene deudas pendientes.',
                ]);
            }

            $totalCobro = round(
                collect($validated['pagos'])->sum('monto'),
                2
            );

            if ($totalCobro > $deudaTotal) {
                throw ValidationException::withMessages([
                    'pagos' => 'El importe ingresado supera la deuda total del cliente.',
                ]);
            }

            // El cobro se recibe en la sucursal activa.
            $apertura = $this->obtenerAperturaCaja($sucursalId);

            $cobro = Cobro::create([
                'numero' => 'C-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'sucursal_id' => $sucursalId,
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

                $this->registrarMovimientoCobro(
                    $apertura,
                    $cobro,
                    $pago['medio_pago'],
                    (float) $pago['monto']
                );
            }
        });

        return back()->with(
            'success',
            'Cuenta corriente actualizada correctamente.'
        );
    }

    /**
     * Mostrar cuenta corriente global del cliente.
     */
    public function cuentaCorriente(Request $request, Cliente $cliente)
    {
        if ($cliente->es_consumidor_final || $cliente->id == 1) {
            return redirect()
                ->route('clientes.index')
                ->with('error', 'Consumidor Final no puede tener cuenta corriente.');
        }

        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ], [
            'hasta.after_or_equal' => 'La fecha hasta no puede ser anterior a la fecha desde.',
        ]);

        // El resumen siempre refleja la deuda global, sin alterarse por los filtros del historial.
        $ventasCuenta = Venta::with('pagos')
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada')
            ->get();

        $totalVentas = $ventasCuenta->sum('total');
        $totalPagado = $ventasCuenta->sum(fn ($venta) => $venta->pagos->sum('monto'));
        $saldoCuenta = round($totalVentas - $totalPagado, 2);

        // El historial puede filtrarse por fecha, pero incluye todas las sucursales.
        $consulta = Venta::with(['pagos.cobro.sucursal', 'sucursal'])
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada');

        if (!empty($filtros['desde'])) {
            $consulta->whereDate('fecha', '>=', $filtros['desde']);
        }

        if (!empty($filtros['hasta'])) {
            $consulta->whereDate('fecha', '<=', $filtros['hasta']);
        }

        $ventasCliente = $consulta
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return view('tenant.ventas.cuenta-corriente', compact(
            'cliente',
            'ventasCliente',
            'totalVentas',
            'totalPagado',
            'saldoCuenta',
            'filtros'
        ));
    }

    /**
     * Anular una venta de la sucursal activa.
     */
    /**
     * Anular una venta de la sucursal activa.
     */
    public function anular(Venta $venta)
    {
        $movimientosStock = app(MovimientoStockService::class);
        try {

            DB::transaction(function () use ($venta, $movimientosStock) {

                $sucursalId = $this->sucursalActivaId();

                // Solo se pueden anular ventas de la sucursal activa.
                $venta = Venta::whereKey($venta->id)
                    ->where('sucursal_id', $sucursalId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($venta->estado !== 'confirmada') {
                    throw ValidationException::withMessages([
                        'venta' => 'Esta venta no se puede anular porque no está confirmada.',
                    ]);
                }

                // Cargar pagos y sus cobros asociados.
                $venta->load([
                    'detalles',
                    'pagos.cobro',
                ]);

                // 1. Identificar en qué sucursales se recibieron los pagos.

                $pagosPorSucursal = $venta->pagos->groupBy(function ($pago) use ($venta) {

                    // Si tiene cobro, usamos la sucursal donde se recibió.
                    // Si no tiene cobro, corresponde a la sucursal de origen.
                    return $pago->cobro
                        ? $pago->cobro->sucursal_id
                        : $venta->sucursal_id;
                });

                // 2. Comprobar todas las cajas antes de modificar nada.

                $sucursalesConDevolucion = $pagosPorSucursal
                    ->filter(fn($pagos) => round((float) $pagos->sum('monto'), 2) > 0)
                    ->keys()
                    ->sort()
                    ->values();

                $aperturasPorSucursal = [];

                if ($sucursalesConDevolucion->isNotEmpty()) {

                    $cajas = Caja::whereIn('sucursal_id', $sucursalesConDevolucion)
                        ->where('nombre', 'Caja principal')
                        ->orderBy('sucursal_id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('sucursal_id');

                    foreach ($sucursalesConDevolucion as $idSucursal) {

                        $caja = $cajas->get($idSucursal);

                        if (!$caja) {
                            throw ValidationException::withMessages([
                                'venta' => "No se encontró la caja principal de la sucursal {$idSucursal}.",
                            ]);
                        }

                        $apertura = $caja->aperturas()
                            ->whereNull('fecha_cierre')
                            ->lockForUpdate()
                            ->first();

                        if (!$apertura) {
                            throw ValidationException::withMessages([
                                'venta' => "No se puede anular la venta porque la caja de la sucursal {$idSucursal} está cerrada.",
                            ]);
                        }

                        $aperturasPorSucursal[$idSucursal] = $apertura;
                    }
                }

                // 3. Recuperar stock en la sucursal de origen.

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

                    $movimientosStock->aplicar(
                        (int) $detalle->producto_id,
                        (int) $venta->sucursal_id,
                        (int) $detalle->cantidad,
                        'anulacion_venta',
                        $venta,
                        "Reingreso de stock por anulación de venta #{$venta->numero}."
                    );
                }

                // 4. Registrar las devoluciones en cada sucursal que recibió dinero.

                foreach ($pagosPorSucursal as $idSucursal => $pagos) {

                    $apertura = $aperturasPorSucursal[$idSucursal] ?? null;

                    if (!$apertura) {
                        continue;
                    }

                    $pagosPorMedio = $pagos->groupBy('medio_pago');

                    foreach ($pagosPorMedio as $medioPago => $pagosDelMedio) {

                        $monto = round((float) $pagosDelMedio->sum('monto'), 2);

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
                            'observaciones' => 'Devolución de pagos recibidos en esta sucursal.',
                        ]);
                    }
                }

                // 5. Anular la venta.

                $venta->update([
                    'estado' => 'anulada',
                ]);
            });

            return redirect()
                ->route('ventas.show', $venta->id)
                ->with('swal', [
                    'icon' => 'success',
                    'title' => 'Venta anulada',
                    'text' => 'La venta fue anulada, se recuperó el stock y se registraron las devoluciones en las sucursales correspondientes.',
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
