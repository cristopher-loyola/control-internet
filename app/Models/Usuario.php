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
     * Teléfono con formato homologado, solo para mostrar (lo guardado no cambia).
     * Uso en vistas: {{ $cliente->telefono_formateado ?? '—' }}
     */
    public function getTelefonoFormateadoAttribute(): ?string
    {
        return self::formatearTelefono($this->telefono);
    }

    /**
     * Da el mismo formato a cualquier teléfono, sin importar cómo se capturó:
     *   10 dígitos              "4681057565"         -> "468 105 7565"
     *   +52 y 10 dígitos        "524681057565"       -> "+52 468 105 7565"
     *   +52 1 y 10 dígitos      "+52 1 468 100 3373" -> "+52 1 468 100 3373"
     *   +1 (EE. UU.) y 10       "+1 (336) 782-8047"  -> "+1 336 782 8047"
     * Si no encaja (números incompletos, dos números juntos, etc.) se muestra
     * tal como se capturó. Vacío, "-" o "—" devuelven null.
     */
    public static function formatearTelefono(?string $telefono): ?string
    {
        $texto = trim((string) $telefono);
        if ($texto === '' || in_array($texto, ['-', '—'], true)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $texto);
        $local = fn (string $d) => substr($d, 0, 3) . ' ' . substr($d, 3, 3) . ' ' . substr($d, 6, 4);

        return match (true) {
            strlen($digitos) === 10 => $local($digitos),
            strlen($digitos) === 12 && str_starts_with($digitos, '52') => '+52 ' . $local(substr($digitos, 2)),
            strlen($digitos) === 13 && str_starts_with($digitos, '521') => '+52 1 ' . $local(substr($digitos, 3)),
            strlen($digitos) === 11 && str_starts_with($digitos, '1') => '+1 ' . $local(substr($digitos, 1)),
            default => $texto,
        };
    }

    /**
     * El teléfono guardado, dejando solo los dígitos (quita espacios, guiones,
     * paréntesis, puntos y "+"). Funciona igual en MySQL y en SQLite (pruebas).
     */
    private const SQL_TELEFONO_SOLO_DIGITOS = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(telefono, ''), ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '+', '')";

    /**
     * ¿Lo que escribieron en el buscador parece un teléfono? Solo números,
     * espacios, guiones, paréntesis, puntos o "+", con al menos un dígito.
     */
    public static function pareceTelefono(?string $texto): bool
    {
        $texto = trim((string) $texto);

        return $texto !== '' && preg_match('/^[\d\s\-().+]+$/', $texto) === 1 && preg_match('/\d/', $texto) === 1;
    }

    /**
     * Busca por teléfono comparando solo los dígitos: "468 105 7565",
     * "468-105-7565" y "4681057565" encuentran al mismo cliente, sin importar
     * cómo se guardó. Si el texto trae letras se compara tal cual.
     * Uso: ->buscarTelefono($q)  /  ->orBuscarTelefono($q)
     */
    public function scopeBuscarTelefono($query, ?string $texto, string $boolean = 'and')
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $query;
        }

        if (self::pareceTelefono($texto)) {
            $digitos = preg_replace('/\D/', '', $texto);

            return $query->whereRaw(self::SQL_TELEFONO_SOLO_DIGITOS . ' LIKE ?', ['%' . $digitos . '%'], $boolean);
        }

        return $query->where('telefono', 'like', '%' . $texto . '%', $boolean);
    }

    public function scopeOrBuscarTelefono($query, ?string $texto)
    {
        return $this->scopeBuscarTelefono($query, $texto, 'or');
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
