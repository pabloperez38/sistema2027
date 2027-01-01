<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Caja;
use App\Models\CategoriaGasto;
use App\Models\Gasto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GastoController extends Controller
{
    public function index(Request $request)
    {
        $sucursalId = session('sucursal_activa');

        $gastos = Gasto::with(['categoria', 'proveedor', 'sucursal', 'pagos'])
            ->where('sucursal_id', $sucursalId)
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->latest('fecha')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.gastos.index', compact('gastos'));
    }

    public function create()
    {
        $categorias = CategoriaGasto::where('activa', true)->orderBy('nombre')->get();
        $proveedores = Proveedor::orderBy('nombre')->get();

        return view('tenant.gastos.create', compact('categorias', 'proveedores'));
    }

    public function store(Request $request)
    {
        $sucursalId = session('sucursal_activa');
        $validated = $request->validate([
            'categoria_gasto_id' => ['required', 'exists:categorias_gastos,id'],
            'proveedor_id' => ['nullable', 'exists:proveedores,id'],
            'fecha' => ['required', 'date'],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:fecha'],
            'concepto' => ['required', 'string', 'max:255'],
            'numero_comprobante' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'importe_total' => ['required', 'numeric', 'gt:0'],
        ]);

        $categoria = CategoriaGasto::whereKey($validated['categoria_gasto_id'])->where('activa', true)->first();
        if (!$categoria) {
            throw ValidationException::withMessages(['categoria_gasto_id' => 'La categoría seleccionada no está activa.']);
        }

        $sucursal = Sucursal::whereKey($sucursalId)->where('activa', true)->first();
        if (!$sucursal) {
            throw ValidationException::withMessages(['sucursal' => 'No hay una sucursal activa válida seleccionada.']);
        }

        Gasto::create([
            ...$validated,
            'sucursal_id' => $sucursal->id,
            'usuario_id' => auth()->id(),
            'estado' => 'pendiente',
        ]);

        return redirect()->route('gastos.index')->with('success', 'Gasto registrado correctamente.');
    }

    public function show(Gasto $gasto)
    {
        $this->validarSucursal($gasto);
        $gasto->load(['categoria', 'proveedor', 'pagos.apertura.caja']);

        $caja = Caja::where('sucursal_id', $gasto->sucursal_id)->where('nombre', 'Caja principal')->first();
        $apertura = $caja?->aperturas()->whereNull('fecha_cierre')->latest('id')->first();

        return view('tenant.gastos.show', compact('gasto', 'apertura'));
    }

    public function pagar(Request $request, Gasto $gasto)
    {
        $this->validarSucursal($gasto);

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
            'medio_pago' => ['required', 'in:efectivo,transferencia,tarjeta'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($gasto, $validated) {
            $gasto = Gasto::whereKey($gasto->id)->lockForUpdate()->firstOrFail();

            if ($gasto->estado === 'anulado') {
                throw ValidationException::withMessages(['gasto' => 'No se puede pagar un gasto anulado.']);
            }

            $caja = Caja::where('sucursal_id', $gasto->sucursal_id)->where('nombre', 'Caja principal')->lockForUpdate()->first();
            $apertura = $caja?->aperturas()->whereNull('fecha_cierre')->lockForUpdate()->latest('id')->first();

            if (!$apertura) {
                throw ValidationException::withMessages(['caja' => 'Para registrar un pago debe haber una caja abierta en esta sucursal.']);
            }

            $pagado = (float) $gasto->pagos()->sum('monto');
            $saldo = round((float) $gasto->importe_total - $pagado, 2);
            $monto = round((float) $validated['monto'], 2);

            if ($monto > $saldo) {
                throw ValidationException::withMessages(['monto' => 'El pago no puede superar el saldo pendiente de $'.number_format($saldo, 2, ',', '.').'.']);
            }

            $pago = $gasto->pagos()->create([
                'sucursal_id' => $gasto->sucursal_id,
                'caja_apertura_id' => $apertura->id,
                'usuario_id' => auth()->id(),
                'fecha' => $validated['fecha'],
                'medio_pago' => $validated['medio_pago'],
                'monto' => $monto,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $apertura->movimientos()->create([
                'tipo' => 'egreso',
                'concepto' => 'Pago de gasto #'.$gasto->id.' - '.$gasto->concepto,
                'medio_pago' => $validated['medio_pago'],
                'monto' => $monto,
                'referencia_tipo' => 'gasto_pago',
                'referencia_id' => $pago->id,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $gasto->update([
                'estado' => ($monto + $pagado) >= (float) $gasto->importe_total ? 'pagado' : 'parcial',
            ]);
        });

        return redirect()->route('gastos.show', $gasto)->with('success', 'Pago registrado y egreso agregado a caja correctamente.');
    }

    public function anular(Gasto $gasto)
    {
        $this->validarSucursal($gasto);

        $anulado = DB::transaction(function () use ($gasto) {
            // Serializa la anulación con los pagos, que bloquean el mismo gasto.
            $gastoBloqueado = Gasto::whereKey($gasto->id)->lockForUpdate()->firstOrFail();

            $this->validarSucursal($gastoBloqueado);

            if ($gastoBloqueado->pagos()->exists()) {
                return false;
            }

            $gastoBloqueado->update(['estado' => 'anulado']);

            return true;
        });

        if (!$anulado) {
            return back()->with('error', 'No se puede anular un gasto que ya tiene pagos registrados. Primero debe resolverse su devolución.');
        }

        return redirect()->route('gastos.index')->with('success', 'Gasto anulado correctamente.');
    }

    private function validarSucursal(Gasto $gasto): void
    {
        abort_unless((int) $gasto->sucursal_id === (int) session('sucursal_activa'), 404);
    }
}
