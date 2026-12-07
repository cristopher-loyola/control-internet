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
        'fecha_instalacion',
        'mac',
        'ip',
        'fecha_contratacion',
        'descripcion',
        'coordenadas',
        'instalador',
        'registrado_por',
        'foto',
    ];

    /**
     * Día de la instalación como dd/mm/aaaa. Sin cast `date` a propósito: ese cast guarda "aaaa-mm-dd 00:00:00".
     */
    public function fechaInstalacionTexto(): ?string
    {
        return $this->fecha_instalacion
            ? \Illuminate\Support\Carbon::parse($this->fecha_instalacion)->format('d/m/Y')
            : null;
    }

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
