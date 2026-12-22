
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('telefono')->nullable();
            $table->string('direccion')->nullable();
            $table->boolean('es_consumidor_final')->default(false);

            $table->foreignId('lista_precio_id')
                ->nullable()
                ->constrained('listas_precios')
                ->nullOnDelete();

            $table->timestamps();
        });

        $listaMinorista = DB::table('listas_precios')
            ->where('nombre', 'Minorista')
            ->first();

        DB::table('clientes')->insert([
            'nombre' => 'Consumidor Final',
            'es_consumidor_final' => true,
            'lista_precio_id' => $listaMinorista->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
