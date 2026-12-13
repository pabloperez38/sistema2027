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

    public function previsualizar(Request $request)
    {
        $datos = $this->validar($request);

        $factor = $datos['operacion'] === 'aumentar'
            ? 1 + ($datos['porcentaje'] / 100)
            : 1 - ($datos['porcentaje'] / 100);

        $productos = $this->consultaProductos($datos)
            ->get(['id', 'nombre', 'precio_venta']);

        $productos->transform(function ($producto) use ($factor) {
            $producto->precio_nuevo = round(
                (float) $producto->precio_venta * $factor,
                2
            );

            return $producto;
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

        $factor = $datos['operacion'] === 'aumentar'
            ? 1 + ($datos['porcentaje'] / 100)
            : 1 - ($datos['porcentaje'] / 100);

        $productos = $this->consultaProductos($datos);

        $cantidad = $productos->count();

        DB::transaction(function () use ($productos, $factor) {
            $productos->update([
                'precio_venta' => DB::raw(
                    'ROUND(precio_venta * ' . (float) $factor . ', 2)'
                ),
            ]);
        });

        return redirect()
            ->route('actualizacion-precios.index')
            ->with('success', "Se actualizaron {$cantidad} productos correctamente.");
    }
}
