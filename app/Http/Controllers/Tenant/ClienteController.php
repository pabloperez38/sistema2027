<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;
use App\Models\ListaPrecio;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    // Comprobar si es el cliente Consumidor Final
    private function esConsumidorFinal(Cliente $cliente): bool
    {
        return $cliente->id == 1 || $cliente->es_consumidor_final == 1;
    }

    // Listar clientes
    public function index()
    {
        $clientes = Cliente::with('listaPrecio')
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('tenant.clientes.index', compact('clientes'));
    }

    // Mostrar formulario de creación
    public function create()
    {
        $listasPrecios = ListaPrecio::where('activa', true)
            ->orderByDesc('predeterminada')
            ->orderBy('nombre')
            ->get();

        return view('tenant.clientes.create', compact('listasPrecios'));
    }

    // Guardar cliente
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'lista_precio_id' => [
                'required',
                'integer',
                Rule::exists('listas_precios', 'id')
                    ->where(fn($query) => $query->where('activa', true)),
            ],
        ], [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
            'lista_precio_id.required' => 'Debés seleccionar una lista de precios.',
            'lista_precio_id.exists' => 'La lista de precios seleccionada no existe o está inactiva.',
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
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede editar.',
            ]);
        }

        $listasPrecios = ListaPrecio::where('activa', true)
            ->orderByDesc('predeterminada')
            ->orderBy('nombre')
            ->get();

        return view('tenant.clientes.edit', compact('cliente', 'listasPrecios'));
    }

    // Actualizar cliente
    public function update(Request $request, Cliente $cliente)
    {
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede modificar.',
            ]);
        }

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'lista_precio_id' => [
                'required',
                'integer',
                Rule::exists('listas_precios', 'id')
                    ->where(fn($query) => $query->where('activa', true)),
            ],
        ], [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.max' => 'El teléfono no puede superar los 255 caracteres.',
            'direccion.max' => 'La dirección no puede superar los 255 caracteres.',
            'lista_precio_id.required' => 'Debés seleccionar una lista de precios.',
            'lista_precio_id.exists' => 'La lista de precios seleccionada no existe o está inactiva.',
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
        if ($this->esConsumidorFinal($cliente)) {
            return redirect()->route('clientes.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'Cliente protegido',
                'text' => 'El cliente Consumidor Final no se puede eliminar.',
            ]);
        }

        $cliente->delete();

        return redirect()->route('clientes.index')->with('swal', [
            'icon' => 'success',
            'title' => '¡Eliminado!',
            'text' => 'El cliente se eliminó correctamente.',
        ]);
    }
}
