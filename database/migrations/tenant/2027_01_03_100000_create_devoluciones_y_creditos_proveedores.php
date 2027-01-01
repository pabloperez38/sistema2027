<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra_devoluciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->unique()->constrained('compras')->restrictOnDelete();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('caja_apertura_id')->nullable()->constrained('caja_aperturas')->restrictOnDelete();
            $table->date('fecha');
            $table->string('medio_pago', 30)->nullable();
            $table->decimal('monto_devuelto', 12, 2)->default(0);
            $table->decimal('credito_generado', 12, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('proveedor_creditos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('compra_id')->constrained('compras')->restrictOnDelete();
            $table->foreignId('compra_devolucion_id')->unique()->constrained('compra_devoluciones')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->decimal('monto', 12, 2);
            $table->decimal('saldo', 12, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['proveedor_id', 'saldo']);
        });

        Schema::create('proveedor_credito_aplicaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_credito_id')->constrained('proveedor_creditos')->restrictOnDelete();
            $table->foreignId('compra_id')->constrained('compras')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha');
            $table->decimal('monto', 12, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['compra_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedor_credito_aplicaciones');
        Schema::dropIfExists('proveedor_creditos');
        Schema::dropIfExists('compra_devoluciones');
    }
};
