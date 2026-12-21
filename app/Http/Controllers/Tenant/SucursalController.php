<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Caja;

class SucursalController extends Controller
{
    public function cambiar(Request $request)
    {
        $request->validate([
            'sucursal_id' => 'required|integer|exists:sucursales,id',
        ]);

        $sucursal = Sucursal::where('activa', true)
            ->findOrFail($request->sucursal_id);

        session(['sucursal_activa' => $sucursal->id]);

        return back()->with('success', 'Sucursal cambiada correctamente.');
    }

    public function establecerActiva()
    {
        $sucursalId = session('sucursal_activa');

        $sucursal = Sucursal::where('activa', true)->find($sucursalId);

        if (!$sucursal) {
            $sucursal = Sucursal::where('principal', true)
                ->where('activa', true)
                ->first();
        }

        if (!$sucursal) {
            $sucursal = Sucursal::where('activa', true)->first();
        }

        if ($sucursal) {
            session(['sucursal_activa' => $sucursal->id]);
        }

        return $sucursal;
    }
    public function index()
    {
        $sucursales = Sucursal::latest()->paginate(10);

        return view('tenant.sucursales.index', compact('sucursales'));
    }

    public function create()
    {
        return view('tenant.sucursales.create');
    }

    public function store(Request $request)
    {
        $tenant = tenant();
        $plan = $tenant?->plan;

        if (!$plan) {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio.',
            ]);
        }

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
        ]);

        $conexionCentral = config('tenancy.database.central_connection');

        $resultado = DB::connection($conexionCentral)->transaction(function () use (
            $tenant,
            $validated
        ) {
            $tenantBloqueado = $tenant->newQuery()
                ->whereKey($tenant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $plan = $tenantBloqueado->plan;

            if (!$plan) {
                return ['estado' => 'sin_plan'];
            }

            $limite = $plan->limite_sucursales;
            $cantidad = Sucursal::count();

            if ($limite !== null && $cantidad >= $limite) {
                return [
                    'estado' => 'limite',
                    'limite' => $limite,
                ];
            }

            $sucursal = Sucursal::create([
                ...$validated,
                'principal' => false,
                'activa' => true,
            ]);

            Caja::create([
                'sucursal_id' => $sucursal->id,
                'nombre' => 'Caja principal',
                'estado' => true,
            ]);

            return ['estado' => 'creado'];
        });

        if ($resultado['estado'] === 'sin_plan') {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio.',
            ]);
        }

        if ($resultado['estado'] === 'limite') {
            return back()->with('swal', [
                'icon' => 'warning',
                'title' => 'Límite alcanzado',
                'text' => "Tu plan permite hasta {$resultado['limite']} sucursales.",
            ]);
        }

        return redirect()->route('sucursales.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La sucursal '{$validated['nombre']}' se creó exitosamente.",
        ]);
    }

    public function edit(Sucursal $sucursal)
    {
        return view('tenant.sucursales.edit', compact('sucursal'));
    }

    public function update(Request $request, Sucursal $sucursal)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'activa' => 'required|boolean',
        ]);

        if ($sucursal->principal && !$validated['activa']) {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Operación no permitida',
                'text' => 'No podés desactivar la sucursal principal.',
            ]);
        }

        $sucursal->update($validated);

        return redirect()->route('sucursales.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La sucursal '{$sucursal->nombre}' se actualizó correctamente.",
        ]);
    }

    public function destroy(Sucursal $sucursal)
    {
        if ($sucursal->principal) {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'Operación no permitida',
                'text' => 'No podés eliminar la sucursal principal.',
            ]);
        }

        if ($sucursal->productos()->exists()) {
            return back()->with('swal', [
                'icon' => 'error',
                'title' => 'No se puede eliminar',
                'text' => 'La sucursal tiene productos asociados.',
            ]);
        }

        $nombre = $sucursal->nombre;

        $sucursal->delete();

        return redirect()->route('sucursales.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "La sucursal '{$nombre}' se eliminó correctamente.",
        ]);
    }
}
