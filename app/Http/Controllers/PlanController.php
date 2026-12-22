<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    /**
     * Listar todos los planes.
     */
    public function index()
    {
        $planes = Plan::withCount('tenants')
            ->latest()
            ->get();

        return view('admin.planes.index', compact('planes'));
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create()
    {
        return view('admin.planes.create');
    }

    /**
     * Guardar un nuevo plan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:planes,slug',
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'intervalo' => 'required|in:mensual,anual',

            'limite_productos' => 'nullable|integer|min:1',
            'limite_categorias' => 'nullable|integer|min:1',
            'limite_sucursales' => 'nullable|integer|min:1',

            'limite_listas_precios' => $request->boolean('unlimited_price_lists')
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1',

            'color' => 'nullable|in:primary,success,info,warning,danger,dark',
            'soporte_whatsapp' => 'nullable|boolean',
            'dominio_personalizado' => 'nullable|boolean',
            'destacado' => 'nullable|boolean',
            'activo' => 'nullable|boolean',
        ]);

        // Generar slug
        $validated['slug'] = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['nombre']);

        $existe = Plan::where('slug', $validated['slug'])->exists();

        if ($existe) {
            return back()
                ->withInput()
                ->withErrors(['slug' => 'Este identificador ya está utilizado.']);
        }

        // Límites: NULL significa ilimitado
        $validated['limite_productos'] = $request->boolean('unlimited_products')
            ? null
            : ($validated['limite_productos'] ?? null);

        $validated['limite_categorias'] = $request->boolean('unlimited_categories')
            ? null
            : ($validated['limite_categorias'] ?? null);

        $validated['limite_sucursales'] = $request->boolean('unlimited_branches')
            ? null
            : ($validated['limite_sucursales'] ?? 1);

        $validated['limite_listas_precios'] = $request->boolean('unlimited_price_lists')
            ? null
            : $validated['limite_listas_precios'];

        // Características adicionales
        $validated['soporte_whatsapp'] = $request->boolean('soporte_whatsapp');
        $validated['dominio_personalizado'] = $request->boolean('dominio_personalizado');
        $validated['destacado'] = $request->boolean('destacado');
        $validated['activo'] = $request->boolean('activo');

        $validated['color'] = $validated['color'] ?? 'primary';

        Plan::create($validated);

        return redirect()
            ->route('admin.planes.index')
            ->with('success', 'Plan creado correctamente.');
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Plan $plan)
    {
        return view('admin.planes.edit', compact('plan'));
    }

    /**
     * Actualizar un plan.
     */
    public function update(Request $request, Plan $plan)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:planes,slug,' . $plan->id,
            'descripcion' => 'nullable|string',
            'precio' => 'required|numeric|min:0',
            'intervalo' => 'required|in:mensual,anual',

            'limite_productos' => $request->boolean('unlimited_products')
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1',

            'limite_categorias' => $request->boolean('unlimited_categories')
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1',

            'limite_sucursales' => $request->boolean('unlimited_branches')
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1',

            'limite_listas_precios' => $request->boolean('unlimited_price_lists')
                ? 'nullable|integer|min:1'
                : 'required|integer|min:1',

            'color' => 'nullable|in:primary,success,info,warning,danger,dark',
            'soporte_whatsapp' => 'nullable|boolean',
            'dominio_personalizado' => 'nullable|boolean',
            'destacado' => 'nullable|boolean',
            'activo' => 'nullable|boolean',
        ]);

        // Generar slug
        $validated['slug'] = !empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['nombre']);

        // Comprobar que el slug no esté utilizado por otro plan
        $existe = Plan::where('slug', $validated['slug'])
            ->where('id', '!=', $plan->id)
            ->exists();

        if ($existe) {
            return back()
                ->withInput()
                ->withErrors([
                    'slug' => 'Este identificador ya está utilizado.'
                ]);
        }

        // Guardar límites: NULL significa ilimitado
        $validated['limite_productos'] = $request->boolean('unlimited_products')
            ? null
            : $validated['limite_productos'];

        $validated['limite_categorias'] = $request->boolean('unlimited_categories')
            ? null
            : $validated['limite_categorias'];

        $validated['limite_sucursales'] = $request->boolean('unlimited_branches')
            ? null
            : $validated['limite_sucursales'];

        $validated['limite_listas_precios'] = $request->boolean('unlimited_price_lists')
            ? null
            : $validated['limite_listas_precios'];

        // Características adicionales
        $validated['soporte_whatsapp'] = $request->boolean('soporte_whatsapp');
        $validated['dominio_personalizado'] = $request->boolean('dominio_personalizado');
        $validated['destacado'] = $request->boolean('destacado');
        $validated['activo'] = $request->boolean('activo');

        $validated['color'] = $validated['color'] ?? 'primary';

        $plan->update($validated);

        return redirect()
            ->route('admin.planes.index')
            ->with('success', 'Plan actualizado correctamente.');
    }

    /**
     * Eliminar un plan.
     */
    public function destroy(Plan $plan)
    {
        if ($plan->tenants()->exists()) {
            return redirect()
                ->route('admin.planes.index')
                ->with('error', 'No se puede eliminar un plan que tiene tiendas suscritas.');
        }

        $plan->delete();

        return redirect()
            ->route('admin.planes.index')
            ->with('success', 'Plan eliminado correctamente.');
    }
}
