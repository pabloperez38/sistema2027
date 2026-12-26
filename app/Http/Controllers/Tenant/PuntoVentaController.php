<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PuntoVentaController extends Controller
{
    public function index()
    {
        $puntosVenta = PuntoVenta::with('sucursal')
            ->orderBy('numero')
            ->paginate(10);

        return view('tenant.puntos-venta.index', compact('puntosVenta'));
    }

    public function create()
    {
        $sucursales = Sucursal::where('activa', true)
            ->orderBy('nombre')
            ->get();

        return view('tenant.puntos-venta.create', compact('sucursales'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sucursal_id' => [
                'required',
                'integer',
                Rule::exists('sucursales', 'id')->where('activa', true),
            ],
            'numero' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
                'unique:puntos_venta,numero',
            ],
            'nombre' => 'required|string|max:100',
        ]);

        PuntoVenta::create([
            ...$validated,
            'activo' => true,
        ]);

        return redirect()->route('puntos-venta.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El punto de venta {$validated['numero']} se creó correctamente.",
        ]);
    }

    public function edit(PuntoVenta $puntoVenta)
    {
        $sucursales = Sucursal::where('activa', true)
            ->orWhere('id', $puntoVenta->sucursal_id)
            ->orderBy('nombre')
            ->get();

        return view('tenant.puntos-venta.edit', compact(
            'puntoVenta',
            'sucursales'
        ));
    }

    public function update(Request $request, PuntoVenta $puntoVenta)
    {
        $validated = $request->validate([
            'sucursal_id' => [
                'required',
                'integer',
                Rule::exists('sucursales', 'id')->where('activa', true),
            ],
            'numero' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
                Rule::unique('puntos_venta', 'numero')->ignore($puntoVenta->id),
            ],
            'nombre' => 'required|string|max:100',
            'activo' => 'required|boolean',
        ]);

        $puntoVenta->update($validated);

        return redirect()->route('puntos-venta.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El punto de venta {$puntoVenta->numero} se actualizó correctamente.",
        ]);
    }
}
