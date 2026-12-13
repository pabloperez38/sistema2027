<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AjusteController extends Controller
{
    public function index()
    {
        $ajustes = Ajuste::first();
        return view('tenant.ajustes.index', compact('ajustes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'descripcion' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $ajuste = Ajuste::first();

        if ($request->hasFile('logo')) {
            if ($ajuste && $ajuste->logo && Storage::disk('public')->exists($ajuste->logo)) {
                // Eliminar el logo anterior si existe
                Storage::disk('public')->delete($ajuste->logo);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $validated['logo'] = $path;
        }

        if ($ajuste) {
            $ajuste->update($validated);
        } else {
            $ajuste = Ajuste::create($validated);
        }
        return redirect()->route('ajustes.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => 'Ajustes guardados correctamente.',
        ]);
    }
}
