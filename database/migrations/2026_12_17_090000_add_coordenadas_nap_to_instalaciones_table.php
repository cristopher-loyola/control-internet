<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ubicación de la caja NAP de la que sale el cliente ("lat,lng", como `coordenadas`).
 * Opcional: los clientes de antena no tienen caja NAP y las instalaciones anteriores no la tienen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->string('coordenadas_nap')->nullable()->after('coordenadas');
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropColumn('coordenadas_nap');
        });
    }
};
