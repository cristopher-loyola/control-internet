<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Usuario;
use App\Models\EstatusServicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class FacturaService
{
    public function __construct(
        private MorosidadService $morosidadService
    ) {}

    /**
     * Crear una factura completa con toda la lógica de negocio
     */
    public function crearFactura(Request $request): array
    {
        return DB::transaction(function () use ($request) {
            $datos = $this->extraerDatosBase($request);
            unset($datos['payload']['reanuda_baja_temporal']);
            $usuario = Usuario::where('numero_servicio', $datos['numero'])->lockForUpdate()->first();
            $reanuda = in_array($datos['tipo'], ['normal', 'prepay'])
                && empty($datos['payload']['es_adeudo_manual'])
                && app(BajaTemporalService::class)->permiteReanudar($usuario);
            if ($reanuda) {
                $datos['facturaLimite'] = max($datos['facturaLimite'], (int) Factura::where('numero_servicio', $datos['numero'])->where('payload->otro', 'baja_temporal')->max('id'));
                $datos['periodo'] = now()->format('Y-m');
                $datos['payload']['reanuda_baja_temporal'] = true;
                $datos['payload']['mes_siguiente'] = false;
                $datos['payload']['periodo_override'] = $datos['periodo'];
            }

            // 1. Validar prepay vigente
            if ($error = $this->validarPrepayVigente($datos)) {
                return $error;
            }

            // 2. Generar siguiente folio
            $nextFolio = $this->generarFolio();

            // 3. Procesar según tipo
            $resultado = match($datos['tipo']) {
                'baja_temporal' => $this->procesarBajaTemporal($datos),
                'cancelacion' => $this->procesarCancelacion($datos),
                default => $this->procesarPagoNormal($datos),
            };

            if ($resultado['error'] ?? false) {
                return $resultado['response'];
            }

            $total = $resultado['total'];
            $payload = $resultado['payload'];

            // 4. Aplicar edición manual si existe
            try {
                $manualOverride = $this->procesarEdicionManual($datos, $total, $payload);
            } catch (\RuntimeException $e) {
                return ['ok' => false, 'message' => $e->getMessage(), 'code' => 422];
            }

            if ($reanuda && $total <= 0) {
                return ['ok' => false, 'message' => 'Registra un pago mayor a cero para reanudar el servicio.', 'code' => 422];
            }
            // 5. Validar duplicados
            if ($duplicado = $this->buscarDuplicado($datos, $payload, $total)) {
                return $this->retornarDuplicado($duplicado, $datos);
            }

            // 6. Crear factura
            $factura = $this->guardarFactura($nextFolio, $datos, $total, $payload, $manualOverride);

            // 7. Actualizar usuario según tipo
            $this->actualizarEstatusUsuario($factura, $datos['tipo']);

            // 8. Registrar auditoría
            $this->registrarAuditoria($factura, $datos, $manualOverride);

            return [
                'ok' => true,
                'referencia' => $factura->reference_number,
                'id' => $factura->id,
            ];
        }, 3); // reintenta hasta 3 veces si hay deadlock (varios cobradores registrando pagos al mismo tiempo)
    }

    /**
     * Extraer datos base del request
     */
    private function extraerDatosBase(Request $request): array
    {
        $payload = $request->input('payload', []);
        $esAdeudoManual = !empty($payload['es_adeudo_manual']);

        $mesSiguiente = !empty($payload['mes_siguiente']);
        $periodoOverride = isset($payload['periodo_override']) && preg_match('/^\d{4}-\d{2}$/', $payload['periodo_override'])
            ? $payload['periodo_override']
            : null;

        // Si es adeudo manual, intentamos parsear de la descripción o del periodo_override
        $periodo = $periodoOverride;
        if ($esAdeudoManual) {
            $desc = $payload['label'] ?? '';
            $parsed = $this->morosidadService->parsePeriodoFromDescripcion($desc);
            if ($parsed) {
                $periodo = $parsed;
            }
            // Si no se pudo parsear y no hay override, NO asignamos mes actual para adeudos manuales
        }

        // Si aún no hay periodo y no es adeudo manual, usamos el default (mes actual o siguiente)
        if (!$periodo && !$esAdeudoManual) {
            $periodo = $mesSiguiente ? now()->addMonthNoOverflow()->format('Y-m') : now()->format('Y-m');
        }

        return [
            'periodo' => $periodo,
            'facturaLimite' => (int) ($request->input('usuario_id')
                ? Usuario::whereKey($request->input('usuario_id'))->value('proximo_pago_factura_id')
                : Usuario::where('numero_servicio', $request->input('numero_servicio'))->value('proximo_pago_factura_id')),
            'numero' => $request->input('numero_servicio'),
            'usuarioId' => $request->input('usuario_id'),
            'payload' => $payload,
            'request' => $request,
            'tipo' => match(true) {
                ($payload['otro'] ?? null) === 'baja_temporal' => 'baja_temporal',
                ($payload['otro'] ?? null) === 'cancelacion' => 'cancelacion',
                ($payload['prepay'] ?? null) === 'si' => 'prepay',
                default => 'normal',
            },
        ];
    }

    /**
     * Validar si existe un prepay vigente
     */
    private function validarPrepayVigente(array $datos): ?array
    {
        if (! $datos['numero'] || in_array($datos['tipo'], ['baja_temporal', 'cancelacion'])) {
            return null;
        }

        $prepay = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $datos['numero'])
            ->where(fn($q) => $q->where('payload->prepay', 'si')->orWhere('payload->prepay', true))
            ->orderByDesc('id')
            ->first(['id', 'payload', 'created_at']);

        if (! $prepay) {
            return null;
        }

        $p = is_array($prepay->payload)
            ? $prepay->payload
            : (is_string($prepay->payload) ? @json_decode($prepay->payload, true) : []);

        $months = (int) (($p['prepay_months'] ?? 0) ?: 0);
        $venceAt = PrepayDashboardService::venceAt(
            $prepay->created_at ? Carbon::parse($prepay->created_at) : null,
            $months,
            ($p['prepay_next_month'] ?? false) === true
        );
        $estado = PrepayDashboardService::estadoPorVencimiento($venceAt, now());

        if ($venceAt && ! $estado['vencido']) {
            return [
                'ok' => false,
                'message' => 'Pago adelantado vigente hasta ' . $venceAt->locale('es')->translatedFormat('F Y'),
                'code' => 409,
            ];
        }

        return null;
    }

    /**
     * Generar siguiente número de folio
     */
    private function generarFolio(): int
    {
        $row = DB::table('invoice_sequences')
            ->where('name', 'facturas')
            ->lockForUpdate()
            ->first();

        if (! $row) {
            DB::table('invoice_sequences')->insert([
                'name' => 'facturas',
                'current_value' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $current = 0;
        } else {
            $current = (int) $row->current_value;
        }

        $next = $current + 1;

        DB::table('invoice_sequences')
            ->where('name', 'facturas')
            ->update(['current_value' => $next, 'updated_at' => now()]);

        return $next;
    }

    /**
     * Procesar baja temporal
     */
    private function procesarBajaTemporal(array $datos): array
    {
        if (! $datos['numero'] || ! ctype_digit((string) $datos['numero'])) {
            return ['error' => true, 'response' => ['ok' => false, 'message' => 'Número inválido', 'code' => 422]];
        }

        $adeudo = $this->morosidadService->calcularAdeudoUsuario((string) $datos['numero'], null);
        if (! ($adeudo['ok'] ?? false)) {
            return ['error' => true, 'response' => ['ok' => false, 'message' => $adeudo['message'] ?? 'No se pudo validar adeudos', 'code' => 409]];
        }

        $adeudoPendiente = round((float) ($adeudo['pendiente'] ?? 0), 2);
        $months = (int) ($datos['payload']['baja_temporal_months'] ?? 0);

        if ($months < 1 || $months > 6) {
            return ['error' => true, 'response' => ['ok' => false, 'message' => 'Meses de baja temporal inválidos (1–6)', 'code' => 422]];
        }

        $mensualidad = $this->obtenerMensualidad($datos['usuarioId'], $datos['numero'], $datos['payload']);
        if ($mensualidad <= 0) {
            return ['error' => true, 'response' => ['ok' => false, 'message' => 'No se pudo determinar la mensualidad', 'code' => 422]];
        }

        $bajaTotal = round($mensualidad * 0.2 * $months, 2);
        $descuento = round((float) ($datos['payload']['descuento'] ?? 0), 2);
        $total = round(max(0, $adeudoPendiente + $bajaTotal - $descuento), 2);

        $inicio = app(BajaTemporalService::class)->inicio((string) $datos['numero']);
        $fin = $inicio->copy()->addMonths($months);

        $payload = array_merge($datos['payload'], [
            'mensualidad' => $mensualidad,
            'otro' => 'baja_temporal',
            'recargo' => 'no',
            'prepay' => 'no',
            'prepay_months' => null,
            'prepay_total' => null,
            'adeudo_pendiente' => $adeudoPendiente,
            'baja_temporal_months' => $months,
            'baja_temporal_total' => $bajaTotal,
            'baja_temporal_desde' => $inicio->toDateString(),
            'baja_temporal_hasta' => $fin->toDateString(),
            'baja_temporal_programada' => $inicio->gt(now()),
            'adeudo_prev' => $adeudoPendiente,
            'adeudo_nuevo' => round($adeudoPendiente + $bajaTotal, 2),
        ]);

        return ['error' => false, 'total' => $total, 'payload' => $payload];
    }

    /**
     * Procesar cancelación de servicio
     */
    private function procesarCancelacion(array $datos): array
    {
        $cancelacionMonto = round((float) ($datos['payload']['cancelacion_monto'] ?? 0), 2);
        $tieneMontoCancelacion = array_key_exists('cancelacion_monto', $datos['payload'])
            && $datos['payload']['cancelacion_monto'] !== null
            && $datos['payload']['cancelacion_monto'] !== '';
        $requestTotal = round((float) ($datos['request']->input('total', 0)), 2);
        $manualValue = round((float) ($datos['payload']['manual_total_value'] ?? 0), 2);

        if (! empty($datos['payload']['manual_total_enabled'])) {
            $total = $manualValue;
        } elseif ($tieneMontoCancelacion) {
            $total = $cancelacionMonto;
        } else {
            $total = max(0, $requestTotal);
        }

        $payload = array_merge($datos['payload'], [
            'otro' => 'cancelacion',
            'recargo' => 'no',
            'prepay' => 'no',
            'prepay_months' => null,
            'prepay_total' => null,
            'cancelacion_monto' => $total,
        ]);

        return ['error' => false, 'total' => $total, 'payload' => $payload];
    }

    /**
     * Procesar pago normal
     */
    private function procesarPagoNormal(array $datos): array
    {
        if (! empty($datos['payload']['reanuda_baja_temporal'])) {
            $mensualidad = $this->obtenerMensualidad($datos['usuarioId'], $datos['numero'], $datos['payload']);
            $payload = array_merge($datos['payload'], ['mensualidad' => $mensualidad]);
            $recargo = ($payload['recargo'] ?? 'no') === 'si' ? 50 : 0;
            $adelanto = $datos['tipo'] === 'prepay' ? (float) ($payload['prepay_total'] ?? 0) : 0;
            return ['error' => false, 'total' => round(max(0, $mensualidad + $recargo + $adelanto - (float) ($payload['descuento'] ?? 0)), 2), 'payload' => $payload];
        }
        return [
            'error' => false,
            'total' => round((float) ($datos['request']->input('total', 0)), 2),
            'payload' => $datos['payload'],
        ];
    }

    /**
     * Obtener mensualidad del usuario
     */
    private function obtenerMensualidad(?int $usuarioId, ?string $numero, array $payload): float
    {
        $u = ! empty($usuarioId)
            ? Usuario::find($usuarioId)
            : Usuario::where('numero_servicio', (string) $numero)->first();

        if ($u && $u->tarifa !== null && (float) $u->tarifa > 0) {
            return (float) $u->tarifa;
        }

        return (float) preg_replace('/[^\d.]/', '', (string) ($payload['mensualidad'] ?? 0));
    }

    /**
     * Procesar edición manual del total
     */
    private function procesarEdicionManual(array $datos, float &$total, array &$payload): ?array
    {
        if (! ($datos['payload']['manual_total_enabled'] ?? false)) {
            return null;
        }

        $reason = trim((string) ($datos['payload']['manual_total_reason'] ?? ''));
        if ($reason === '') {
            throw new \RuntimeException('Motivo requerido para editar el total');
        }

        $manualValue = $datos['payload']['manual_total_value'] ?? null;
        if (! is_numeric($manualValue) || (float) $manualValue < 0) {
            throw new \RuntimeException('Total manual inválido');
        }

        $manualValue = round((float) $manualValue, 2);
        // El total del request ya puede contener la edición. Guardar la captura
        // tomada al activar el botón, sin confundirla con el importe final.
        $prevTotal = $datos['payload']['manual_total_previous'] ?? null;
        if ($prevTotal !== null && (!is_numeric($prevTotal) || !is_finite((float) $prevTotal) || (float) $prevTotal < 0)) {
            throw new \RuntimeException('Total anterior inválido');
        }
        $prevTotal = $prevTotal !== null ? round((float) $prevTotal, 2) : null;
        $total = $manualValue;

        $payload['manual_total_enabled'] = true;
        $payload['manual_total_value'] = $manualValue;
        $payload['manual_total_previous'] = $prevTotal;
        $payload['manual_total_reason'] = mb_substr($reason, 0, 250);

        return [
            'prev_total' => $prevTotal,
            'new_total' => $manualValue,
            'reason' => mb_substr($reason, 0, 250),
        ];
    }

    /**
     * Buscar factura duplicada
     */
    private function buscarDuplicado(array $datos, array $payload, float $total): ?Factura
    {
        if (in_array($datos['tipo'], ['baja_temporal', 'cancelacion'])) {
            return null;
        }

        $periodoFactura = $datos['periodo'];
        $payloadJson = json_encode($payload);

        $fingerprintData = [
            'numero_servicio' => $datos['numero'],
            'periodo' => $periodoFactura,
            'total' => $total,
            'nombre' => $payload['nombre'] ?? null,
            'mensualidad' => $payload['mensualidad'] ?? null,
            'recargo' => $payload['recargo'] ?? null,
            'pago_anterior' => $payload['pago_anterior'] ?? null,
            'metodo' => $payload['metodo'] ?? 'Efectivo',
            'manual_label' => !empty($payload['es_adeudo_manual']) ? ($payload['label'] ?? null) : null,
        ];

        if ($datos['tipo'] === 'prepay') {
            $fingerprintData['prepay'] = true;
            $fingerprintData['prepay_months'] = (int) ($payload['prepay_months'] ?? 0);
            $fingerprintData['prepay_next_month'] = ($payload['prepay_next_month'] ?? false) === true;
            $fingerprintData['prepay_total'] = (float) ($payload['prepay_total'] ?? 0);
        }
        if ($datos['facturaLimite'] > 0) {
            $fingerprintData['ajuste_factura_id'] = $datos['facturaLimite'];
        }
        $fingerprint = hash('sha256', json_encode($fingerprintData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Buscar por fingerprint
        $existing = Factura::where('fingerprint', $fingerprint)
            ->orWhere(function ($q) use ($datos, $total, $payloadJson, $periodoFactura) {
                $q->where('numero_servicio', $datos['numero'])
                    ->where('id', '>', $datos['facturaLimite'])
                    ->where('periodo', $periodoFactura)
                    ->where('total', $total)
                    ->whereRaw('payload = ?', [$payloadJson]);
            })
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            $existing->fingerprint_match = true;
            return $existing;
        }

        // Buscar facturas canceladas (trashed) por fingerprint
        $trashed = Factura::withTrashed()->where('fingerprint', $fingerprint)->first();
        if ($trashed) {
            $trashed->is_trashed = true;
            return $trashed;
        }

        // Los pagos adelantados pueden coexistir con el pago mensual del mismo periodo
        if ($datos['tipo'] === 'prepay') {
            return null;
        }

        // Validar duplicado por periodo (solo si el periodo no es null)
        if ($periodoFactura !== null) {
            $dup = Factura::where('periodo', $periodoFactura)
                ->where('id', '>', $datos['facturaLimite'])
                ->where(function ($q) use ($datos) {
                    if ($datos['numero']) {
                        $q->where('numero_servicio', $datos['numero']);
                    }
                    if (! empty($datos['usuarioId'])) {
                        $q->orWhere('usuario_id', $datos['usuarioId']);
                    }
                })
                ->first();

            if ($dup) {
                $dup->is_duplicate_period = true;
                return $dup;
            }
        }

        return null;
    }

    /**
     * Retornar respuesta de duplicado
     */
    private function retornarDuplicado(Factura $duplicado, array $datos): array
    {
        $periodoFactura = in_array($datos['tipo'], ['baja_temporal', 'cancelacion']) ? null : $datos['periodo'];

        // Es duplicado por periodo (error)
        if ($duplicado->is_duplicate_period ?? false) {
            DB::table('payment_attempts')->insert([
                'usuario_id' => $datos['usuarioId'],
                'numero_servicio' => $datos['numero'],
                'periodo' => $periodoFactura,
                'status' => 'duplicate',
                'reason' => 'Pago ya registrado para este periodo',
                'created_by' => optional($datos['request']->user())->id,
                'payload' => json_encode($datos['payload']),
                'attempted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'ok' => false,
                'message' => 'Ya existe un pago registrado para este periodo',
                'referencia' => $duplicado->reference_number,
                'periodo' => $periodoFactura,
                'code' => 409,
            ];
        }

        // Es reimpresión (éxito)
        $reason = ($duplicado->is_trashed ?? false)
            ? 'Reimpresión / reuso de factura (trashed)'
            : 'Reimpresión / reuso de factura';

        DB::table('payment_attempts')->insert([
            'usuario_id' => $datos['usuarioId'],
            'numero_servicio' => $datos['numero'],
            'periodo' => $periodoFactura,
            'status' => 'success',
            'reason' => $reason,
            'created_by' => optional($datos['request']->user())->id,
            'payload' => json_encode($datos['payload']),
            'attempted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'ok' => true,
            'referencia' => $duplicado->reference_number,
            'id' => $duplicado->id,
            'reused' => true,
        ];
    }

    /**
     * Guardar factura en base de datos
     */
    private function guardarFactura(int $folio, array $datos, float $total, array $payload, ?array $manualOverride): Factura
    {
        $periodoFactura = in_array($datos['tipo'], ['baja_temporal', 'cancelacion']) ? null : $datos['periodo'];

        $fingerprintData = [
            'numero_servicio' => $datos['numero'],
            'periodo' => $periodoFactura,
            'total' => $total,
            'nombre' => $payload['nombre'] ?? null,
            'mensualidad' => $payload['mensualidad'] ?? null,
            'recargo' => $payload['recargo'] ?? null,
            'pago_anterior' => $payload['pago_anterior'] ?? null,
            'metodo' => $payload['metodo'] ?? 'Efectivo',
            'manual_label' => !empty($payload['es_adeudo_manual']) ? ($payload['label'] ?? null) : null,
        ];

        if ($datos['tipo'] === 'prepay') {
            $fingerprintData['prepay'] = true;
            $fingerprintData['prepay_months'] = (int) ($payload['prepay_months'] ?? 0);
            $fingerprintData['prepay_next_month'] = ($payload['prepay_next_month'] ?? false) === true;
            $fingerprintData['prepay_total'] = (float) ($payload['prepay_total'] ?? 0);
        }
        if ($datos['facturaLimite'] > 0) {
            $fingerprintData['ajuste_factura_id'] = $datos['facturaLimite'];
        }
        $fingerprint = in_array($datos['tipo'], ['baja_temporal', 'cancelacion'])
            ? null
            : hash('sha256', json_encode($fingerprintData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $factura = new Factura;
            $factura->reference_number = $folio;
            $factura->usuario_id = $datos['usuarioId'];
            $factura->numero_servicio = $datos['numero'];
            $factura->periodo = $periodoFactura;
            $factura->total = $total;
            $factura->payload = $payload;
            $factura->created_by = optional($datos['request']->user())->id;
            $factura->fingerprint = $fingerprint;
            // Mes contable distinto al de captura (ej. transferencias del mes
            // pasado capturadas los primeros días de este). Null = usar created_at.
            if (! empty($payload['fecha_contable'])) {
                $factura->fecha_contable = $payload['fecha_contable'];
            }
            $factura->save();

            return $factura;
        } catch (\Illuminate\Database\QueryException $e) {
            // Carrera - buscar la factura que ya se creó
            $c = $fingerprint ? Factura::withTrashed()->where('fingerprint', $fingerprint)->first() : null;
            if ($c) {
                return $c;
            }
            throw $e;
        }
    }

    /**
     * Actualizar estatus del usuario según tipo de factura
     */
    private function actualizarEstatusUsuario(Factura $factura, string $tipo): void
    {
        switch ($tipo) {
            case 'cancelacion':
                $this->cancelarServicio($factura);
                break;
            case 'baja_temporal':
                $this->aplicarBajaTemporal($factura);
                break;
            default:
                $this->marcarComoPagado($factura);
                break;
        }
    }

    /**
     * Cancelar servicio del usuario
     */
    private function cancelarServicio(Factura $factura): void
    {
        $usuario = $factura->usuario_id
            ? Usuario::find($factura->usuario_id)
            : Usuario::where('numero_servicio', $factura->numero_servicio)->first();

        if (! $usuario) return;

        $prev = [
            'estatus_servicio_id' => $usuario->estatus_servicio_id,
            'estado_id' => $usuario->estado_id,
            'adeudo_monto' => $usuario->adeudo_monto,
            'adeudo_descripcion' => $usuario->adeudo_descripcion,
            'proximo_pago' => $usuario->proximo_pago,
        ];

        $payload = is_array($factura->payload) ? $factura->payload : (is_string($factura->payload) ? @json_decode($factura->payload, true) : []);
        if (! is_array($payload)) {
            $payload = [];
        }
        $payload['adeudo_monto_previo'] = (float) ($usuario->adeudo_monto ?? 0);
        $payload['adeudo_descripcion_previa'] = $usuario->adeudo_descripcion;
        $payload['proximo_pago_previo'] = $usuario->proximo_pago;
        $factura->payload = $payload;
        $factura->saveQuietly();

        $usuario->update([
            'estatus_servicio_id' => 3, // Cancelado
            'estado_id' => 2,
            'adeudo_monto' => 0,
            'adeudo_descripcion' => null,
            'proximo_pago' => now()->addMonthNoOverflow()->format('Y-m'),
        ]);

        $this->logAuditoria('usuario_cancelacion_servicio', 'usuarios', $usuario->id, $prev, [
            'estatus_servicio_id' => 3,
            'estado_id' => 2,
            'adeudo_monto' => 0,
            'adeudo_descripcion' => null,
            'proximo_pago' => now()->addMonthNoOverflow()->format('Y-m'),
        ]);
    }

    /**
     * Aplicar baja temporal al usuario
     */
    private function aplicarBajaTemporal(Factura $factura): void
    {
        $baja = EstatusServicio::whereRaw('LOWER(nombre) = ?', ['baja temporal'])->first();
        if (! $baja) {
            $baja = EstatusServicio::create(['nombre' => 'Baja temporal']);
        }

        $usuario = $factura->usuario_id
            ? Usuario::find($factura->usuario_id)
            : Usuario::where('numero_servicio', $factura->numero_servicio)->first();

        if (! $usuario) return;

        $prev = [
            'estatus_servicio_id' => $usuario->estatus_servicio_id,
            'adeudo_monto' => $usuario->adeudo_monto,
            'adeudo_descripcion' => $usuario->adeudo_descripcion,
            'proximo_pago' => $usuario->proximo_pago,
        ];

        // Sin esto, calcularAdeudoUsuario no sabe que estos meses están en
        // pausa y sigue acumulando adeudo apenas pasan, aunque el estatus
        // diga "Baja temporal".
        $payload = is_array($factura->payload) ? $factura->payload : (is_string($factura->payload) ? @json_decode($factura->payload, true) : []);
        $months = (int) ($payload['baja_temporal_months'] ?? 0);
        $proximoPago = ! empty($payload['baja_temporal_hasta'])
            ? Carbon::parse($payload['baja_temporal_hasta'])->format('Y-m')
            : ($months > 0 ? now()->startOfMonth()->addMonths($months)->format('Y-m') : $usuario->proximo_pago);
        $estatusId = ! empty($payload['baja_temporal_programada']) ? $usuario->estatus_servicio_id : $baja->id;

        $usuario->update([
            'estatus_servicio_id' => $estatusId,
            'adeudo_monto' => 0,
            'adeudo_descripcion' => null,
            'proximo_pago' => $proximoPago,
        ]);

        $this->logAuditoria('usuario_baja_temporal', 'usuarios', $usuario->id, $prev, [
            'estatus_servicio_id' => $estatusId,
            'adeudo_monto' => 0,
            'adeudo_descripcion' => null,
            'proximo_pago' => $proximoPago,
        ]);
    }

    /**
     * Marcar usuario como pagado
     */
    private function marcarComoPagado(Factura $factura): void
    {
        $usuario = $factura->usuario_id
            ? Usuario::find($factura->usuario_id)
            : Usuario::where('numero_servicio', $factura->numero_servicio)->first();

        if (! $usuario) return;

        $adeudoMonto = (float) ($usuario->adeudo_monto ?? 0);
        $mensualidad = (float) preg_replace('/[^\d.]/', '', (string) ($usuario->tarifa ?? 0));
        $totalPagado = (float) ($factura->total ?? 0);

        $payload = is_array($factura->payload) ? $factura->payload : (is_string($factura->payload) ? @json_decode($factura->payload, true) : []);
        $esAdeudoManual = !empty($payload['es_adeudo_manual']);
        $esPrepay = !empty($payload['prepay']) && ($payload['prepay'] === 'si' || $payload['prepay'] === true);
        $esEdicionManual = !empty($payload['manual_total_enabled']);
        if (! empty($payload['reanuda_baja_temporal'])) {
            $prev = ['estatus_servicio_id' => $usuario->estatus_servicio_id, 'proximo_pago' => $usuario->proximo_pago];
            $payload['proximo_pago_previo'] = $usuario->proximo_pago;
            $payload['proximo_pago_monto_previo'] = $usuario->proximo_pago_monto;
            $payload['estatus_servicio_previo'] = $usuario->estatus_servicio_id;
            $factura->payload = $payload;
            $factura->saveQuietly();
            $usuario->proximo_pago = now()->startOfMonth()->addMonth()->format('Y-m');
            $usuario->proximo_pago_monto = null;
            $usuario->save();
            $this->logAuditoria('usuario_reanuda_baja_temporal', 'usuarios', $usuario->id, $prev, [
                'proximo_pago' => $usuario->proximo_pago, 'factura_id' => $factura->id,
            ]);
        }
        $esAjusteProximoPago = $usuario->proximo_pago_monto !== null
            && !empty($factura->periodo)
            && (string) ($usuario->proximo_pago ?? '') === (string) $factura->periodo;
        // Modificar total autoriza el importe final que liquida el adeudo.
        // Una transferencia sin esa edición sí debe cubrir el saldo fijado;
        // un abono menor no condona lo que falta.
        $ajusteLiquidado = ($esEdicionManual && !empty($factura->periodo)) || ($esAjusteProximoPago
            && (float) $this->morosidadService->calcularAdeudoUsuario(
                $usuario->numero_servicio, (string) $factura->periodo
            )['pendiente'] <= 0.01);

        if ($esAjusteProximoPago || $esPrepay || $ajusteLiquidado) {
            $payload['proximo_pago_previo'] = $usuario->proximo_pago;
            $payload['proximo_pago_monto_previo'] = $usuario->proximo_pago_monto;
            $payload['proximo_pago_factura_id_previo'] = $usuario->proximo_pago_factura_id;
            $payload['adeudo_monto_previo'] = $adeudoMonto;
            $payload['adeudo_descripcion_previa'] = $usuario->adeudo_descripcion;
            $payload['ajuste_descripcion'] = $usuario->adeudo_descripcion;
            $payload['ajuste_liquidado'] = $ajusteLiquidado;
            $factura->payload = $payload;
            $factura->saveQuietly();
        }

        // Limpiar adeudo_monto solo cuando el pago cubre TODO el saldo manual (pagos parciales solo restan)
        $limpiarAdeudoManual = $adeudoMonto > 0 && $totalPagado >= $adeudoMonto - 0.01;

        if ($adeudoMonto > 0 && $totalPagado > 0) {
            // Guardar siempre el previo para poder restaurar si se cancela
            $payload['adeudo_monto_previo']      = $adeudoMonto;
            $payload['adeudo_descripcion_previa'] = $usuario->adeudo_descripcion;
            $payload['proximo_pago_previo']       = $usuario->proximo_pago;
            $factura->payload = $payload;
            $factura->saveQuietly();

            if ($esEdicionManual) {
                // "Modificar total" es una decisión deliberada del admin (con motivo
                // obligatorio, ej. descuento/condonación): se comporta como antes,
                // liquida el adeudo manual con lo que se decidió cobrar.
                if ($limpiarAdeudoManual) {
                    $usuario->adeudo_monto = 0;
                    $usuario->adeudo_descripcion = null;
                } else {
                    $restante = round($adeudoMonto - $totalPagado, 2);
                    if ($restante <= 0) {
                        $usuario->adeudo_monto = 0;
                        $usuario->adeudo_descripcion = null;
                    } else {
                        $usuario->adeudo_monto = $restante;
                    }
                }
            } else {
                // Pago real (Transferencias u otro flujo sin edición manual): el
                // monto reportado primero cubre la mensualidad + recargo del periodo
                // actual, y solo el sobrante reduce el adeudo manual viejo. Si no
                // alcanza ni para el periodo actual, el adeudo manual no se toca.
                //
                // Ojo: la factura de este pago puede quedar guardada con un periodo
                // VIEJO (ej. Transferencias usa el mes más antiguo que se debía), así
                // que el cálculo de "meses vividos desde el corte" de MorosidadService
                // no la ve como pago del mes actual y seguiría sumando ese cargo otra
                // vez. Por eso, si el pago sí alcanzó a cubrir el periodo actual,
                // adelantamos proximo_pago para que el sistema lo reconozca como
                // saldado (mismo mecanismo que ya usa el pago por adelantado).
                $hoy = now();

                // Si el admin marcó explícitamente el pago para un periodo YA
                // pasado (ej. Transferencias -> "mes pasado"), el pago completo
                // va directo al adeudo viejo: no se reparte contra la mensualidad
                // de HOY (ese mes no es lo que se está pagando) ni se adelanta
                // proximo_pago (no cubre el mes actual, cubre uno anterior).
                $periodoPago = $factura->periodo;
                $esPeriodoPasado = $periodoPago && $periodoPago < $hoy->format('Y-m');

                if ($esPeriodoPasado) {
                    $disponibleParaAdeudoViejo = $totalPagado;
                } else {
                    $recargoActual = $hoy->day >= 8 ? 50.0 : 0.0;
                    $moraRow = \App\Models\CargoMora::where('periodo', $hoy->format('Y-m'))
                        ->where('numero_servicio', $usuario->numero_servicio)
                        ->first();
                    if ($moraRow) {
                        $recargoActual = max($recargoActual, (float) $moraRow->monto);
                    }

                    $cargoPeriodoActual = $mensualidad + $recargoActual;
                    $disponibleParaAdeudoViejo = max(0.0, $totalPagado - $cargoPeriodoActual);

                    if ($disponibleParaAdeudoViejo > 0) {
                        $siguientePeriodo = $hoy->copy()->addMonthNoOverflow()->format('Y-m');
                        if (empty($usuario->proximo_pago) || strcmp($siguientePeriodo, (string) $usuario->proximo_pago) > 0) {
                            $usuario->proximo_pago = $siguientePeriodo;
                        }
                    }
                }

                $nuevoAdeudo = max(0.0, round($adeudoMonto - $disponibleParaAdeudoViejo, 2));

                if ($nuevoAdeudo <= 0) {
                    $usuario->adeudo_monto = 0;
                    $usuario->adeudo_descripcion = null;
                } else {
                    $usuario->adeudo_monto = $nuevoAdeudo;
                }
            }
        }

        // Si es un pago por adelantado, calculamos el último período cubierto y actualizamos proximo_pago
        if ($esPrepay && !empty($factura->periodo) && !empty($payload['prepay_months'])) {
            try {
                $months = (int)$payload['prepay_months'];
                // OJO: no usar Carbon::createFromFormat('Y-m', ...) sin día — se
                // desborda al mes siguiente si hoy es un día que no existe en el
                // mes destino (ej. 31 en un mes de 30 días).
                $ultimoCubierto = Carbon::createFromFormat('Y-m-d', $factura->periodo . '-01')
                    ->startOfMonth()
                    ->addMonths($months + (($payload['prepay_next_month'] ?? false) === true ? 1 : 0))
                    ->format('Y-m');
                $usuario->proximo_pago = $ultimoCubierto;
                $usuario->proximo_pago_monto = null;
            } catch (\Throwable $e) {
                // Si hay error al parsear fecha, no actualizamos proximo_pago
            }
        }

        if ($ajusteLiquidado) {
            // La factura conserva el periodo liquidado y el siguiente mes se
            // programa expresamente con la tarifa normal del cliente.
            if (! $esPrepay) {
                $usuario->proximo_pago = Carbon::createFromFormat('Y-m-d', $factura->periodo . '-01')
                    ->addMonth()->format('Y-m');
                $usuario->proximo_pago_monto = round($mensualidad, 2);
            }
            $usuario->adeudo_monto = 0;
            $usuario->adeudo_descripcion = null;
        }

        // Flush adeudo changes now so calcularAdeudoUsuario reads updated adeudo_monto (not stale DB value)
        if (($adeudoMonto > 0 && $totalPagado > 0) || $esPrepay || $ajusteLiquidado) {
            Usuario::where('numero_servicio', $usuario->numero_servicio)->update([
                'adeudo_monto'       => $usuario->adeudo_monto,
                'adeudo_descripcion' => $usuario->adeudo_descripcion,
                'proximo_pago'       => $usuario->proximo_pago,
                'proximo_pago_monto' => $usuario->proximo_pago_monto,
                'proximo_pago_factura_id' => $usuario->proximo_pago_factura_id,
            ]);
        }

        // Ahora calcular el adeudo real para decidir el estatus
        $adeudoReal = $this->morosidadService->calcularAdeudoUsuario($usuario->numero_servicio, null);
        $tienePendiente = (float) ($adeudoReal['pendiente'] ?? 0) > 0.01;

        $estatusPagadoId = EstatusServicio::whereRaw('LOWER(nombre) = ?', ['pagado'])->value('id') ?? 1;
        $estatusPendienteId = EstatusServicio::whereRaw('LOWER(nombre) = ?', ['pendiente'])->value('id') ?? 4;

        $updateData = [
            'estatus_servicio_id' => $tienePendiente ? $estatusPendienteId : $estatusPagadoId,
            'estado_id' => 1,
            'adeudo_monto' => $usuario->adeudo_monto,
            'adeudo_descripcion' => $usuario->adeudo_descripcion,
            'proximo_pago' => $usuario->proximo_pago,
            'proximo_pago_monto' => $usuario->proximo_pago_monto,
            'proximo_pago_factura_id' => $usuario->proximo_pago_factura_id,
        ];

        $usuario->update($updateData);
    }

    /**
     * Registrar auditoría del pago
     */
    private function registrarAuditoria(Factura $factura, array $datos, ?array $manualOverride): void
    {
        $periodoFactura = in_array($datos['tipo'], ['baja_temporal', 'cancelacion']) ? null : $datos['periodo'];

        if ($manualOverride) {
            DB::table('audit_logs')->insert([
                'actor_user_id' => optional($datos['request']->user())->id,
                'actor_role' => optional($datos['request']->user())->role,
                'actor_name' => optional($datos['request']->user())->name,
                'action' => 'factura_total_override',
                'table_name' => 'facturas',
                'entity_type' => Factura::class,
                'entity_id' => (string) $factura->id,
                'prev_values' => json_encode(['total' => $manualOverride['prev_total']]),
                'new_values' => json_encode(['total' => $manualOverride['new_total'], 'reason' => $manualOverride['reason']]),
                'ip' => $datos['request']->ip(),
                'user_agent' => (string) $datos['request']->userAgent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Log del pago exitoso
        DB::table('payment_attempts')->insert([
            'usuario_id' => $datos['usuarioId'],
            'numero_servicio' => $datos['numero'],
            'periodo' => $periodoFactura,
            'status' => 'success',
            'reason' => 'Factura creada',
            'created_by' => optional($datos['request']->user())->id,
            'payload' => json_encode($datos['payload']),
            'attempted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Crear factura desde pago Stripe (webhook). Sin Request — datos directos.
     */
    public function crearDesdeStripe(Usuario $usuario, string $periodo, float $total, string $paymentIntentId): array
    {
        return DB::transaction(function () use ($usuario, $periodo, $total, $paymentIntentId) {
            // Verificar duplicado por periodo
            $dup = Factura::where('numero_servicio', $usuario->numero_servicio)
                ->where('periodo', $periodo)
                ->first();

            if ($dup) {
                return ['ok' => true, 'referencia' => $dup->reference_number, 'reused' => true];
            }

            $folio = $this->generarFolio();

            $payload = [
                'metodo'             => 'Stripe',
                'stripe_pi'          => $paymentIntentId,
                'mensualidad'        => $total,
                'recargo'            => 'no',
                'prepay'             => 'no',
            ];

            $factura = new Factura;
            $factura->reference_number = $folio;
            $factura->usuario_id       = $usuario->id;
            $factura->numero_servicio  = $usuario->numero_servicio;
            $factura->periodo          = $periodo;
            $factura->total            = $total;
            $factura->payload          = $payload;
            $factura->created_by       = null;
            $factura->save();

            $this->marcarComoPagado($factura);

            DB::table('payment_attempts')->insert([
                'usuario_id'      => $usuario->id,
                'numero_servicio' => $usuario->numero_servicio,
                'periodo'         => $periodo,
                'status'          => 'success',
                'reason'          => 'Stripe webhook',
                'payload'         => json_encode($payload),
                'attempted_at'    => now(),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            return ['ok' => true, 'referencia' => $factura->reference_number];
        });
    }

    /**
     * Log de auditoría genérico
     */
    private function logAuditoria(string $action, string $table, int $entityId, array $prev, array $new): void
    {
        DB::table('audit_logs')->insert([
            'actor_user_id' => auth()->id(),
            'actor_role' => auth()->user()?->role,
            'actor_name' => auth()->user()?->name,
            'action' => $action,
            'table_name' => $table,
            'entity_type' => Usuario::class,
            'entity_id' => (string) $entityId,
            'prev_values' => json_encode($prev),
            'new_values' => json_encode($new),
            'ip' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
