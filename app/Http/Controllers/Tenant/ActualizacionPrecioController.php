<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Proveedor;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActualizacionPrecioController extends Controller
{
    public function index()
    {
        $proveedores = Proveedor::orderBy('nombre')->get();
        $categorias = Categoria::orderBy('nombre')->get();

        return view('tenant.actualizacion-precios.index', compact(
            'proveedores',
            'categorias'
        ));
    }

    private function validar(Request $request)
    {
        return $request->validate([
            'alcance' => 'required|in:proveedor,categoria,todos',

            'proveedor_id' => [
                'required_if:alcance,proveedor',
                'nullable',
                'exists:proveedores,id'
            ],

            'categoria_id' => [
                'required_if:alcance,categoria',
                'nullable',
                'exists:categorias,id'
            ],

            'operacion' => 'required|in:aumentar,disminuir',
            'porcentaje' => 'required|numeric|gt:0|lte:100',
        ]);
    }

    private function consultaProductos(array $datos)
    {
        $productos = Producto::query();

        if ($datos['alcance'] === 'proveedor') {
            $productos->where('proveedor_id', $datos['proveedor_id']);
        }

        if ($datos['alcance'] === 'categoria') {
            $productos->where('categoria_id', $datos['categoria_id']);
        }

        return $productos;
    }

    private function obtenerFactor(array $datos)
    {
        return $datos['operacion'] === 'aumentar'
            ? 1 + ($datos['porcentaje'] / 100)
            : 1 - ($datos['porcentaje'] / 100);
    }

    public function previsualizar(Request $request)
    {
        $datos = $this->validar($request);

        $factor = $this->obtenerFactor($datos);

        $productos = $this->consultaProductos($datos)
            ->join(
                'lista_precio_producto',
                'productos.id',
                '=',
                'lista_precio_producto.producto_id'
            )
            ->join(
                'listas_precios',
                'lista_precio_producto.lista_precio_id',
                '=',
                'listas_precios.id'
            )
            ->select(
                'productos.id as producto_id',
                'productos.nombre as producto',
                'listas_precios.id as lista_precio_id',
                'listas_precios.nombre as lista_precio',
                'lista_precio_producto.precio as precio_actual'
            )
            ->orderBy('productos.nombre')
            ->orderBy('listas_precios.nombre')
            ->get();

        $productos->transform(function ($item) use ($factor) {
            $item->precio_nuevo = round(
                (float) $item->precio_actual * $factor,
                2
            );

            return $item;
        });

        $proveedores = Proveedor::orderBy('nombre')->get();
        $categorias = Categoria::orderBy('nombre')->get();

        return view('tenant.actualizacion-precios.index', compact(
            'proveedores',
            'categorias',
            'productos',
            'datos'
        ));
    }

    public function actualizar(Request $request)
    {
        $datos = $this->validar($request);

        $factor = $this->obtenerFactor($datos);

        $productoIds = $this->consultaProductos($datos)
            ->select('id');

        $cantidad = DB::table('lista_precio_producto')
            ->whereIn('producto_id', $productoIds)
            ->count();

        DB::transaction(function () use ($productoIds, $factor) {
            DB::table('lista_precio_producto')
                ->whereIn('producto_id', $productoIds)
                ->update([
                    'precio' => DB::raw(
                        'ROUND(precio * ' . (float) $factor . ', 2)'
                    ),
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('actualizacion-precios.index')
            ->with(
                'success',
                "Se actualizaron {$cantidad} precios correctamente en todas las listas."
            );
    }
}
