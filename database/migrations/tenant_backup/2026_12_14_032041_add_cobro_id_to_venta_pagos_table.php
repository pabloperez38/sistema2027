<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venta_pagos', function (Blueprint $table) {
            $table->foreignId('cobro_id')
                ->nullable()
                ->after('venta_id')
                ->constrained('cobros')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('venta_pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cobro_id');
        });
    }
};
