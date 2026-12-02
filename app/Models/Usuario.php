<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Factura;

class Usuario extends Model
{
    use HasFactory;

    protected $table = 'usuarios';

    protected $fillable = [
        'numero_servicio',
        'nombre_cliente',
        'domicilio',
        'telefono',
        'zona',
        'ip',
        'mac',
        'comunidad',
        'uso',
        'tecnologia',
        'dispositivo',
        'megas',
        'tarifa',
        'paquete',
        'ip_servicio',
        'olt_ubicado',
        'estado_id',
        'estatus_servicio_id',
        'servicio_id',
        'fecha_contratacion',
        'primer_pago',
        'primer_pago_periodo',
        'primer_pago_vencimiento',
        'numero_servicio_anterior',
        'cortador_id',
        'estado_corte',
        'fecha_corte',
        'adeudo_descripcion',
        'adeudo_monto',
        'proximo_pago',
        'proximo_pago_monto',
        'proximo_pago_factura_id',
    ];

    public function estado()
    {
        return $this->belongsTo(Estado::class);
    }

    public function estatusServicio()
    {
        return $this->belongsTo(EstatusServicio::class, 'estatus_servicio_id');
    }

    public function cortador()
    {
        return $this->belongsTo(Cortador::class, 'cortador_id');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'usuario_id');
    }

    /**
     * Columnas donde se captura la dirección (colonia, comunidad o zona).
     */
    public const COLUMNAS_DIRECCION = ['domicilio', 'comunidad', 'zona'];

    /**
     * Filtro por dirección: busca el texto en domicilio, comunidad o zona
     * (ej. "Pozo Hondo"). No distingue mayúsculas ni acentos.
     * Uso: Usuario::query()->filtroDireccion($request->input('dir'))
     */
    public function scopeFiltroDireccion($query, ?string $texto)
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        $like = '%' . addcslashes($texto, '%_\\') . '%';

        return $query->where(function ($sub) use ($like) {
            foreach (self::COLUMNAS_DIRECCION as $columna) {
                $sub->orWhere($columna, 'like', $like);
            }
        });
    }

    /**
     * Sugerencias para el filtro de dirección: los valores ya capturados en
     * domicilio, comunidad y zona, los más usados primero.
     */
    public static function sugerenciasDireccion(int $limite = 300): array
    {
        $conteo = [];
        foreach (self::COLUMNAS_DIRECCION as $columna) {
            $filas = static::query()
                ->whereNotNull($columna)
                ->selectRaw("TRIM({$columna}) AS valor, COUNT(*) AS n")
                ->groupByRaw("TRIM({$columna})")
                ->toBase()
                ->get();
            foreach ($filas as $fila) {
                $valor = (string) $fila->valor;
                if ($valor === '' || $valor === '-' || $valor === '—') {
                    continue;
                }
                $conteo[$valor] = ($conteo[$valor] ?? 0) + (int) $fila->n;
            }
        }
        arsort($conteo);

        return array_slice(array_keys($conteo), 0, $limite);
    }
}
