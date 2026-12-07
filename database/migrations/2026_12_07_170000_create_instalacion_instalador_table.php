<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Una instalación puede hacerla más de una persona.
 * La relación pasa de `instalaciones.instalador_id` a la tabla `instalacion_instalador`.
 * `instalaciones.instalador` guarda los nombres ("Ana López, Luis Torres") y se conserva
 * aunque después se quite a alguien de la lista.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instalacion_instalador', function (Blueprint $table) {
            $table->foreignId('instalacion_id')->constrained('instalaciones')->cascadeOnDelete();
            $table->foreignId('instalador_id')->constrained('instaladores')->cascadeOnDelete();
            $table->primary(['instalacion_id', 'instalador_id']);
        });

        // Las instalaciones ya registradas conservan a su instalador.
        $existentes = DB::table('instalaciones')->whereNotNull('instalador_id')->get(['id', 'instalador_id']);
        foreach ($existentes as $fila) {
            DB::table('instalacion_instalador')->insert(['instalacion_id' => $fila->id, 'instalador_id' => $fila->instalador_id]);
        }

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instalador_id');
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->foreignId('instalador_id')->nullable()->after('coordenadas')->constrained('instaladores')->nullOnDelete();
        });

        // Al volver a un solo instalador se queda el primero de cada instalación.
        $relaciones = DB::table('instalacion_instalador')->orderBy('instalador_id')->get()->groupBy('instalacion_id');
        foreach ($relaciones as $instalacionId => $filas) {
            DB::table('instalaciones')->where('id', $instalacionId)->update(['instalador_id' => $filas->first()->instalador_id]);
        }

        Schema::dropIfExists('instalacion_instalador');
    }
};
