<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    // Listar clientes
    public function index()
    {
        $clientes = Cliente::orderBy('id', 'desc')->paginate(10);

        return view('tenant.clientes.index', compact('clientes'));
    }

    // Mostrar formulario de creación
    public function create()
    {
        return view('tenant.clientes.create');
    }

    // Guardar cliente
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
        ], [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
        ]);

        Cliente::create($validated);

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Éxito!',
            'text' => 'El cliente se registró correctamente.',
        ]);
    }

    // Mostrar un cliente
    public function show(Cliente $cliente)
    {
        return view('tenant.clientes.show', compact('cliente'));
    }

    // Mostrar formulario de edición
    public function edit(Cliente $cliente)
    {
        return view('tenant.clientes.edit', compact('cliente'));
    }

    // Actualizar cliente
    public function update(Request $request, Cliente $cliente)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
        ], [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
        ]);

        $cliente->update($validated);

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Actualizado!',
            'text' => 'El cliente se actualizó correctamente.',
        ]);
    }

    // Eliminar cliente
    public function destroy(Cliente $cliente)
    {
        $cliente->delete();

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Eliminado!',
            'text' => 'El cliente se eliminó correctamente.',
        ]);
    }
}
