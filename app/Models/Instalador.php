<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Persona que hace instalaciones (lista propia de Soporte Técnico, separada de los cortadores).
 */
class Instalador extends Model
{
    protected $table = 'instaladores';

    protected $fillable = [
        'nombre',
    ];

    public function instalaciones()
    {
        return $this->belongsToMany(Instalacion::class, 'instalacion_instalador');
    }
}
