<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Services\MovimientoStockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovimientoStockController extends Controller
{
    private const TIPOS = [
        'saldo_inicial' => 'Saldo inicial',
        'compra' => 'Compra',
        'correccion_compra' => 'Corrección de compra',
        'anulacion_compra' => 'Anulación de compra',
        'venta' => 'Venta',
        'anulacion_venta' => 'Anulación de venta',
        'transferencia' => 'Transferencia',
        'ajuste_manual' => 'Ajuste manual',
    ];

    public function index(Request $request)
    {
        $validated = $request->validate([
            'producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursales,id'],
            'tipo' => ['nullable', Rule::in(array_keys(self::TIPOS))],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $sucursalId = array_key_exists('sucursal_id', $validated)
            ? $validated['sucursal_id']
            : session('sucursal_activa');

        $query = MovimientoStock::with(['producto', 'sucursal', 'usuario'])
            ->when($validated['producto_id'] ?? null, fn ($q, $id) => $q->where('producto_id', $id))
            ->when($sucursalId, fn ($q, $id) => $q->where('sucursal_id', $id))
            ->when($validated['tipo'] ?? null, fn ($q, $tipo) => $q->where('tipo', $tipo))
            ->when($validated['desde'] ?? null, fn ($q, $fecha) => $q->whereDate('created_at', '>=', $fecha))
            ->when($validated['hasta'] ?? null, fn ($q, $fecha) => $q->whereDate('created_at', '<=', $fecha));

        $movimientos = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $productos = Producto::orderBy('nombre')->get(['id', 'nombre', 'codigo']);
        $sucursales = Sucursal::orderBy('nombre')->get();

        return view('tenant.inventario.index', [
            'movimientos' => $movimientos,
            'productos' => $productos,
            'sucursales' => $sucursales,
            'tipos' => self::TIPOS,
            'sucursalSeleccionada' => $sucursalId,
        ]);
    }

    public function producto(Request $request, Producto $producto)
    {
        $validated = $request->validate([
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursales,id'],
        ]);

        $movimientos = MovimientoStock::with(['sucursal', 'usuario'])
            ->where('producto_id', $producto->id)
            ->when($validated['sucursal_id'] ?? null, fn ($q, $id) => $q->where('sucursal_id', $id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $stocks = $producto->sucursales()
            ->orderBy('sucursales.nombre')
            ->get();

        $sucursales = Sucursal::orderBy('nombre')->get();

        return view('tenant.inventario.producto', compact(
            'producto',
            'movimientos',
            'stocks',
            'sucursales'
        ));
    }

    public function crearAjuste(Request $request)
    {
        $productos = Producto::orderBy('nombre')->get(['id', 'nombre', 'codigo']);
        $sucursales = Sucursal::where('activa', true)->orderBy('nombre')->get();
        $productoSeleccionado = $request->query('producto_id');

        return view('tenant.inventario.ajuste', compact(
            'productos',
            'sucursales',
            'productoSeleccionado'
        ));
    }

    public function guardarAjuste(Request $request, MovimientoStockService $movimientosStock)
    {
        $validated = $request->validate([
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'sucursal_id' => ['required', 'integer', 'exists:sucursales,id'],
            'sentido' => ['required', Rule::in(['entrada', 'salida'])],
            'cantidad' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'observaciones' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $sucursal = Sucursal::where('activa', true)
            ->findOrFail($validated['sucursal_id']);

        $delta = (int) $validated['cantidad'];
        if ($validated['sentido'] === 'salida') {
            $delta *= -1;
        }

        $movimientosStock->aplicar(
            (int) $validated['producto_id'],
            (int) $sucursal->id,
            $delta,
            'ajuste_manual',
            null,
            $validated['observaciones']
        );

        return redirect()
            ->route('inventario.productos.movimientos', $validated['producto_id'])
            ->with('success', 'Ajuste registrado correctamente. El movimiento quedó guardado en el historial.');
    }
}
