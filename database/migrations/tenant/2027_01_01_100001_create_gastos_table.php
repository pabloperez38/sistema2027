<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_gasto_id')->constrained('categorias_gastos');
            $table->foreignId('sucursal_id')->constrained('sucursales');
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->date('fecha_vencimiento')->nullable();
            $table->string('concepto', 255);
            $table->string('numero_comprobante', 100)->nullable();
            $table->text('observaciones')->nullable();
            $table->decimal('importe_total', 12, 2);
            $table->string('estado', 20)->default('pendiente');
            $table->timestamps();

            $table->index(['sucursal_id', 'fecha']);
            $table->index(['sucursal_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
