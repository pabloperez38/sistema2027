<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoriaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categorias = Categoria::latest()->paginate(10);
        return view('tenant.categorias.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tenant.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|unique:categorias,nombre',
            'estado' => 'required|boolean',
        ], [
            'nombre.required' => 'El campo nombre es obligatorio.',
            'nombre.unique' => 'El nombre ya está en uso.',
        ]);
        $validated['slug'] = Str::slug($validated['nombre']);

        Categoria::create($validated);

        return redirect()->route('categorias.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La categoría '{ $request->nombre }' se creó exitosamente.",
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $categoria = Categoria::findOrFail($id);
        return view('tenant.categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Categoria $categoria)
    {
        $validated = $request->validate([
            'nombre' => 'required|unique:categorias,nombre,' . $categoria->id,
            'estado' => 'required|boolean',
        ], [
            'nombre.required' => 'El campo nombre es obligatorio.',
            'nombre.unique' => 'El nombre ya está en uso.',
        ]);

        $validated['slug'] = Str::slug($validated['nombre']);

        $categoria->update($validated);

        return redirect()->route('categorias.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La categoría '{$request->nombre}' se actualizó exitosamente.",
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
       $nombre = Categoria::findOrFail($id)->nombre;
        Categoria::destroy($id);

        return redirect()->route('categorias.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La categoría '{$nombre}' se eliminó exitosamente.",
        ]);
    }
}
