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
     * La instalación más reciente primero; sin fecha de instalación cuenta el día en que se capturó.
     */
    public function scopeMasRecientePrimero($consulta)
    {
        return $consulta->orderByRaw('COALESCE(fecha_instalacion, DATE(created_at)) DESC')->orderByDesc('id');
    }

    /**
     * Datos con los que se llena la ventana «Editar instalación».
     * Usa las relaciones usuario e instaladores (cárgalas antes con with() en listas).
     */
    public function datosEdicion(): array
    {
        return [
            'id' => $this->id,
            'numero' => (string) ($this->usuario?->numero_servicio ?? ''),
            'fecha' => $this->fecha_instalacion ? \Illuminate\Support\Carbon::parse($this->fecha_instalacion)->toDateString() : '',
            'mac' => $this->mac ?? '',
            'ip' => $this->ip ?? '',
            'coordenadas' => $this->coordenadas ? str_replace(',', ', ', $this->coordenadas) : '',
            'instaladores' => $this->instaladores->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'etiqueta' => ($this->usuario?->numero_servicio ?? '—') . ' · ' . ($this->usuario?->nombre_cliente ?? 'Cliente no encontrado'),
        ];
    }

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
