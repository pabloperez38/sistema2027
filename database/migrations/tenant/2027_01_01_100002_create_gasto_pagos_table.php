<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gasto_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gasto_id')->constrained('gastos');
            $table->foreignId('sucursal_id')->constrained('sucursales');
            $table->foreignId('caja_apertura_id')->constrained('caja_aperturas');
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->string('medio_pago', 30);
            $table->decimal('monto', 12, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['gasto_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gasto_pagos');
    }
};
