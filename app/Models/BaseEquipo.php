<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaseEquipo extends Model
{
    protected $table = 'base_equipos';

    /** tipo => [singular, plural] */
    public const TIPOS = [
        'antena' => ['Antena', 'Antenas'],
        'panel' => ['Panel solar', 'Paneles solares'],
        'controlador' => ['Controlador', 'Controladores'],
        'inversor' => ['Inversor', 'Inversores'],
        'bateria' => ['Batería', 'Baterías'],
        'otro' => ['Otro', 'Otros'],
    ];

    protected $fillable = [
        'tipo',
        'descripcion', // marca y modelo
        'cantidad',
        'notas',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    public function base(): BelongsTo
    {
        return $this->belongsTo(Base::class);
    }
}
