<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_arca', function (Blueprint $table) {
            $table->string('condicion_fiscal')->nullable()->after('cuit');

            $table->string('tipo_persona', 20)->nullable()->after('condicion_fiscal');

            $table->json('datos_padron')->nullable()->after('tipo_persona');

            $table->timestamp('padron_consultado_at')->nullable()->after('datos_padron');
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_arca', function (Blueprint $table) {
            $table->dropColumn([
                'condicion_fiscal',
                'tipo_persona',
                'datos_padron',
                'padron_consultado_at',
            ]);
        });
    }
};
