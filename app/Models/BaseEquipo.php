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
        'enlace_compra', // dónde se compró
        'ficha_ruta', // ficha técnica en el disco local (privado)
        'ficha_nombre', // nombre original de la ficha
        'foto_ruta', // foto del equipo en el disco local (privado)
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    /** "www.mercadolibre.com.mx/..." → "mercadolibre.com.mx" */
    public function sitioCompra(): ?string
    {
        $host = $this->enlace_compra ? parse_url($this->enlace_compra, PHP_URL_HOST) : null;

        return $host ? preg_replace('/^www\./', '', $host) : null;
    }

    public function base(): BelongsTo
    {
        return $this->belongsTo(Base::class);
    }
}
