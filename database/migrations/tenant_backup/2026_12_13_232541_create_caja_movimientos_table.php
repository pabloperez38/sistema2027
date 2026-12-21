<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id();

            $table->foreignId('caja_apertura_id')
                ->constrained('caja_aperturas')
                ->restrictOnDelete();

            $table->string('tipo'); // ingreso o egreso
            $table->string('concepto');
            $table->string('medio_pago')->nullable();

            $table->decimal('monto', 12, 2);

            $table->string('referencia_tipo')->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();

            $table->text('observaciones')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_movimientos');
    }
};
