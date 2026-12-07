<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los instaladores pasan a ser una lista propia de Soporte Técnico,
 * separada de los cortadores de Cortes («¿Quién cortó?»).
 *
 * Las instalaciones ya registradas conservan a su instalador: cada nombre usado
 * se agrega a la nueva lista y la instalación queda ligada a él.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instaladores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->timestamps();
        });

        Schema::table('instalaciones', function (Blueprint $table) {
            // Si se borra a alguien de la lista, su nombre sigue en `instalador`.
            $table->foreignId('instalador_id')->nullable()->after('coordenadas')->constrained('instaladores')->nullOnDelete();
        });

        $ahora = now();
        $nombres = DB::table('instalaciones')->whereNotNull('instalador')->distinct()->pluck('instalador');
        foreach ($nombres as $nombre) {
            $id = DB::table('instaladores')->insertGetId(['nombre' => $nombre, 'created_at' => $ahora, 'updated_at' => $ahora]);
            DB::table('instalaciones')->where('instalador', $nombre)->update(['instalador_id' => $id]);
        }

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cortador_id');
        });
    }

    public function down(): void
    {
        Schema::table('instalaciones', function (Blueprint $table) {
            $table->foreignId('cortador_id')->nullable()->after('coordenadas')->constrained('cortadores')->nullOnDelete();
        });

        // Se vuelve a ligar con la lista de cortadores cuando el nombre coincide.
        foreach (DB::table('cortadores')->get(['id', 'nombre']) as $cortador) {
            DB::table('instalaciones')->where('instalador', $cortador->nombre)->update(['cortador_id' => $cortador->id]);
        }

        Schema::table('instalaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instalador_id');
        });

        Schema::dropIfExists('instaladores');
    }
};
