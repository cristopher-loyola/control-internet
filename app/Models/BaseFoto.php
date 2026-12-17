<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaseFoto extends Model
{
    protected $table = 'base_fotos';

    public const GRUPOS = [
        'antena' => 'Antena',
        'paneles' => 'Paneles',
        'baterias' => 'Baterías',
        'otras' => 'Otras',
    ];

    protected $fillable = [
        'grupo',
        'ruta', // disco local (privado): se sirve con sesión iniciada
    ];

    public function base(): BelongsTo
    {
        return $this->belongsTo(Base::class);
    }
}
