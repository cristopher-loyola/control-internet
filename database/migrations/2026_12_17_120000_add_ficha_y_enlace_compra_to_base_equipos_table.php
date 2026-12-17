<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estaciones (Soporte Técnico): ficha técnica (archivo) y enlace de dónde se compró cada equipo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('base_equipos', function (Blueprint $table) {
            $table->string('enlace_compra', 500)->nullable()->after('notas');
            $table->string('ficha_ruta')->nullable()->after('enlace_compra'); // disco local (privado): bases/{base_id}/fichas/...
            $table->string('ficha_nombre')->nullable()->after('ficha_ruta'); // nombre original del archivo
        });
    }

    public function down(): void
    {
        Schema::table('base_equipos', function (Blueprint $table) {
            $table->dropColumn(['enlace_compra', 'ficha_ruta', 'ficha_nombre']);
        });
    }
};
