<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferencia_detalles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('transferencia_id')
                ->constrained('transferencias')
                ->cascadeOnDelete();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad');

            $table->timestamps();

            $table->index(['producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencia_detalles');
    }
};
