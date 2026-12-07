<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Instalacion extends Model
{
    use HasFactory;

    protected $table = 'instalaciones';

    protected $fillable = [
        'usuario_id',
        'mac',
        'ip',
        'fecha_contratacion',
        'descripcion',
        'coordenadas',
        'instalador',
        'registrado_por',
        'foto',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Usuario del sistema que capturó el registro.
     */
    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /**
     * Personas que hicieron la instalación (puede ser más de una).
     */
    public function instaladores()
    {
        return $this->belongsToMany(Instalador::class, 'instalacion_instalador');
    }
}
