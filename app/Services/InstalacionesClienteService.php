<?php

namespace App\Services;

use App\Models\HistorialUsuario;
use App\Models\Instalacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Une las instalaciones de Soporte Técnico con los clientes por número de servicio y mantiene
 * la MAC/IP de la ficha del cliente igual a la de su instalación más reciente.
 *
 * El técnico instala antes de que Rayón dé de alta al cliente: la instalación queda "en espera"
 * con el número (`numero_servicio_pendiente`) y se une sola cuando ese número existe en Clientes.
 */
class InstalacionesClienteService
{
    /**
     * Une al cliente las instalaciones que esperaban su número de servicio.
     * Devuelve cuántas se unieron.
     */
    public function vincularEnEspera(Usuario $cliente): int
    {
        $numero = (int) $cliente->numero_servicio;
        if ($numero <= 0 || ! $cliente->id) {
            return 0;
        }

        return DB::transaction(function () use ($cliente, $numero) {
            $antes = $this->fotoUltimaInstalacion($cliente->id);

            $unidas = Instalacion::whereNull('usuario_id')
                ->where('numero_servicio_pendiente', $numero)
                ->update(['usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);

            if ($unidas > 0) {
                $this->sincronizarRed($cliente->id, $antes);
            }

            return $unidas;
        });
    }

    /**
     * Red de seguridad: une las instalaciones en espera cuyo número ya existe en Clientes
     * (por si el alta se hizo por un camino que no avisa al guardar).
     */
    public function vincularTodasEnEspera(): int
    {
        $numerosEnEspera = Instalacion::whereNull('usuario_id')
            ->whereNotNull('numero_servicio_pendiente')
            ->select('numero_servicio_pendiente');

        return Usuario::whereIn('numero_servicio', $numerosEnEspera)
            ->get(['id', 'numero_servicio'])
            ->sum(fn (Usuario $cliente) => $this->vincularEnEspera($cliente));
    }

    /**
     * id, MAC e IP de la instalación más reciente del cliente (null si no tiene).
     */
    public function fotoUltimaInstalacion(int $usuarioId): ?array
    {
        $ultima = Instalacion::where('usuario_id', $usuarioId)->masRecientePrimero()->first(['id', 'mac', 'ip']);

        return $ultima ? ['id' => (int) $ultima->id, 'mac' => $ultima->mac, 'ip' => $ultima->ip] : null;
    }

    /**
     * La ficha del cliente muestra la MAC y la IP de su instalación más reciente.
     * Solo se toca si la más reciente cambió respecto a `$antes` (es otra instalación, o la misma
     * con otra MAC/IP); si no, se respeta lo que se haya puesto después desde Clientes.
     * Sin IP en la instalación, el cliente conserva la que tenía.
     */
    public function sincronizarRed(int $usuarioId, ?array $antes): void
    {
        $ahora = $this->fotoUltimaInstalacion($usuarioId);
        if (! $ahora || $ahora === $antes) {
            return;
        }

        $cliente = Usuario::find($usuarioId);
        if (! $cliente) {
            return;
        }

        $ip = $ahora['ip'] ?? $cliente->ip;
        if ($cliente->mac !== $ahora['mac'] || $cliente->ip !== $ip) {
            $this->actualizarRed($cliente, $ip, $ahora['mac']);
        }
    }

    /**
     * Guarda IP y MAC en el cliente, dejando antes una copia en su historial.
     */
    public function actualizarRed(Usuario $cliente, ?string $ip, ?string $mac): void
    {
        HistorialUsuario::create([
            'numero_servicio' => $cliente->numero_servicio,
            'nombre_cliente' => $cliente->nombre_cliente,
            'domicilio' => $cliente->domicilio,
            'telefono' => $cliente->telefono,
            'estado_id' => $cliente->estado_id,
            'estatus_servicio_id' => $cliente->estatus_servicio_id,
            'usuario_original_id' => $cliente->id,
            'accion' => 'Actualizado',
        ]);

        $cliente->ip = $ip;
        $cliente->mac = $mac;
        $cliente->save();
    }
}
