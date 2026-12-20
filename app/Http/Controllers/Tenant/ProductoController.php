<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\Tenant;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $productos = Producto::with(['categoria'])->latest()->paginate(10);

        return view('tenant.productos.index', compact('productos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categorias = Categoria::where('estado', true)->orderBy('nombre', 'asc')->get();
        $proveedores = Proveedor::all();

        return view('tenant.productos.create', compact('categorias', 'proveedores'));
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        // Verificar el límite de productos del plan del comercio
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
            'codigo' => 'nullable|string|max:100|unique:productos,codigo',
            'nombre' => 'required|string|max:255',
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'categoria_id' => 'required|exists:categorias,id',
            'precio_compra' => 'nullable|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'estado' => 'required|boolean',
        ], [
            'codigo.unique' => 'El código ya está en uso. Por favor, elige otro.',
            'nombre.required' => 'El campo nombre es obligatorio.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no es válida.',
            'precio_compra.numeric' => 'El precio de compra debe ser un número válido.',
            'precio_venta.required' => 'El campo precio de venta es obligatorio.',
            'precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            'stock.integer' => 'El stock debe ser un número entero.',
            'estado.required' => 'Debes seleccionar el estado del producto.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ]);

        $conexionCentral = config('tenancy.database.central_connection');

        $resultado = DB::connection($conexionCentral)->transaction(function () use (
            $tenant,
            $validated
        ) {
            // Si el tenant está persistido, bloquear su registro central.
            // En las pruebas el tenant se crea en memoria y no tiene registro.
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

            $limiteProductos = $plan->limite_productos;

            if (
                $limiteProductos !== null &&
                Producto::count() >= $limiteProductos
            ) {
                return [
                    'estado' => 'limite',
                    'limite' => $limiteProductos,
                ];
            }

            $slugBase = Str::slug($validated['nombre']);

            $count = Producto::where('slug', 'like', $slugBase . '%')->count();

            $validated['slug'] = $count > 0
                ? $slugBase . '-' . ($count + 1)
                : $slugBase;

            $validated['precio_compra'] = $validated['precio_compra'] ?? 0;

            Producto::create($validated);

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
            $limiteProductos = $resultado['limite'];

            return back()->with('swal', [
                'icon' => 'warning',
                'title' => 'Límite alcanzado',
                'text' => "Tu plan permite hasta {$limiteProductos} productos. Para agregar más, necesitás cambiar de plan.",
            ]);
        }

        return redirect()->route('productos.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El producto '{$request->nombre}' se creó exitosamente.",
        ]);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Producto $producto)
    {
        $categorias = Categoria::where('estado', true)
            ->orWhere('id', $producto->categoria_id)
            ->orderBy('nombre', 'asc')
            ->get();
        $proveedores = Proveedor::all();
        return view('tenant.productos.edit', compact('producto', 'categorias', 'proveedores'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Producto $producto)
    {
        $validated = $request->validate([
            'codigo' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('productos', 'codigo')->ignore($producto->id),
            ],
            'nombre' => 'required|string|max:255',
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'categoria_id' => 'required|exists:categorias,id',
            'precio_compra' => 'nullable|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'estado' => 'required|boolean',
        ], [
            'codigo.unique' => 'El código ya está en uso. Por favor, elige otro.',
            'nombre.required' => 'El campo nombre es obligatorio.',
            'categoria_id.required' => 'Debes seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no es válida.',
            'precio_compra.numeric' => 'El precio de compra debe ser un número válido.',
            'precio_venta.required' => 'El campo precio de venta es obligatorio.',
            'precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            'stock.integer' => 'El stock debe ser un número entero.',
            'estado.required' => 'Debes seleccionar el estado del producto.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ]);

        $slugBase = Str::slug($request->nombre);

        // Actualizar el slug solamente si cambió el nombre
        if ($producto->nombre !== $request->nombre) {
            $count = Producto::where('slug', 'like', $slugBase . '%')
                ->where('id', '!=', $producto->id)
                ->count();

            $validated['slug'] = $count > 0
                ? $slugBase . '-' . ($count + 1)
                : $slugBase;
        }

        $validated['precio_compra'] = $request->precio_compra ?? 0;

        $producto->update($validated);

        return redirect()->route('productos.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Éxito',
            'text' => "El producto '{$request->nombre}' se actualizó exitosamente.",
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Producto $producto)
    {
        // Comprobar si el producto aparece en compras.
        $tieneCompras = DB::table('compra_detalles')
            ->where('producto_id', $producto->id)
            ->exists();

        // Comprobar si el producto aparece en ventas.
        $tieneVentas = DB::table('venta_detalles')
            ->where('producto_id', $producto->id)
            ->exists();

        // Impedir la eliminación si tiene movimientos comerciales.
        if ($tieneCompras || $tieneVentas) {

            $motivos = [];

            if ($tieneCompras) {
                $motivos[] = 'compras';
            }

            if ($tieneVentas) {
                $motivos[] = 'ventas';
            }

            return redirect()->route('productos.index')->with('swal', [
                'icon' => 'warning',
                'title' => 'No se puede eliminar',
                'text' => "El producto '{$producto->nombre}' está relacionado con " .
                    implode(' y ', $motivos) .
                    '. Podés desactivarlo en lugar de eliminarlo.',
            ]);
        }

        // Si no tiene relaciones, eliminarlo.
        $nombre = $producto->nombre;

        $producto->delete();

        return redirect()->route('productos.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Producto eliminado',
            'text' => "El producto '{$nombre}' se eliminó correctamente.",
        ]);
    }
}
