<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ListaPrecio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ListaPrecioController extends Controller
{
    /**
     * Obtiene el límite de listas de precios del plan contratado.
     */
    private function limiteListasPrecios(): ?int
    {
        $tenant = tenant();

        if (!$tenant || !$tenant->plan) {
            return -1;
        }

        return $tenant->plan->limite_listas_precios;
    }

    /**
     * Verifica si el comercio puede crear otra lista.
     */
    private function puedeCrearLista(): bool
    {
        $limite = $this->limiteListasPrecios();

        // -1 significa que no se pudo obtener el plan.
        if ($limite === -1) {
            return false;
        }

        // NULL significa ilimitado.
        if ($limite === null) {
            return true;
        }

        return ListaPrecio::count() < $limite;
    }

    public function index()
    {
        $listas = ListaPrecio::withCount(['productos', 'clientes'])
            ->orderByDesc('predeterminada')
            ->orderBy('nombre')
            ->paginate(10);

        return view('tenant.listas-precios.index', compact('listas'));
    }

    public function create()
    {
        if (!$this->puedeCrearLista()) {
            return redirect()
                ->route('listas-precios.index')
                ->with('error', 'Alcanzaste el límite de listas de precios de tu plan. Para crear más listas, necesitás cambiar de plan.');
        }

        return view('tenant.listas-precios.create');
    }

    public function store(Request $request)
    {
        // Control del límite también en el servidor.
        if (!$this->puedeCrearLista()) {
            return redirect()
                ->route('listas-precios.index')
                ->with('error', 'Alcanzaste el límite de listas de precios de tu plan. Para crear más listas, necesitás cambiar de plan.');
        }

        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                'unique:listas_precios,nombre',
            ],
            'descripcion' => ['nullable', 'string'],
            'activa' => ['required', 'boolean'],
        ]);

        ListaPrecio::create([
            'nombre' => $validated['nombre'],
            'descripcion' => $validated['descripcion'] ?? null,
            'activa' => $validated['activa'],
            'predeterminada' => false,
        ]);

        return redirect()
            ->route('listas-precios.index')
            ->with('success', 'Lista de precios creada correctamente.');
    }

    public function edit(ListaPrecio $listaPrecio)
    {
        return view('tenant.listas-precios.edit', compact('listaPrecio'));
    }

    public function update(Request $request, ListaPrecio $listaPrecio)
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:255',
                Rule::unique('listas_precios', 'nombre')->ignore($listaPrecio->id),
            ],
            'descripcion' => ['nullable', 'string'],
            'activa' => ['required', 'boolean'],
        ]);

        // La lista predeterminada siempre debe permanecer activa.
        if ($listaPrecio->predeterminada) {
            $validated['activa'] = true;
        }

        $listaPrecio->update($validated);

        return redirect()
            ->route('listas-precios.index')
            ->with('success', 'Lista de precios actualizada correctamente.');
    }

    public function destroy(ListaPrecio $listaPrecio)
    {
        if ($listaPrecio->predeterminada) {
            return back()->with('error', 'No se puede eliminar la lista predeterminada.');
        }

        if ($listaPrecio->productos()->exists() || $listaPrecio->clientes()->exists()) {
            return back()->with(
                'error',
                'No se puede eliminar esta lista porque tiene productos o clientes asociados. Podés desactivarla.'
            );
        }

        $listaPrecio->delete();

        return redirect()
            ->route('listas-precios.index')
            ->with('success', 'Lista de precios eliminada correctamente.');
    }

    public function establecerPredeterminada(ListaPrecio $listaPrecio)
    {
        if (!$listaPrecio->activa) {
            return back()->with('error', 'No se puede establecer una lista inactiva.');
        }

        DB::transaction(function () use ($listaPrecio) {
            ListaPrecio::query()
                ->update(['predeterminada' => false]);

            ListaPrecio::where('id', $listaPrecio->id)
                ->update(['predeterminada' => true]);
        });

        return redirect()
            ->route('listas-precios.index')
            ->with('success', 'Lista predeterminada actualizada correctamente.');
    }
}
