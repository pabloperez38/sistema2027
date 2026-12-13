<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Desactivar temporalmente las claves foráneas.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Eliminar productos y categorías.
        Producto::truncate();
        Categoria::truncate();

        // Reactivar las claves foráneas.
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Crear las 15 categorías.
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
            Categoria::create([
                'nombre' => $nombre,
                'slug' => \Illuminate\Support\Str::slug($nombre),
                'estado' => true,
            ]);
        }

        // Generar nuevamente 1000 productos.
        Producto::factory()->count(1000)->create();
    }
}