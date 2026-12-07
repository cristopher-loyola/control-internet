<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos que registra Soporte Técnico al terminar una instalación:
 * MAC, IP (opcional), quién la hizo y quién la capturó.
 * La ubicación se guarda en la columna existente `coordenadas` ("lat,lng").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->string('mac', 17)->nullable()->after('usuario_id');
            $table->string('ip', 45)->nullable()->after('mac');
            // Persona de la lista de cortadores; si se borra de la lista, queda el nombre en `instalador`.
            $table->foreignId('cortador_id')->nullable()->after('coordenadas')->constrained('cortadores')->nullOnDelete();
            $table->string('instalador')->nullable()->after('cortador_id');
            // Usuario del sistema que capturó el registro.
            $table->foreignId('registrado_por')->nullable()->after('instalador')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropConstrainedForeignId('cortador_id');
            $table->dropColumn(['mac', 'ip', 'instalador']);
        });
    }
};
