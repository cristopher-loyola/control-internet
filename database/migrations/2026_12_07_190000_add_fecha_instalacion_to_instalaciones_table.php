<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Día en que se hizo la instalación (puede ser anterior al día en que se capturó).
 * Las instalaciones ya registradas toman el día de su captura.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->date('fecha_instalacion')->nullable()->after('usuario_id');
        });

        DB::table('instalaciones')
            ->whereNull('fecha_instalacion')
            ->whereNotNull('created_at')
            ->update(['fecha_instalacion' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropColumn('fecha_instalacion');
        });
    }
};
