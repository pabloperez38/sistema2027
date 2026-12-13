<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {

            // Plan contratado por el comercio
            $table->foreignId('plan_id')
                ->nullable()
                ->constrained('planes')
                ->restrictOnDelete();

            // Estado de la suscripción
            $table->string('estado_suscripcion')
                ->default('prueba_gratis');

            // Vigencia de la suscripción
            $table->date('fecha_inicio_suscripcion')->nullable();
            $table->date('fecha_fin_suscripcion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {

            $table->dropForeign(['plan_id']);

            $table->dropColumn([
                'plan_id',
                'estado_suscripcion',
                'fecha_inicio_suscripcion',
                'fecha_fin_suscripcion',
            ]);
        });
    }
};
