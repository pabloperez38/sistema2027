
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sucursal_id')
                ->constrained('sucursales')
                ->restrictOnDelete();

            $table->string('nombre')->default('Caja principal');
            $table->boolean('estado')->default(true);
            $table->timestamps();

            $table->unique(['sucursal_id', 'nombre']);
        });

        // Crear la caja principal de la sucursal principal.
        $sucursal = DB::table('sucursales')
            ->where('principal', true)
            ->first();

        if ($sucursal) {
            DB::table('cajas')->insert([
                'sucursal_id' => $sucursal->id,
                'nombre' => 'Caja principal',
                'estado' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
