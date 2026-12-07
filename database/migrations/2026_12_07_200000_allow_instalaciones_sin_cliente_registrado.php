<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Se instala antes de que el cliente exista en el sistema (Rayón lo da de alta días o semanas después).
 * La instalación se guarda con el número de servicio que tendrá (`numero_servicio_pendiente`) y sin
 * `usuario_id`; cuando se da de alta un cliente con ese número, la instalación se une sola a él.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
        });

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable()->change();
            $table->unsignedBigInteger('numero_servicio_pendiente')->nullable()->after('usuario_id')->index();
            $table->foreign('usuario_id')->references('id')->on('usuarios');
        });
    }

    public function down(): void
    {
        if (DB::table('instalaciones')->whereNull('usuario_id')->exists()) {
            throw new RuntimeException('Hay instalaciones sin cliente registrado: vincúlalas o elimínalas antes de revertir.');
        }

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
            $table->dropIndex(['numero_servicio_pendiente']);
            $table->dropColumn('numero_servicio_pendiente');
        });

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable(false)->change();
            $table->foreign('usuario_id')->references('id')->on('usuarios');
        });
    }
};
