<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        static $categoriaIds = null;
        static $nombres = null;

        // Obtener categorías existentes una sola vez.
        $categoriaIds ??= Categoria::pluck('id')->toArray();

        if (empty($categoriaIds)) {
            throw new \RuntimeException(
                'Primero debes cargar las categorías.'
            );
        }

        // Productos disponibles.
        $productos = [
            'Arroz', 'Fideos', 'Harina', 'Azúcar', 'Sal',
            'Aceite', 'Vinagre', 'Mayonesa', 'Ketchup',
            'Mostaza', 'Yerba Mate', 'Café', 'Té',
            'Leche', 'Yogur', 'Queso', 'Manteca',
            'Dulce de Leche', 'Galletitas', 'Alfajores',
            'Chocolate', 'Caramelos', 'Chupetines',
            'Gaseosa', 'Agua Mineral', 'Jugo',
            'Cerveza sin alcohol', 'Pan Lactal',
            'Pan de Hamburguesa', 'Pan de Pancho',
            'Tomate', 'Arvejas', 'Choclo', 'Atún',
            'Duraznos en Almíbar', 'Puré de Tomate',
            'Lentejas', 'Porotos', 'Polenta',
            'Mayonesa Light', 'Jabón en Polvo',
            'Detergente', 'Lavandina', 'Suavizante',
            'Jabón de Tocador', 'Shampoo',
            'Acondicionador', 'Pasta Dental',
            'Papel Higiénico', 'Servilletas',
            'Toallas de Papel', 'Desodorante',
            'Crema Corporal', 'Esponja',
            'Lavavajillas', 'Alimento para Perros',
            'Alimento para Gatos', 'Pañales',
            'Pilas', 'Velas'
        ];

        // Marcas.
        $marcas = [
            'Tradicional', 'Clásico', 'Premium',
            'Don Juan', 'Del Campo', 'La Estancia',
            'Selecto', 'El Molino', 'Natural',
            'Familiar', 'Especial', 'Económico'
        ];

        // Presentaciones.
        $presentaciones = [
            '250 g', '500 g', '1 kg', '2 kg',
            '250 ml', '500 ml', '1 litro',
            '1,5 litros', '2 litros', '3 litros'
        ];

        // Construir catálogo de combinaciones.
        if ($nombres === null) {
            $nombres = [];

            foreach ($productos as $producto) {
                foreach ($marcas as $marca) {
                    foreach ($presentaciones as $presentacion) {
                        $nombres[] = "$producto $marca $presentacion";
                    }
                }
            }
        }

        $nombre = fake()->unique()->randomElement($nombres);

        $precioCompra = fake()->randomFloat(2, 100, 5000);

        $precioVenta = round(
            $precioCompra * fake()->randomFloat(2, 1.15, 1.60),
            2
        );

        return [
            'codigo' => fake()->unique()->numerify('PROD-######'),
            'nombre' => $nombre,
            'slug' => Str::slug($nombre),
            'proveedor_id' => 1,
            'categoria_id' => fake()->randomElement($categoriaIds),
            'precio_compra' => $precioCompra,
            'precio_venta' => $precioVenta,
            'stock' => fake()->numberBetween(0, 200),
            'estado' => fake()->boolean(95),
        ];
    }
}
