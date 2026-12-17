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
        'numero_servicio_pendiente',
        'fecha_instalacion',
        'mac',
        'ip',
        'fecha_contratacion',
        'descripcion',
        'coordenadas',
        'coordenadas_nap', // caja NAP de la que sale el cliente (opcional)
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
     * Número de servicio del cliente; si aún no está dado de alta, el que capturó el técnico.
     */
    public function numeroServicio(): ?int
    {
        $numero = $this->usuario?->numero_servicio ?? $this->numero_servicio_pendiente;

        return $numero !== null ? (int) $numero : null;
    }

    /**
     * Sin cliente todavía: espera a que se dé de alta uno con `numero_servicio_pendiente`.
     */
    public function enEspera(): bool
    {
        return $this->usuario_id === null;
    }

    /**
     * Números de un rango que ya tienen una instalación esperando el alta del cliente
     * (no se ofrecen como «disponibles» en Admin ni en Pagos).
     */
    public static function numerosEnEspera(int $inicio, int $fin): array
    {
        return static::whereNull('usuario_id')
            ->whereBetween('numero_servicio_pendiente', [$inicio, $fin])
            ->distinct()
            ->pluck('numero_servicio_pendiente')
            ->map(fn ($numero) => (int) $numero)
            ->all();
    }

    /**
     * Datos con los que se llena la ventana «Editar instalación».
     * Usa las relaciones usuario e instaladores (cárgalas antes con with() en listas).
     */
    public function datosEdicion(): array
    {
        return [
            'id' => $this->id,
            'numero' => (string) ($this->numeroServicio() ?? ''),
            'fecha' => $this->fecha_instalacion ? \Illuminate\Support\Carbon::parse($this->fecha_instalacion)->toDateString() : '',
            'mac' => $this->mac ?? '',
            'ip' => $this->ip ?? '',
            'coordenadas' => $this->coordenadas ? str_replace(',', ', ', $this->coordenadas) : '',
            'coordenadas_nap' => $this->coordenadas_nap ? str_replace(',', ', ', $this->coordenadas_nap) : '',
            'instaladores' => $this->instaladores->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'etiqueta' => ($this->numeroServicio() ?? '—') . ' · ' . ($this->enEspera()
                ? 'En espera de registro'
                : ($this->usuario?->nombre_cliente ?? 'Cliente no encontrado')),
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
