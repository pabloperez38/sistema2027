<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProveedorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $proveedores = Proveedor::latest()->paginate(10);
        return view('tenant.proveedores.index', compact('proveedores'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('tenant.proveedores.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|unique:proveedores,nombre',
            'email' => 'nullable|email|unique:proveedores,email',
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'cuit' => 'nullable|string|max:13|unique:proveedores,cuit',
        ], [
            'nombre.required' => 'El nombre del proveedor es obligatorio.',
            'nombre.unique' => 'El nombre ya está registrado.',
            'email.email' => 'Ingrese un correo electrónico válido.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'direccion.nullable' => 'La dirección es opcional.',
            'telefono.nullable' => 'El teléfono es opcional.',
            'cuit.nullable' => 'El CUIT es opcional.',
            'cuit.unique' => 'El CUIT ya está registrado.',
        ]);

        Proveedor::create($validated);

        return redirect()->route('proveedores.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El proveedor '{$request->nombre}' se creó exitosamente.",
        ]);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $proveedor = Proveedor::findOrFail($id);
        return view('tenant.proveedores.edit', compact('proveedor'));
    }


    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, Proveedor $proveedor)
    {
      
        $validated = $request->validate([
            'nombre' => [
                'required',
                Rule::unique('proveedores', 'nombre')->ignore($proveedor->id),
            ],
            'email' => [
                'nullable',
                'email',
                Rule::unique('proveedores', 'email')->ignore($proveedor->id),
            ],
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'cuit' => [
                'nullable',
                'string',
                'max:13',
                Rule::unique('proveedores', 'cuit')->ignore($proveedor->id),
            ],
        ], [
            'nombre.required' => 'El nombre del proveedor es obligatorio.',
            'nombre.unique' => 'El nombre ya está registrado.',
            'email.email' => 'Ingrese un correo electrónico válido.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'cuit.unique' => 'El CUIT ya está registrado.',
        ]);

        $proveedor->update($validated);

        return redirect()->route('proveedores.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El proveedor '{$request->nombre}' se actualizó exitosamente.",
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proveedor $proveedor)
    {
        $nombre = $proveedor->nombre;

        $proveedor->delete();

        return redirect()->route('proveedores.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El proveedor '{$nombre}' se eliminó exitosamente.",
        ]);
    }
}
