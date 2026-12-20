<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Categoria;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Almacén',
            'Bebidas',
            'Lácteos',
            'Carnes y Embutidos',
            'Panadería',
            'Galletitas y Golosinas',
            'Frutas y Verduras',
            'Limpieza',
            'Higiene Personal',
            'Perfumería',
            'Congelados',
            'Conservas y Enlatados',
            'Pastas y Harinas',
            'Aceites y Condimentos',
            'Mascotas',
        ];

        foreach ($categorias as $nombre) {
            Categoria::firstOrCreate(
                ['nombre' => $nombre],
                [
                    'slug' => \Illuminate\Support\Str::slug($nombre),
                    'estado' => true,
                ]
            );
        }
    }
}
