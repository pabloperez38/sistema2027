<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Cliente;

class ConsumidorFinalSeeder extends Seeder
{
    public function run(): void
    {
        Cliente::firstOrCreate(
            ['es_consumidor_final' => true],
            [
                'nombre' => 'Consumidor Final',
                'telefono' => null,
                'direccion' => null,
            ]
        );
    }
}
