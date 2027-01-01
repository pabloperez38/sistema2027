<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            // Las compras previas quedan históricas; solo las nuevas participan en CxP.
            $table->boolean('gestionar_pagos')->default(false)->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('gestionar_pagos');
        });
    }
};
