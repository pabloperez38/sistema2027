<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CategoriaGasto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaGastoController extends Controller
{
    public function index()
    {
        $categorias = CategoriaGasto::withCount('gastos')->orderBy('nombre')->paginate(15);

        return view('tenant.gastos.categorias.index', compact('categorias'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias_gastos', 'nombre')],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ]);

        CategoriaGasto::create($validated);

        return redirect()->route('gastos.categorias.index')->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, CategoriaGasto $categoriaGasto)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias_gastos', 'nombre')->ignore($categoriaGasto->id)],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'activa' => ['required', 'boolean'],
        ]);

        $categoriaGasto->update($validated);

        return redirect()->route('gastos.categorias.index')->with('success', 'Categoría actualizada correctamente.');
    }
}
