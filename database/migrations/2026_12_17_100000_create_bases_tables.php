<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario de bases (Soporte Técnico): cada base con sus equipos y sus fotos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bases', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('coordenadas')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('base_equipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('base_id')->constrained('bases')->cascadeOnDelete();
            $table->string('tipo', 20); // antena, panel, controlador, inversor, bateria, otro
            $table->string('descripcion', 150)->nullable(); // marca y modelo
            $table->unsignedSmallInteger('cantidad')->default(1);
            $table->string('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('base_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('base_id')->constrained('bases')->cascadeOnDelete();
            $table->string('grupo', 20); // antena, paneles, baterias, otras
            $table->string('ruta'); // disco local (privado): bases/{base_id}/...
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_fotos');
        Schema::dropIfExists('base_equipos');
        Schema::dropIfExists('bases');
    }
};
