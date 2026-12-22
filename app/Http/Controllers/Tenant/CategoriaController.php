<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Tenant;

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
        $plan = tenant()?->plan;

        if (!$plan) {
            return redirect()
                ->route('categorias.index')
                ->with('error', 'No se pudo verificar tu plan. Contactá al administrador.');
        }

        if (
            $plan->limite_categorias !== null &&
            \App\Models\Categoria::count() >= $plan->limite_categorias
        ) {
            return redirect()
                ->route('categorias.index')
                ->with('error', 'Alcanzaste el límite de categorías de tu plan. Para crear más categorías, necesitás cambiar de plan.');
        }
        return view('tenant.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        // Verificar el límite de categorías del plan del comercio
        $tenant = tenant();
        $plan = $tenant?->plan;

        if (!$plan) {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio. Contactá al administrador.',
            ]);
        }

        $validated = $request->validate([
            'nombre' => 'required|unique:categorias,nombre',
            'estado' => 'required|boolean',
        ], [
            'nombre.required' => 'El campo nombre es obligatorio.',
            'nombre.unique' => 'El nombre ya está en uso.',
        ]);

        $validated['slug'] = Str::slug($validated['nombre']);

        $conexionCentral = config('tenancy.database.central_connection');

        $resultado = DB::connection($conexionCentral)->transaction(function () use (
            $tenant,
            $validated
        ) {
            // Bloquear el tenant si está persistido en la base central.
            if ($tenant->exists) {
                $tenantBloqueado = $tenant->newQuery()
                    ->whereKey($tenant->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $plan = $tenantBloqueado->plan;
            } else {
                $plan = $tenant->plan;
            }

            if (!$plan) {
                return [
                    'estado' => 'sin_plan',
                ];
            }

            $limiteCategorias = $plan->limite_categorias;

            if (
                $limiteCategorias !== null &&
                Categoria::count() >= $limiteCategorias
            ) {
                return [
                    'estado' => 'limite',
                    'limite' => $limiteCategorias,
                ];
            }

            Categoria::create($validated);

            return [
                'estado' => 'creado',
            ];
        });

        if ($resultado['estado'] === 'sin_plan') {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio. Contactá al administrador.',
            ]);
        }

        if ($resultado['estado'] === 'limite') {
            $limiteCategorias = $resultado['limite'];

            return back()->with('swal', [
                'icon' => 'warning',
                'title' => 'Límite alcanzado',
                'text' => "Tu plan permite hasta {$limiteCategorias} categorías. Para agregar más, necesitás cambiar de plan.",
            ]);
        }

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
        $categoria = Categoria::findOrFail($id);

        // Verificar si la categoría tiene productos asociados
        $tieneProductos = Producto::where('categoria_id', $categoria->id)->exists();

        if ($tieneProductos) {
            return redirect()->route('categorias.index')->with('swal', [
                'icon' => 'error',
                'title' => 'No se puede eliminar',
                'text' => "La categoría '{$categoria->nombre}' tiene productos asociados. No se puede eliminar.",
            ]);
        }

        $nombre = $categoria->nombre;

        $categoria->delete();

        return redirect()->route('categorias.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La categoría '{$nombre}' se eliminó exitosamente.",
        ]);
    }
}
