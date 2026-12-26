<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_arca', function (Blueprint $table) {
            $table->id();
            $table->string('cuit', 11);
            $table->longText('certificado');
            $table->longText('clave_privada');
            $table->enum('ambiente', ['homologacion', 'produccion'])
                ->default('homologacion');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_arca');
    }
};
