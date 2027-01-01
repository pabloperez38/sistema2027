<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_stock', function (Blueprint $table) {
            $table->id();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            $table->foreignId('sucursal_id')
                ->constrained('sucursales')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('tipo', 50);
            $table->string('sentido', 10);
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('stock_anterior');
            $table->unsignedInteger('stock_posterior');

            $table->nullableMorphs('referencia');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['producto_id', 'sucursal_id', 'created_at'], 'mov_stock_producto_sucursal_fecha_idx');
            $table->index(['sucursal_id', 'tipo', 'created_at'], 'mov_stock_sucursal_tipo_fecha_idx');
        });

        // Crear un saldo inicial histórico sin modificar las existencias actuales.
        DB::table('sucursal_producto')
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->chunk(500, function ($stocks) {
                $fecha = now();

                $movimientos = $stocks->map(function ($stock) use ($fecha) {
                    return [
                        'producto_id' => $stock->producto_id,
                        'sucursal_id' => $stock->sucursal_id,
                        'user_id' => null,
                        'tipo' => 'saldo_inicial',
                        'sentido' => 'entrada',
                        'cantidad' => $stock->stock,
                        'stock_anterior' => 0,
                        'stock_posterior' => $stock->stock,
                        'referencia_type' => null,
                        'referencia_id' => null,
                        'observaciones' => 'Saldo existente al habilitar el historial de movimientos.',
                        'created_at' => $fecha,
                        'updated_at' => $fecha,
                    ];
                })->all();

                DB::table('movimientos_stock')->insert($movimientos);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
    }
};
