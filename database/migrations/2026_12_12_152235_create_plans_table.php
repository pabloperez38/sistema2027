
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();

            // Información general
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->text('descripcion')->nullable();

            // Precios y facturación
            $table->decimal('precio', 10, 2)->default(0);
            $table->enum('intervalo', ['mensual', 'anual'])->default('mensual');

            // Límites de recursos (NULL = ilimitado)
            $table->unsignedInteger('limite_productos')->nullable();
            $table->unsignedInteger('limite_categorias')->nullable();

            // Características adicionales
            $table->string('color')->default('primary');
            $table->boolean('soporte_whatsapp')->default(false);
            $table->boolean('dominio_personalizado')->default(false);
            $table->boolean('destacado')->default(false);
            $table->boolean('activo')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planes');
    }
};
