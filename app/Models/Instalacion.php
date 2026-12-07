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
        'instalador_id',
        'instalador',
        'registrado_por',
        'foto',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function instaladorAsignado()
    {
        return $this->belongsTo(Instalador::class, 'instalador_id');
    }
}
