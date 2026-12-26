<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes_fiscales', function (Blueprint $table) {
            $table->id();

            // Relaciones
            $table->foreignId('venta_id')
                ->constrained('ventas')
                ->restrictOnDelete();

            $table->foreignId('punto_venta_id')
                ->constrained('puntos_venta')
                ->restrictOnDelete();

            // Identificación del comprobante ARCA
            // 11 = Factura C
            // 13 = Nota de Crédito C
            $table->unsignedSmallInteger('tipo_comprobante')->default(11);
            $table->unsignedInteger('numero_comprobante')->nullable();

            // Datos técnicos requeridos por WSFE
            // 1 = Productos
            // 2 = Servicios
            // 3 = Productos y Servicios
            $table->unsignedSmallInteger('concepto')->default(1);

            // 99 = Consumidor Final
            // 96 = DNI
            // 80 = CUIT
            $table->unsignedSmallInteger('documento_tipo')->default(99);
            $table->string('documento_numero', 20)->nullable();

            $table->date('fecha_emision');

            // Datos históricos del receptor
            $table->string('receptor_nombre', 150);
            $table->string('receptor_tipo_documento', 10)->nullable();
            $table->string('receptor_numero_documento', 20)->nullable();

            // Importes
            $table->decimal('importe_total', 12, 2);

            // Estado interno del proceso
            $table->string('estado', 30)->default('pendiente');

            // Respuesta de ARCA
            $table->string('cae', 20)->nullable();
            $table->date('cae_vencimiento')->nullable();
            $table->string('resultado_arca', 5)->nullable();
            $table->text('observaciones_arca')->nullable();
            $table->text('qr')->nullable();

            // Idempotencia
            $table->string('clave_idempotencia', 100)->unique();

            // Auditoría y recuperación
            $table->json('datos_solicitud')->nullable();
            $table->json('respuesta_arca')->nullable();

            $table->timestamps();

            // Evitar números duplicados por punto de venta y tipo
            $table->unique(
                [
                    'punto_venta_id',
                    'tipo_comprobante',
                    'numero_comprobante',
                ],
                'comprobante_fiscal_numero_unique'
            );

            $table->index(['venta_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobantes_fiscales');
    }
};
