<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estaciones (Soporte Técnico): una foto por equipo (en lugar del apartado de fotos de la estación).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('base_equipos', function (Blueprint $table) {
            $table->string('foto_ruta')->nullable()->after('ficha_nombre'); // disco local (privado): bases/{base_id}/fotos/...
        });
    }

    public function down(): void
    {
        Schema::table('base_equipos', function (Blueprint $table) {
            $table->dropColumn('foto_ruta');
        });
    }
};
