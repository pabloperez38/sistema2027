<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Transferencia;
use App\Models\TransferenciaDetalle;
use App\Services\MovimientoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferenciaController extends Controller
{
    public function index()
    {
        $transferencias = Transferencia::with([
            'sucursalOrigen',
            'sucursalDestino',
            'usuario',
            'detalles'
        ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(10);

        return view('tenant.transferencias.index', compact('transferencias'));
    }

    public function create()
    {
        if (\App\Models\Sucursal::where('activa', true)->count() < 2) {
            return redirect()
                ->route('transferencias.index')
                ->with('error', 'Para realizar transferencias de stock necesitás tener al menos dos sucursales activas.');
        }

        $sucursales = Sucursal::where('activa', true)
            ->orderByDesc('principal')
            ->orderBy('nombre')
            ->get();

        $sucursalActiva = Sucursal::find(session('sucursal_activa'));

        $productos = Producto::where('estado', true)
            ->orderBy('nombre')
            ->get();

        return view('tenant.transferencias.create', compact(
            'sucursales',
            'sucursalActiva',
            'productos'
        ));
    }

    public function store(Request $request)
    {
        $movimientosStock = app(MovimientoStockService::class);
        if (\App\Models\Sucursal::where('activa', true)->count() < 2) {
            return redirect()
                ->route('transferencias.index')
                ->with('error', 'Para realizar transferencias de stock necesitás tener al menos dos sucursales activas.');
        }
        $validated = $request->validate([
            'sucursal_origen_id' => 'required|integer|exists:sucursales,id',
            'sucursal_destino_id' => 'required|integer|different:sucursal_origen_id|exists:sucursales,id',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string',

            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|integer|distinct|exists:productos,id',
            'detalles.*.cantidad' => 'required|integer|min:1',
        ], [
            'sucursal_destino_id.different' => 'La sucursal de origen y destino deben ser diferentes.',
            'detalles.*.producto_id.distinct' => 'No se puede repetir un producto en la transferencia.',
        ]);

        DB::transaction(function () use ($validated, $movimientosStock) {

            $sucursales = Sucursal::whereIn('id', [
                $validated['sucursal_origen_id'],
                $validated['sucursal_destino_id']
            ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $origen = $sucursales->get($validated['sucursal_origen_id']);
            $destino = $sucursales->get($validated['sucursal_destino_id']);

            if (!$origen || !$destino || !$origen->activa || !$destino->activa) {
                throw ValidationException::withMessages([
                    'sucursal_origen_id' => 'Las dos sucursales deben existir y estar activas.',
                ]);
            }

            $transferencia = Transferencia::create([
                'sucursal_origen_id' => $origen->id,
                'sucursal_destino_id' => $destino->id,
                'fecha' => $validated['fecha'],
                'user_id' => auth()->id(),
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            foreach ($validated['detalles'] as $detalle) {

                $producto = Producto::whereKey($detalle['producto_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$producto->estado) {
                    throw ValidationException::withMessages([
                        'detalles' => "El producto {$producto->nombre} está inactivo.",
                    ]);
                }

                $cantidad = (int) $detalle['cantidad'];

                // Registrar ambos lados de la transferencia en el Kardex.
                $movimientosStock->aplicar(
                    $producto->id,
                    $origen->id,
                    -$cantidad,
                    'transferencia',
                    $transferencia,
                    "Salida por transferencia #{$transferencia->id} hacia {$destino->nombre}."
                );

                $movimientosStock->aplicar(
                    $producto->id,
                    $destino->id,
                    $cantidad,
                    'transferencia',
                    $transferencia,
                    "Entrada por transferencia #{$transferencia->id} desde {$origen->nombre}."
                );

                // Registrar el detalle histórico.
                TransferenciaDetalle::create([
                    'transferencia_id' => $transferencia->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                ]);
            }
        });

        return redirect()
            ->route('transferencias.index')
            ->with('success', 'Transferencia realizada correctamente. El stock de ambas sucursales fue actualizado.');
    }

    public function show(Transferencia $transferencia)
    {
        $transferencia->load([
            'sucursalOrigen',
            'sucursalDestino',
            'usuario',
            'detalles.producto'
        ]);

        return view('tenant.transferencias.show', compact('transferencia'));
    }
}
