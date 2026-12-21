
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('sucursal_id')
                ->nullable()
                ->constrained('sucursales')
                ->restrictOnDelete();
        });

        $sucursalPrincipal = DB::table('sucursales')
            ->where('principal', true)
            ->value('id');

        if ($sucursalPrincipal) {
            DB::table('compras')
                ->whereNull('sucursal_id')
                ->update(['sucursal_id' => $sucursalPrincipal]);
        }
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sucursal_id');
        });
    }
};
