<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puntos_venta', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sucursal_id')
                ->constrained('sucursales')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('numero');
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);

            $table->timestamps();

            // Un número de punto de venta no puede repetirse
            // dentro del mismo comercio.
            $table->unique('numero');

            $table->index('sucursal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('puntos_venta');
    }
};
