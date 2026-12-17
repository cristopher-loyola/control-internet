<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Base de la red (inventario de Soporte Técnico): sus equipos y sus fotos. */
class Base extends Model
{
    protected $table = 'bases';

    protected $fillable = [
        'nombre',
        'coordenadas', // "lat,lng" (opcional)
        'notas',
    ];

    public function equipos(): HasMany
    {
        return $this->hasMany(BaseEquipo::class);
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(BaseFoto::class);
    }

    /**
     * Piezas por tipo, en el orden de BaseEquipo::TIPOS: "3 antenas · 4 paneles solares".
     */
    public function resumenEquipos(): string
    {
        $porTipo = $this->equipos->groupBy('tipo')->map->sum('cantidad');

        return collect(BaseEquipo::TIPOS)
            ->filter(fn ($nombres, $tipo) => $porTipo->has($tipo))
            ->map(fn ($nombres, $tipo) => $porTipo[$tipo] . ' ' . mb_strtolower($porTipo[$tipo] == 1 ? $nombres[0] : $nombres[1]))
            ->implode(' · ');
    }
}
