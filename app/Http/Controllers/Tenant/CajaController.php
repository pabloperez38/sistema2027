<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaController extends Controller
{
    public function index()
    {
        $caja = Caja::firstOrCreate([
            'nombre' => 'Caja principal'
        ]);

        $apertura = $caja->aperturas()
            ->whereNull('fecha_cierre')
            ->latest('id')
            ->first();

        $movimientos = $apertura
            ? $apertura->movimientos()->latest()->get()
            : collect();

        $historial = $caja->aperturas()
            ->latest('id')
            ->paginate(10);

        return view('tenant.caja.index', compact(
            'caja',
            'apertura',
            'movimientos',
            'historial'
        ));
    }

    public function abrir(Request $request)
    {
        $request->validate([
            'monto_inicial' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {

            $caja = Caja::firstOrCreate([
                'nombre' => 'Caja principal'
            ]);

            $caja = Caja::whereKey($caja->id)
                ->lockForUpdate()
                ->firstOrFail();

            $aperturaActiva = $caja->aperturas()
                ->whereNull('fecha_cierre')
                ->exists();

            if ($aperturaActiva) {
                throw ValidationException::withMessages([
                    'monto_inicial' => 'La caja ya se encuentra abierta.'
                ]);
            }

            $caja->aperturas()->create([
                'fecha_apertura' => now(),
                'monto_inicial' => $request->monto_inicial,
            ]);
        });

        return redirect()
            ->route('caja.index')
            ->with('success', 'Caja abierta correctamente.');
    }

    public function cerrar(Request $request)
    {
        $request->validate([
            'monto_real' => 'required|numeric|min:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request) {

            $caja = Caja::where('nombre', 'Caja principal')
                ->lockForUpdate()
                ->firstOrFail();

            $apertura = $caja->aperturas()
                ->whereNull('fecha_cierre')
                ->lockForUpdate()
                ->first();

            if (!$apertura) {
                throw ValidationException::withMessages([
                    'monto_real' => 'No hay una caja abierta para cerrar.'
                ]);
            }

            // Solo se contabilizan los movimientos en efectivo.
            $ingresos = $apertura->movimientos()
                ->where('tipo', 'ingreso')
                ->where('medio_pago', 'efectivo')
                ->sum('monto');

            $egresos = $apertura->movimientos()
                ->where('tipo', 'egreso')
                ->where('medio_pago', 'efectivo')
                ->sum('monto');

            $montoEsperado = (float) $apertura->monto_inicial
                + (float) $ingresos
                - (float) $egresos;

            $montoReal = (float) $request->monto_real;

            $diferencia = $montoReal - $montoEsperado;

            $apertura->update([
                'fecha_cierre' => now(),
                'monto_esperado' => $montoEsperado,
                'monto_real' => $montoReal,
                'diferencia' => $diferencia,
                'observaciones' => $request->observaciones,
            ]);
        });

        return redirect()
            ->route('caja.index')
            ->with('success', 'Caja cerrada correctamente.');
    }

    /**
     * Registrar un ingreso o egreso manual.
     */
    public function movimiento(Request $request)
    {
        $validated = $request->validate([
            'tipo' => 'required|in:ingreso,egreso',
            'concepto' => 'required|string|max:255',
            'medio_pago' => 'required|in:efectivo,transferencia,tarjeta',
            'monto' => 'required|numeric|gt:0',
            'observaciones' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {

            $caja = Caja::where('nombre', 'Caja principal')
                ->lockForUpdate()
                ->first();

            if (!$caja) {
                throw ValidationException::withMessages([
                    'caja' => 'No se encontró la caja principal.'
                ]);
            }

            $apertura = $caja->aperturas()
                ->whereNull('fecha_cierre')
                ->lockForUpdate()
                ->first();

            if (!$apertura) {
                throw ValidationException::withMessages([
                    'caja' => 'No se pueden registrar movimientos porque la caja está cerrada.'
                ]);
            }

            $apertura->movimientos()->create([
                'tipo' => $validated['tipo'],
                'concepto' => $validated['concepto'],
                'medio_pago' => $validated['medio_pago'],
                'monto' => $validated['monto'],
                'observaciones' => $validated['observaciones'] ?? null,
            ]);
        });

        $mensaje = $validated['tipo'] === 'ingreso'
            ? 'Ingreso registrado correctamente.'
            : 'Egreso registrado correctamente.';

        return redirect()
            ->route('caja.index')
            ->with('success', $mensaje);
    }
    /**
     * Mostrar historial de aperturas y cierres.
     */
    public function historial()
    {
        $caja = Caja::firstOrCreate([
            'nombre' => 'Caja principal'
        ]);

        $historial = $caja->aperturas()
            ->latest('id')
            ->paginate(15);

        return view('tenant.caja.historial', compact(
            'caja',
            'historial'
        ));
    }


    /**
     * Mostrar los movimientos de una apertura determinada.
     */
    public function movimientos($apertura)
    {
        $caja = Caja::where('nombre', 'Caja principal')
            ->firstOrFail();

        // Verificamos que la apertura pertenezca a esta caja.
        $apertura = $caja->aperturas()
            ->findOrFail($apertura);

        $movimientos = $apertura->movimientos()
            ->orderBy('created_at')
            ->get();

        // Totales generales de ingresos y egresos.
        $totalIngresos = $movimientos
            ->where('tipo', 'ingreso')
            ->sum('monto');

        $totalEgresos = $movimientos
            ->where('tipo', 'egreso')
            ->sum('monto');

        $saldoMovimientos = $totalIngresos - $totalEgresos;

        // Período que comprende la apertura.
        $fechaInicio = $apertura->fecha_apertura;
        $fechaFin = $apertura->fecha_cierre ?? now();

        // Ventas realizadas durante esta apertura.
        $ventas = Venta::whereBetween('fecha', [
            $fechaInicio,
            $fechaFin
        ]);

        // Ventas que continúan confirmadas.
        $totalVentas = (clone $ventas)
            ->where('estado', 'confirmada')
            ->sum('total');

        // Ventas que fueron anuladas.
        $totalVentasAnuladas = (clone $ventas)
            ->where('estado', 'anulada')
            ->sum('total');

        // Importe neto de ventas.
        $ventasNetas = $totalVentas;

        return view('tenant.caja.movimientos', compact(
            'caja',
            'apertura',
            'movimientos',
            'totalIngresos',
            'totalEgresos',
            'saldoMovimientos',
            'totalVentas',
            'totalVentasAnuladas',
            'ventasNetas'
        ));
    }
}
