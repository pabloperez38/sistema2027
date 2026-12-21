<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $sucursalId = session('sucursal_activa');

        $buscar = trim((string) $request->input('buscar', ''));

        $productos = Producto::with([
            'categoria',
            'sucursales' => function ($query) use ($sucursalId) {
                $query->where('sucursales.id', $sucursalId);
            }
        ])
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('nombre', 'LIKE', "%{$buscar}%")
                        ->orWhere('codigo', 'LIKE', "%{$buscar}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.productos.index', compact('productos'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categorias = Categoria::where('estado', true)
            ->orderBy('nombre', 'asc')
            ->get();

        $proveedores = Proveedor::all();

        $sucursales = Sucursal::where('activa', true)
            ->orderByDesc('principal')
            ->orderBy('nombre')
            ->get();

        return view('tenant.productos.create', compact(
            'categorias',
            'proveedores',
            'sucursales'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $tenant = tenant();
        $plan = $tenant?->plan;

        if (!$plan) {
            return back()->withInput()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio. Contactá al administrador.',
            ]);
        }

        $sucursalesActivas = Sucursal::where('activa', true)->get();

        $idsSucursales = $sucursalesActivas->pluck('id')->map(fn($id) => (int) $id)->all();

        $validated = $request->validate([
            'codigo' => 'nullable|string|max:100|unique:productos,codigo',
            'nombre' => 'required|string|max:255',
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'categoria_id' => 'required|exists:categorias,id',
            'precio_compra' => 'nullable|numeric|min:0',
            'precio_venta' => 'required|numeric|min:0',
            'estado' => 'required|boolean',

            'stocks' => [
                'required',
                'array',
                function ($attribute, $value, $fail) use ($idsSucursales) {
                    $recibidos = array_map('intval', array_keys($value));

                    if (
                        array_diff($idsSucursales, $recibidos) ||
                        array_diff($recibidos, $idsSucursales)
                    ) {
                        $fail('Debés indicar el stock de todas las sucursales activas.');
                    }
                },
            ],
            'stocks.*' => 'required|integer|min:0',
        ], [
            'codigo.unique' => 'El código ya está en uso. Por favor, elegí otro.',
            'nombre.required' => 'El campo nombre es obligatorio.',
            'categoria_id.required' => 'Debés seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no es válida.',
            'precio_compra.numeric' => 'El precio de compra debe ser un número válido.',
            'precio_venta.required' => 'El campo precio de venta es obligatorio.',
            'precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            'stocks.required' => 'Debés indicar el stock de las sucursales.',
            'stocks.*.integer' => 'El stock debe ser un número entero.',
            'stocks.*.min' => 'El stock no puede ser negativo.',
            'estado.required' => 'Debés seleccionar el estado del producto.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ]);

        $stocks = $validated['stocks'];
        unset($validated['stocks']);

        $conexionCentral = config('tenancy.database.central_connection');

        $resultado = DB::connection($conexionCentral)->transaction(function () use (
            $tenant,
            $validated,
            $stocks,
            $sucursalesActivas
        ) {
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

            // Mantener temporalmente el stock principal en la columna antigua.
            $sucursalPrincipal = $sucursalesActivas->firstWhere('principal', true);

            $validated['stock'] = $sucursalPrincipal
                ? (int) ($stocks[$sucursalPrincipal->id] ?? 0)
                : 0;

            // Guardar producto y stocks en la base de datos del tenant.
            DB::transaction(function () use ($validated, $stocks) {
                $producto = Producto::create($validated);

                $datosSucursales = [];

                foreach ($stocks as $sucursalId => $cantidad) {
                    $datosSucursales[$sucursalId] = [
                        'stock' => (int) $cantidad,
                    ];
                }

                $producto->sucursales()->sync($datosSucursales);
            });

            return [
                'estado' => 'creado',
            ];
        });

        if ($resultado['estado'] === 'sin_plan') {
            return back()->withInput()->with('swal', [
                'icon' => 'error',
                'title' => 'Plan no disponible',
                'text' => 'No se pudo verificar el plan de tu comercio. Contactá al administrador.',
            ]);
        }

        if ($resultado['estado'] === 'limite') {
            $limiteProductos = $resultado['limite'];

            return back()->withInput()->with('swal', [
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

        $sucursales = Sucursal::where('activa', true)
            ->orderByDesc('principal')
            ->orderBy('nombre')
            ->get();

        // Cargar todas las sucursales, incluidas las inactivas,
        // para conservar su información de stock.
        $producto->load('sucursales');

        return view('tenant.productos.edit', compact(
            'producto',
            'categorias',
            'proveedores',
            'sucursales'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Producto $producto)
    {
        $sucursalesActivas = Sucursal::where('activa', true)->get();

        $idsSucursales = $sucursalesActivas->pluck('id')->map(fn($id) => (int) $id)->all();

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
            'estado' => 'required|boolean',

            'stocks' => [
                'required',
                'array',
                function ($attribute, $value, $fail) use ($idsSucursales) {
                    $recibidos = array_map('intval', array_keys($value));

                    if (
                        array_diff($idsSucursales, $recibidos) ||
                        array_diff($recibidos, $idsSucursales)
                    ) {
                        $fail('Debés indicar el stock de todas las sucursales activas.');
                    }
                },
            ],
            'stocks.*' => 'required|integer|min:0',
        ], [
            'codigo.unique' => 'El código ya está en uso. Por favor, elegí otro.',
            'nombre.required' => 'El campo nombre es obligatorio.',
            'categoria_id.required' => 'Debés seleccionar una categoría.',
            'categoria_id.exists' => 'La categoría seleccionada no es válida.',
            'precio_compra.numeric' => 'El precio de compra debe ser un número válido.',
            'precio_venta.required' => 'El campo precio de venta es obligatorio.',
            'precio_venta.numeric' => 'El precio de venta debe ser un número válido.',
            'stocks.required' => 'Debés indicar el stock de las sucursales.',
            'stocks.*.integer' => 'El stock debe ser un número entero.',
            'stocks.*.min' => 'El stock no puede ser negativo.',
            'estado.required' => 'Debés seleccionar el estado del producto.',
            'estado.boolean' => 'El estado debe ser verdadero o falso.',
        ]);

        $stocks = $validated['stocks'];
        unset($validated['stocks']);

        $slugBase = Str::slug($request->nombre);

        // Actualizar el slug solamente si cambió el nombre.
        if ($producto->nombre !== $request->nombre) {
            $count = Producto::where('slug', 'like', $slugBase . '%')
                ->where('id', '!=', $producto->id)
                ->count();

            $validated['slug'] = $count > 0
                ? $slugBase . '-' . ($count + 1)
                : $slugBase;
        }

        $validated['precio_compra'] = $request->precio_compra ?? 0;

        DB::transaction(function () use ($producto, $validated, $stocks) {
            $producto->update($validated);

            $datosSucursales = [];

            foreach ($stocks as $sucursalId => $cantidad) {
                $datosSucursales[$sucursalId] = [
                    'stock' => (int) $cantidad,
                ];
            }

            // Actualiza o agrega las sucursales recibidas sin eliminar
            // las relaciones de sucursales inactivas.
            $producto->sucursales()->syncWithoutDetaching($datosSucursales);
        });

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
        $tieneCompras = DB::table('compra_detalles')
            ->where('producto_id', $producto->id)
            ->exists();

        $tieneVentas = DB::table('venta_detalles')
            ->where('producto_id', $producto->id)
            ->exists();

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

        $nombre = $producto->nombre;

        $producto->delete();

        return redirect()->route('productos.index')->with('swal', [
            'icon' => 'success',
            'title' => 'Producto eliminado',
            'text' => "El producto '{$nombre}' se eliminó correctamente.",
        ]);
    }
}
