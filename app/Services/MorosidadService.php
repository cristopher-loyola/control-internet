<?php

namespace App\Services;

use App\Models\CargoMora;
use App\Models\Factura;
use App\Models\Usuario;
use Illuminate\Support\Carbon;

class MorosidadService
{
    /**
     * Último mes (YYYY-MM) cubierto por el adeudo_monto importado del Excel.
     * A partir del mes siguiente, la deuda de clientes con adeudo manual se
     * acumula mes a mes contra la mensualidad. Importación única de junio 2026.
     */
    private const ADEUDO_IMPORT_CUTOFF = '2026-06';

    /**
     * Mes en que se detectó el caso de clientes sin ningún historial (sin
     * facturas, sin adeudo manual, sin proximo_pago). A partir de este mes
     * no se congelan en "debe 1 mes" para siempre: se les va sumando una
     * mensualidad más por cada mes que pase sin registro de pago.
     */
    private const SIN_HISTORIAL_CUTOFF = '2026-07';

    /**
     * Parsea un periodo "YYYY-MM" al primer día de ese mes.
     * OJO: Carbon::createFromFormat('Y-m', ...) sin día toma el día actual
     * como default (ej. 31), y si el mes destino tiene menos días (ej. junio,
     * 30 días) el resultado se DESBORDA al mes siguiente. Por eso siempre hay
     * que fijar el día explícitamente a 1.
     */
    private function periodoStart(string $periodo): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $periodo . '-01')->startOfMonth();
    }

    /**
     * Calcula el adeudo del cliente para un periodo (YYYY-MM).
     *
     * Flujo (corregido para pagos por adelantado):
     * - Determina la mensualidad del cliente.
     * - Calcula el último periodo efectivamente cubierto:
     *   - Último periodo con pago suficiente para la mensualidad registrada en sus recibos.
     *   - Si existen pagos por adelantado, extiende la cobertura hasta el periodo final (periodo_factura + prepay_months).
     * - Si el periodo consultado está dentro de la cobertura, el adeudo es 0 (sin recargo).
     * - Si no, calcula meses en adeudo desde el mes posterior al último cubierto hasta el periodo consultado (inclusive),
     *   aplica recargo (si corresponde) y descuenta pagos parciales realizados en esos periodos.
     */
    public function calcularAdeudoUsuario(string $numeroServicio, ?string $periodo = null): array
    {
        $numero = (string) $numeroServicio;
        if ($numero === '') {
            return ['ok' => false, 'message' => 'Número inválido'];
        }
        $usuario = Usuario::where('numero_servicio', $numero)->first();
        if (! $usuario) {
            return ['ok' => false, 'message' => 'Usuario no encontrado'];
        }
        $periodo = $periodo ?: now()->format('Y-m');
        $curStart = $this->periodoStart($periodo);
        $today = now();

        // El importe escrito en el boton azul es una orden explicita y tiene
        // prioridad sobre cualquier otra regla: primer pago, mensualidades,
        // adeudos importados y estado del servicio.
        if ($usuario->proximo_pago_monto !== null
            && (string) ($usuario->proximo_pago ?? '') === $periodo) {
            return $this->adeudoFijadoPorAdministrador($usuario, $numero, $periodo, $curStart);
        }

        if ($this->servicioCancelado($usuario)) {
            return $this->adeudoLiquidado($usuario, $numero, $periodo, $curStart);
        }

        // El total ajustado sigue siendo la base de la deuda al cambiar de
        // mes. Solo se agregan las mensualidades posteriores al ajuste.
        if ($usuario->proximo_pago_monto !== null
            && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $usuario->proximo_pago)
            && (string) $usuario->proximo_pago < $periodo) {
            return $this->adeudoFijadoPorAdministrador($usuario, $numero, $periodo, $curStart);
        }

        $primerPago = (float) ($usuario->primer_pago ?? 0);
        $tarifa = (float) preg_replace('/[^\d.]/', '', (string) ($usuario->tarifa ?? 0));

        // Cliente con primer pago programado a un mes concreto: se le cobra ese
        // monto en ese mes, y su mensualidad normal a partir del siguiente. Los
        // meses anteriores quedan cubiertos (todavía no le tocaba pagar).
        $primerPagoPeriodo = (string) ($usuario->primer_pago_periodo ?? '');
        $primerPagoReemplazado = $primerPagoPeriodo !== '' && Factura::where('numero_servicio', $numero)
            ->where('payload->ajuste_liquidado', true)
            ->where('periodo', '>=', $primerPagoPeriodo)
            ->where('periodo', '<=', $periodo)
            ->exists();
        if ($primerPagoPeriodo !== '' && preg_match('/^\d{4}-\d{2}$/', $primerPagoPeriodo)
            && ! $primerPagoReemplazado
            && ($this->ultimoPeriodoCubiertoPorPrepay($numero, $tarifa) ?? '') < $primerPagoPeriodo) {
            return $this->adeudoConPrimerPagoProgramado(
                $usuario, $numero, $periodo, $curStart, $today,
                $primerPagoPeriodo, $primerPago, $tarifa
            );
        }

        // Determinar si es el primer periodo de cobro (hasta la fecha de vencimiento del primer pago)
        $esPrimerPeriodo = false;
        $vencimientoPrimerPago = $usuario->primer_pago_vencimiento;
        if ($primerPago > 0 && $vencimientoPrimerPago) {
            // Es primer periodo si estamos antes o en la fecha de vencimiento
            $esPrimerPeriodo = $today->lessThanOrEqualTo(Carbon::parse($vencimientoPrimerPago)->endOfDay());
        }

        // Usar primer_pago como mensualidad si es el primer periodo
        $mensualidad = $esPrimerPeriodo ? $primerPago : $tarifa;

        // Fecha de vencimiento: día 7 del mes de cobro
        $dueDate = $curStart->copy()->day(7)->endOfDay();
        if (! is_finite($mensualidad) || $mensualidad < 0) {
            $mensualidad = 0.0;
        }

        $ultimoPeriodoPagoSuficiente = $this->ultimoPeriodoConPagoSuficiente($numero, $mensualidad, $periodo);
        $ultimoPeriodoPrepay = $this->ultimoPeriodoCubiertoPorPrepay($numero, $mensualidad);
        $ultimoPeriodoCubierto = $this->maxPeriodo($ultimoPeriodoPagoSuficiente, $ultimoPeriodoPrepay);

        // Un pago con monto personalizado liquida exactamente el periodo de
        // su factura, aunque sea menor que la tarifa normal. Si es el movimiento
        // mas reciente, ese periodo es el punto real desde el que se reanuda el cobro.
        $ultimaFactura = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numero)
            ->whereNotNull('periodo')
            ->where('periodo', '<=', $periodo)
            ->orderByDesc('periodo')->orderByDesc('id')
            ->first(['periodo', 'payload']);
        $payloadUltima = $ultimaFactura && is_array($ultimaFactura->payload) ? $ultimaFactura->payload : [];
        if ($ultimaFactura && !empty($payloadUltima['ajuste_liquidado'])) {
            $ultimoPeriodoCubierto = $this->maxPeriodo((string) $ultimaFactura->periodo, $ultimoPeriodoPrepay);
        }

        // Extender cobertura con proximo_pago aunque ya haya facturas (ej. adelanto/transferencia registrado en Excel).
        // proximo_pago = "2026-08" significa que julio ya está cubierto → último cubierto = "2026-07".
        if (!empty($usuario->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', (string) $usuario->proximo_pago)) {
            try {
                $ppLastCovered = $this->periodoStart($usuario->proximo_pago)
                    ->subMonth()->format('Y-m');
                $ultimoPeriodoCubierto = $this->maxPeriodo($ultimoPeriodoCubierto, $ppLastCovered);
            } catch (\Throwable $e) {}
        }

        $mesesAdeudo = 0;
        $desdePeriodo = $periodo;
        if ($ultimoPeriodoCubierto) {
            $lp = $this->periodoStart($ultimoPeriodoCubierto);
            if ($lp->lessThan($curStart)) {
                $mesesAdeudo = $lp->diffInMonths($curStart);
                $desdePeriodo = $lp->copy()->addMonth()->format('Y-m');
            }
        } else {
            // Sin facturas (ej. importado de Excel). Inferir desde cuándo debe.
            if (!empty($usuario->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', $usuario->proximo_pago)) {
                // proximo_pago indica el primer período impago; el mes anterior fue el último cubierto.
                try {
                    $proxPago = $this->periodoStart($usuario->proximo_pago);
                    $lp = $proxPago->copy()->subMonth();
                    if ($lp->lessThan($curStart)) {
                        $mesesAdeudo = $lp->diffInMonths($curStart);
                        $desdePeriodo = $lp->copy()->addMonth()->format('Y-m');
                    } else {
                        $mesesAdeudo = 0;
                        $desdePeriodo = $periodo;
                    }
                } catch (\Throwable $e) {
                    $mesesAdeudo = 1;
                    $desdePeriodo = $periodo;
                }
            } elseif ((float) ($usuario->adeudo_monto ?? 0) > 0 && !empty($usuario->adeudo_descripcion)) {
                // Intentar extraer el período de inicio desde la descripción (ej. "Adeuda mayo 2026").
                $parsedPeriodo = $this->parsePeriodoFromDescripcion((string) $usuario->adeudo_descripcion);
                if ($parsedPeriodo) {
                    try {
                        $descStart = $this->periodoStart($parsedPeriodo);
                        if ($descStart->lessThanOrEqualTo($curStart)) {
                            $desdePeriodo = $parsedPeriodo;
                            $mesesAdeudo = $descStart->diffInMonths($curStart->copy()->addMonth());
                        } else {
                            $mesesAdeudo = 1;
                            $desdePeriodo = $periodo;
                        }
                    } catch (\Throwable $e) {
                        $mesesAdeudo = 1;
                        $desdePeriodo = $periodo;
                    }
                } else {
                    $mesesAdeudo = 1;
                    $desdePeriodo = $periodo;
                }
            } elseif ($esPrimerPeriodo) {
                // Cliente nuevo que todavía no llega a la fecha de vencimiento
                // de su primer pago: no debe nada todavía, sin importar que no
                // tenga facturas ni historial (obvio, acaba de darse de alta).
                $mesesAdeudo = 0;
                $desdePeriodo = $periodo;
            } else {
                // Sin ningún dato (ni facturas, ni adeudo manual, ni proximo_pago,
                // ni descripción): no se congela en "debe 1 mes" para siempre.
                // Desde SIN_HISTORIAL_CUTOFF se acumula una mensualidad más por
                // cada mes que pasa. Ej: 1003 debe 1 mes en jul-2026 (cutoff),
                // 2 meses en ago-2026, 3 en sep-2026, etc.
                //
                // OJO: esto es solo para clientes VIEJOS de los que se perdió el
                // rastro de pagos — nunca debe aplicar a alguien dado de alta
                // DESPUÉS del cutoff, o se le cobrarían meses de antes de que
                // fuera cliente (ej. #5599, contratado en septiembre, no puede
                // deber julio).
                $cutoffStart = $this->periodoStart(self::SIN_HISTORIAL_CUTOFF);
                $fechaContratacion = $usuario->fecha_contratacion ? Carbon::parse($usuario->fecha_contratacion) : null;
                $esClienteAnteriorAlCutoff = ! $fechaContratacion || $fechaContratacion->lessThanOrEqualTo($cutoffStart->copy()->endOfMonth());

                if ($esClienteAnteriorAlCutoff && $curStart->greaterThanOrEqualTo($cutoffStart)) {
                    $mesesAdeudo = $cutoffStart->diffInMonths($curStart) + 1;
                    $desdePeriodo = self::SIN_HISTORIAL_CUTOFF;
                } else {
                    $mesesAdeudo = 1;
                    $desdePeriodo = $periodo;
                }
            }
        }

        if ($ultimaFactura && !empty($payloadUltima['ajuste_liquidado'])
            && (string) $ultimaFactura->periodo < $periodo
            && ($ultimoPeriodoPrepay ?? '') <= (string) $ultimaFactura->periodo) {
            $ultimoPeriodoCubierto = (string) $ultimaFactura->periodo;
            $desdeAjuste = $this->periodoStart($ultimoPeriodoCubierto)->addMonth();
            $desdePeriodo = $desdeAjuste->format('Y-m');
            $mesesAdeudo = $desdeAjuste->diffInMonths($curStart) + 1;
        }

        $recargo = ($today->day >= 8 && $mesesAdeudo >= 1) ? 50.0 : 0.0;
        $moraRow = CargoMora::where('periodo', $periodo)->where('numero_servicio', $numero)->first();
        if ($moraRow) {
            $recargo = max($recargo, (float) $moraRow->monto);
        }
        if ($mesesAdeudo <= 0) {
            $recargo = 0.0;
        }

        $base = max(0.0, $mensualidad * max(0, $mesesAdeudo));
        $pagadoParcial = 0.0;
        try {
            $from = $this->periodoStart($desdePeriodo);
            $to = $curStart->copy()->endOfMonth();
            $pagadoParcial = (float) Factura::whereNull('deleted_at')
                ->where('numero_servicio', $numero)
                ->whereBetween('periodo', [$from->format('Y-m'), $to->format('Y-m')])
                ->sum('total');
        } catch (\Throwable $e) {
            $pagadoParcial = 0.0;
        }
        $pendiente = round(max(0.0, ($base + $recargo) - $pagadoParcial), 2);

        if ($usuario->adeudo_monto > 0) {
            $montoManual = (float) $usuario->adeudo_monto;

            $proxPagoCovers = !empty($usuario->proximo_pago)
                && preg_match('/^\d{4}-\d{2}$/', (string) $usuario->proximo_pago)
                && strcmp((string) $usuario->proximo_pago, $periodo) > 0;

            if ($proxPagoCovers) {
                $pendiente = round(max(0.0, $montoManual - $pagadoParcial), 2);
                $recargo = 0.0;
                $mesesAdeudo = 1;
                $desdePeriodo = $periodo;
            } else {
                // montoManual (adeudo_monto) = deuda manual importada del Excel; representa TODO
                // el adeudo ACUMULADO hasta el mes de corte de importación (junio 2026, incl.).
                // Los meses VIVOS (julio 2026 en adelante) se acumulan a la mensualidad, restando
                // los pagos hechos en esos meses. Así la deuda crece mes a mes sin congelarse y
                // sin inventar meses intermedios (la descripción solo indica el mes inicial).
                // montoManual ya está NETO de pagos al adeudo (marcarComoPagado lo reduce).
                $primerMesVivo = $this->periodoStart(self::ADEUDO_IMPORT_CUTOFF)->addMonth();

                // Si el cliente tiene proximo_pago posterior al cutoff, ese mes ya estaba
                // cubierto (proxPagoCovers) mientras el periodo consultado era anterior a él.
                // Al llegar/pasar ese mes hay que arrancar a contar "meses vivos" desde ahí,
                // no desde el cutoff fijo, o se cuenta ese mes dos veces (una por proximo_pago,
                // otra por la mensualidad extra) rompiendo la regla "mes actual + mensualidad".
                if (!empty($usuario->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', (string) $usuario->proximo_pago)) {
                    try {
                        $proxPagoStart = $this->periodoStart($usuario->proximo_pago);
                        if ($proxPagoStart->greaterThan($primerMesVivo)) {
                            $primerMesVivo = $proxPagoStart;
                        }
                    } catch (\Throwable $e) {}
                }

                $extraMonths = 0;
                if ($primerMesVivo->lessThanOrEqualTo($curStart)) {
                    $extraMonths = $primerMesVivo->diffInMonths($curStart) + 1;
                }
                $pagoExtra = 0.0;
                if ($extraMonths > 0) {
                    $pagoExtra = (float) Factura::whereNull('deleted_at')
                        ->where('numero_servicio', $numero)
                        ->whereBetween('periodo', [$primerMesVivo->format('Y-m'), $periodo])
                        ->sum('total');
                }
                $extra = max(0.0, ($mensualidad * $extraMonths) - $pagoExtra);
                $pendiente = round(max(0.0, $montoManual + $recargo + $extra), 2);

                $mesesAdeudo = max(1, $extraMonths);
                $desdePeriodo = $extraMonths > 0 ? $primerMesVivo->format('Y-m') : $periodo;
            }
        }

        // NOTA: antes había aquí una detección automática de "recargo por pago
        // tardío" que volvía a sumar $50 si el pago del periodo no lo incluía,
        // sin importar que el cobrador hubiera decidido explícitamente no
        // cobrarlo con el selector Recargo Sí/No. Eso contradice la regla real
        // del negocio: el cobrador decide con ese botón, y su decisión es
        // definitiva — un pago registrado (con o sin recargo) siempre liquida
        // el periodo, nunca debe quedar un residuo automático.

        // Detectar si el cliente está cubierto este mes sin deuda (pagó por transferencia/adelanto).
        // Solo se requiere proximo_pago en el futuro; la descripción puede ser vacía.
        $cubiertoEsteMes = (
            $mesesAdeudo <= 0
            && (float) $pendiente <= 0
            && !empty($usuario->proximo_pago)
            && strcmp($usuario->proximo_pago, $periodo) > 0
        );

        $descripcionManualActiva = ((float) ($usuario->adeudo_monto ?? 0) > 0
            || ($usuario->proximo_pago_monto !== null && (string) ($usuario->proximo_pago ?? '') === $periodo))
            ? $usuario->adeudo_descripcion
            : null;
        $desdeMes = $descripcionManualActiva ?: $this->periodoStart($desdePeriodo)->locale('es')->translatedFormat('F Y');
        $hastaMes = $curStart->locale('es')->translatedFormat('F Y');

        $listaMeses = [];
        // REQUERIMIENTO: Si el usuario tiene adeudo manual (importado de Excel), lo incluimos en la lista.
        if ($usuario->adeudo_monto > 0) {
            $listaMeses[] = $usuario->adeudo_descripcion ?: 'Adeudo anterior';
        }
        
        // Si NO tiene adeudo manual o además tiene adeudos por meses, los incluimos
        if ($mesesAdeudo > 0) {
            $temp = $this->periodoStart($desdePeriodo);
            for ($i = 0; $i < $mesesAdeudo; $i++) {
                if ($temp->format('Y-m') !== $periodo) {
                    $listaMeses[] = $temp->locale('es')->translatedFormat('F Y');
                }
                $temp->addMonth();
            }
        }

        return [
            'ok' => true,
            'numero' => $numero,
            'mensualidad' => round($mensualidad, 2),
            'es_primer_periodo' => $esPrimerPeriodo,
            'meses_adeudo' => (int) $mesesAdeudo, // Sin ajuste visual, solo meses reales del calendario
            'lista_meses' => $listaMeses,
            'desde_periodo' => $desdePeriodo,
            'desde_mes_label' => $desdeMes,
            'hasta_periodo' => $periodo,
            'hasta_mes_label' => $hastaMes,
            'ultimo_periodo_cubierto' => $ultimoPeriodoCubierto,
            'recargo' => round($recargo, 2),
            'pagado_parcial' => round($pagadoParcial, 2),
            'pendiente' => $pendiente,
            'vencimiento' => $dueDate->toDateString(),
            'adeudo_manual' => (float) $usuario->adeudo_monto,
            'descripcion_manual' => $descripcionManualActiva,
            'cubierto_este_mes' => $cubiertoEsteMes,
        ];
    }

    /**
     * Adeudo de un cliente cuyo primer pago está programado a un mes concreto,
     * con un monto distinto al de su mensualidad.
     *
     * Ej: alta en agosto, primer pago octubre $15, tarifa $500
     *   agosto, septiembre -> $0 (aún no le tocaba pagar)
     *   octubre            -> $15
     *   noviembre          -> $500 (si ya pagó octubre)
     *   diciembre          -> $1,000 (si no pagó nada desde noviembre)
     */
    private function adeudoConPrimerPagoProgramado(
        Usuario $usuario,
        string $numero,
        string $periodo,
        Carbon $curStart,
        Carbon $today,
        string $primerPagoPeriodo,
        float $primerPago,
        float $tarifa
    ): array {
        $ppStart = $this->periodoStart($primerPagoPeriodo);
        $dueDate = $curStart->copy()->day(7)->endOfDay();
        $hastaMes = $curStart->locale('es')->translatedFormat('F Y');

        // Todavía no le toca pagar: cubierto.
        if ($curStart->lessThan($ppStart)) {
            return [
                'ok' => true,
                'numero' => $numero,
                // Siempre la tarifa del alta: el monto del primer pago va
                // aparte en primer_pago_monto, no sustituye a la mensualidad.
                'mensualidad' => round($tarifa, 2),
                'es_primer_periodo' => true,
                'meses_adeudo' => 0,
                'lista_meses' => [],
                'desde_periodo' => $periodo,
                'desde_mes_label' => $hastaMes,
                'hasta_periodo' => $periodo,
                'hasta_mes_label' => $hastaMes,
                'ultimo_periodo_cubierto' => $ppStart->copy()->subMonth()->format('Y-m'),
                'recargo' => 0.0,
                'pagado_parcial' => 0.0,
                'pendiente' => 0.0,
                'vencimiento' => $ppStart->copy()->day(7)->toDateString(),
                'adeudo_manual' => (float) $usuario->adeudo_monto,
                'descripcion_manual' => $usuario->adeudo_descripcion,
                'cubierto_este_mes' => true,
                'primer_pago_periodo' => $primerPagoPeriodo,
                'primer_pago_monto' => round($primerPago, 2),
            ];
        }

        // El primer pago conserva su importe programado. Los meses posteriores
        // con recibos conservan la tarifa cobrada; los nuevos usan la actual.
        $mesesDespues = (int) $ppStart->diffInMonths($curStart);

        $facturasPagadas = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numero)
            ->whereBetween('periodo', [$primerPagoPeriodo, $periodo])
            ->orderByDesc('id')
            ->get(['periodo', 'total', 'payload']);

        $facturasPorPeriodo = $facturasPagadas->groupBy('periodo');
        $costosPorPeriodo = [$primerPagoPeriodo => $primerPago];
        for ($mes = $ppStart->copy()->addMonth(); $mes->lessThanOrEqualTo($curStart); $mes->addMonth()) {
            $periodoMes = $mes->format('Y-m');
            $costosPorPeriodo[$periodoMes] = $this->mensualidadEnRecibos(
                $facturasPorPeriodo->get($periodoMes, []), $tarifa
            );
        }
        $esperado = array_sum($costosPorPeriodo);

        $pagado = $this->pagosAplicadosSinCreditoAutomatico($facturasPagadas, $costosPorPeriodo);

        $recargo = ($today->day >= 8) ? 50.0 : 0.0;
        $moraRow = CargoMora::where('periodo', $periodo)->where('numero_servicio', $numero)->first();
        if ($moraRow) {
            $recargo = max($recargo, (float) $moraRow->monto);
        }
        // Sin saldo por cobrar no hay recargo que aplicar.
        if ($pagado >= $esperado - 0.01) {
            $recargo = 0.0;
        }

        $pendiente = round(max(0.0, ($esperado + $recargo) - $pagado), 2);
        $mesesAdeudo = $pendiente > 0.01 ? ($mesesDespues + 1) : 0;

        // Los importes se conservan tal como se calculan arriba, pero para el
        // texto del recibo hay que ocultar los periodos que ya quedaron
        // cubiertos. Por ejemplo: primer pago de agosto $140, pagado $140,
        // y septiembre $300 pendiente debe mostrarse como "Adeuda desde
        // septiembre", no desde agosto.
        $desdePeriodoMostrado = $ppStart->copy();
        $saldoAplicado = $pagado;
        $costoPeriodoMostrado = $primerPago;
        while ($desdePeriodoMostrado->lessThan($curStart)
            && $saldoAplicado >= $costoPeriodoMostrado - 0.01) {
            $saldoAplicado -= $costoPeriodoMostrado;
            $desdePeriodoMostrado->addMonth();
            $costoPeriodoMostrado = $costosPorPeriodo[$desdePeriodoMostrado->format('Y-m')];
        }
        $mesesMostrados = $pendiente > 0.01
            ? (int) $desdePeriodoMostrado->diffInMonths($curStart) + 1
            : 0;

        $listaMeses = [];
        if ($pendiente > 0.01) {
            if ((float) ($usuario->adeudo_monto ?? 0) > 0 && !empty($usuario->adeudo_descripcion)) {
                $listaMeses[] = $usuario->adeudo_descripcion;
            }
            $temp = $desdePeriodoMostrado->copy();
            for ($i = 0; $i < $mesesMostrados; $i++) {
                if ($temp->format('Y-m') !== $periodo) {
                    $listaMeses[] = $temp->locale('es')->translatedFormat('F Y');
                }
                $temp->addMonth();
            }
        }

        return [
            'ok' => true,
            'numero' => $numero,
            // Siempre la tarifa del alta (ver nota arriba).
            'mensualidad' => round($tarifa, 2),
            'es_primer_periodo' => $periodo === $primerPagoPeriodo,
            // Estos campos deben describir el adeudo que realmente sigue
            // pendiente, no el mes original del primer pago ya liquidado.
            'meses_adeudo' => $mesesMostrados,
            'lista_meses' => $listaMeses,
            'desde_periodo' => $desdePeriodoMostrado->format('Y-m'),
            'desde_mes_label' => $desdePeriodoMostrado->locale('es')->translatedFormat('F Y'),
            // Campos exclusivos de presentaciÃ³n. No se usan para recalcular
            // el saldo ni para las reglas de corte.
            'desde_periodo_mostrado' => $desdePeriodoMostrado->format('Y-m'),
            'meses_mostrados' => $mesesMostrados,
            'hasta_periodo' => $periodo,
            'hasta_mes_label' => $hastaMes,
            'ultimo_periodo_cubierto' => $desdePeriodoMostrado->copy()->subMonth()->format('Y-m'),
            'recargo' => round($recargo, 2),
            'pagado_parcial' => round($pagado, 2),
            'pendiente' => $pendiente,
            'vencimiento' => $dueDate->toDateString(),
            'adeudo_manual' => (float) $usuario->adeudo_monto,
            'descripcion_manual' => $usuario->adeudo_descripcion,
            'cubierto_este_mes' => $pendiente <= 0.01,
            'primer_pago_periodo' => $primerPagoPeriodo,
            'primer_pago_monto' => round($primerPago, 2),
        ];
    }

    private function ultimoPeriodoConPagoSuficiente(string $numeroServicio, float $mensualidad, string $periodoHasta): ?string
    {
        $ultimoAjusteLiquidado = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numeroServicio)
            ->whereNotNull('periodo')
            ->where('periodo', '<=', $periodoHasta)
            ->where('payload->ajuste_liquidado', true)
            ->max('periodo');

        $facturasPorPeriodo = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numeroServicio)
            ->whereNotNull('periodo')
            ->where('periodo', '<=', $periodoHasta)
            ->orderByDesc('periodo')
            ->orderByDesc('id')
            ->get(['periodo', 'total', 'payload'])
            ->groupBy('periodo');

        foreach ($facturasPorPeriodo as $periodo => $facturas) {
            $p = (string) $periodo;
            if ($p === '') {
                continue;
            }
            // Cambiar el paquete después de pagar no vuelve a abrir ese mes.
            // La tarifa actual solo es respaldo para recibos sin mensualidad.
            $mensualidadPeriodo = $this->mensualidadEnRecibos($facturas, $mensualidad);
            $sum = (float) $facturas->sum('total');
            if ($mensualidad <= 0 || $sum >= $mensualidadPeriodo) {
                return $this->maxPeriodo($p, $ultimoAjusteLiquidado);
            }
        }

        return $ultimoAjusteLiquidado;
    }

    /**
     * Aplica abonos al adeudo acumulado hasta el periodo de cada recibo.
     * El sobrante no paga meses futuros, incluso sin información de recargo.
     * Los ajustes explícitos ya forman parte de los costos por periodo.
     */
    private function pagosAplicadosSinCreditoAutomatico(
        iterable $facturas,
        array $costosPorPeriodo,
        ?string $periodoConCargosIncluidos = null
    ): float {
        $facturasPorPeriodo = collect($facturas)->groupBy('periodo');
        ksort($costosPorPeriodo);
        $acumulado = 0.0;
        $aplicado = 0.0;
        foreach ($costosPorPeriodo as $periodo => $costo) {
            $acumulado += $costo;
            $pagado = (float) $facturasPorPeriodo->get($periodo, collect())
                ->sum(function (Factura $factura) use ($periodoConCargosIncluidos): float {
                    $recargo = $factura->payload['recargo'] ?? 'no';
                    $recargoPagado = $factura->periodo !== $periodoConCargosIncluidos
                        && ($recargo === 'si' || $recargo === true) ? 50.0 : 0.0;

                    return max(0.0, (float) $factura->total - $recargoPagado);
                });
            $aplicado += min(max(0.0, $acumulado - $aplicado), $pagado);
        }

        return round($aplicado, 2);
    }

    /** Recibos ordenados del más reciente al más antiguo; nunca inferir la tarifa de un abono. */
    private function mensualidadEnRecibos(iterable $facturas, float $mensualidadActual): float
    {
        foreach ($facturas as $factura) {
            $monto = $factura->payload['mensualidad'] ?? null;
            if (is_numeric($monto) && is_finite((float) $monto) && (float) $monto > 0) {
                return (float) $monto;
            }
        }

        return $mensualidadActual;
    }

    private function ultimoPeriodoCubiertoPorPrepay(string $numeroServicio, float $mensualidad): ?string
    {
        $facturas = Factura::whereNull('deleted_at')
            ->where('numero_servicio', $numeroServicio)
            ->whereNotNull('periodo')
            ->where(function ($q) {
                $q->where('payload->prepay', 'si')
                    ->orWhere('payload->prepay', true);
            })
            ->orderByDesc('periodo')
            ->orderByDesc('id')
            ->get(['periodo', 'payload']);

        $max = null;
        foreach ($facturas as $f) {
            $payload = is_array($f->payload) ? $f->payload : (is_string($f->payload) ? @json_decode($f->payload, true) : []);
            $monthsDeclared = (int) ($payload['prepay_months'] ?? 0);
            if ($monthsDeclared <= 0) {
                continue;
            }
            $prepayPaid = (float) ($payload['prepay_total'] ?? 0);
            $monthsEffective = $monthsDeclared;
            $mensualidadPagada = $this->mensualidadEnRecibos([$f], $mensualidad);
            if ($mensualidadPagada > 0 && $prepayPaid > 0) {
                $monthsEffective = $this->prepayEffectiveMonths($mensualidadPagada, $monthsDeclared, $prepayPaid);
            }
            if ($monthsEffective <= 0) {
                continue;
            }
            try {
                $end = PrepayDashboardService::venceAt(
                    $this->periodoStart((string) $f->periodo),
                    $monthsEffective,
                    ($payload['prepay_next_month'] ?? false) === true
                )->format('Y-m');
                $max = $this->maxPeriodo($max, $end);
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $max;
    }

    private function prepayEffectiveMonths(float $mensualidad, int $monthsDeclared, float $prepayPaid): int
    {
        $max = 0;
        for ($m = 1; $m <= $monthsDeclared; $m++) {
            $expected = $this->prepayExpectedTotal($mensualidad, $m);
            if ($expected <= 0) {
                continue;
            }
            if ($expected <= $prepayPaid + 0.00001) {
                $max = $m;
            }
        }

        return $max;
    }

    private function prepayExpectedTotal(float $mensualidad, int $months): float
    {
        $mens = (int) round($mensualidad);
        if ($months <= 0) {
            return 0.0;
        }
        if ($months <= 5) {
            return round($mensualidad * $months, 2);
        }
        $matrix = [
            6 => ['percent' => 10, 'totals' => [300 => 1620, 400 => 2160, 500 => 2700, 600 => 3240]],
            7 => ['percent' => 11, 'totals' => [300 => 1869, 400 => 2492, 500 => 3115, 600 => 3738]],
            8 => ['percent' => 12, 'totals' => [300 => 2112, 400 => 2816, 500 => 3520, 600 => 4224]],
            9 => ['percent' => 13, 'totals' => [300 => 2349, 400 => 3132, 500 => 3915, 600 => 4698]],
            10 => ['percent' => 14, 'totals' => [300 => 2580, 400 => 3440, 500 => 4300, 600 => 5160]],
            11 => ['percent' => 15, 'totals' => [300 => 2805, 400 => 3740, 500 => 4675, 600 => 5610]],
            12 => ['percent' => 16, 'totals' => [300 => 3024, 400 => 4032, 500 => 5040, 600 => 6048]],
        ];
        $info = $matrix[$months] ?? null;
        if ($info && isset($info['totals'][$mens])) {
            return (float) $info['totals'][$mens];
        }
        $percent = (float) ($info['percent'] ?? 0);
        $base = $mensualidad * $months;

        return round($base * (1 - ($percent / 100)), 2);
    }

    /**
     * Determina si un usuario debe estar cortado según su adeudo. Desde el
     * inicio de un mes nuevo, un adeudo anterior entra a corte; adeudar
     * solamente el mes actual no genera corte.
     */
    public function debeSerCortado(Usuario $usuario, array $adeudo, string $mesActual, int $diaDelMes): bool
    {
        $mesesAdeudo = $adeudo['meses_adeudo'] ?? 0;
        $desdePeriodo = $adeudo['desde_periodo'] ?? $mesActual;

        if ($mesesAdeudo >= 1 && $desdePeriodo < $mesActual) {
            return true;
        }

        // Adeudo manual (importado)
        if ($usuario->adeudo_monto <= 0) {
            return false;
        }

        $parsedPeriodo = $this->parsePeriodoFromDescripcion($usuario->adeudo_descripcion ?? '');
        if ($parsedPeriodo && $parsedPeriodo < $mesActual) {
            return true;
        }

        if (! empty($usuario->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', $usuario->proximo_pago)) {
            if ($usuario->proximo_pago < $mesActual) {
                return true;
            }
        }

        return false;
    }

    /**
     * Semáforo de pago para las listas de clientes, con la misma regla que Cortes:
     * 'al-corriente' (verde); 'mes-actual' (amarillo) = solo debe el mes en curso,
     * todavía no se corta; 'corte' (rojo) = debe el mes en curso y el mes pasado;
     * 'moroso' (negro) = debe dos meses anteriores o más, además del mes en curso.
     */
    public function puntoPago(Usuario $usuario, array $adeudo, string $mesActual, int $diaDelMes): string
    {
        if (! $this->debeSerCortado($usuario, $adeudo, $mesActual, $diaDelMes)) {
            return ((float) ($adeudo['pendiente'] ?? 0)) <= 0.01 ? 'al-corriente' : 'mes-actual';
        }

        $desde = $this->periodoMasAntiguoAdeudado($usuario, $adeudo, $mesActual);

        return $this->mesesEntre($desde, $mesActual) >= 2 ? 'moroso' : 'corte';
    }

    /**
     * Primer mes que el cliente sigue debiendo, con las mismas fuentes que
     * debeSerCortado(): el adeudo calculado y, si tiene adeudo manual
     * (importado), el mes de su descripción o su proximo_pago vencido.
     */
    private function periodoMasAntiguoAdeudado(Usuario $usuario, array $adeudo, string $mesActual): string
    {
        $candidatos = [];

        if (($adeudo['meses_adeudo'] ?? 0) >= 1 && ! empty($adeudo['desde_periodo'])) {
            $candidatos[] = (string) $adeudo['desde_periodo'];
        }

        if ((float) ($usuario->adeudo_monto ?? 0) > 0) {
            $parsedPeriodo = $this->parsePeriodoFromDescripcion($usuario->adeudo_descripcion ?? '');
            if ($parsedPeriodo) {
                $candidatos[] = $parsedPeriodo;
            }
            if (! empty($usuario->proximo_pago) && preg_match('/^\d{4}-\d{2}$/', (string) $usuario->proximo_pago)) {
                $candidatos[] = (string) $usuario->proximo_pago;
            }
        }

        $candidatos = array_filter($candidatos, fn ($p) => preg_match('/^\d{4}-\d{2}$/', $p) === 1);

        return $candidatos ? min($candidatos) : $mesActual;
    }

    /** Meses completos de $desde a $hasta, ambos en formato "YYYY-MM". */
    private function mesesEntre(string $desde, string $hasta): int
    {
        [$y1, $m1] = array_map('intval', explode('-', $desde));
        [$y2, $m2] = array_map('intval', explode('-', $hasta));

        return ($y2 * 12 + $m2) - ($y1 * 12 + $m1);
    }

    /**
     * Aplica un pago sobre el adeudo manual (importado) de un usuario: si el
     * pago cubre el adeudo completo lo limpia, si es parcial lo reduce.
     * Guarda el valor previo dentro del payload de la factura
     * (adeudo_monto_previo / adeudo_descripcion_previa) para que, si la
     * factura se cancela después, se pueda restaurar (mismo patrón que
     * FacturaService::marcarComoPagado, usado por Admin/Pagos).
     *
     * Devuelve ['payload' => array, 'adeudo_monto' => float, 'adeudo_descripcion' => ?string].
     * Si no había adeudo manual o no se pagó nada, regresa el payload intacto.
     */
    public function aplicarPagoAAdeudoManual(Usuario $usuario, float $totalPagado, array $payload): array
    {
        $adeudoMonto = (float) ($usuario->adeudo_monto ?? 0);

        if ($adeudoMonto <= 0 || $totalPagado <= 0) {
            return [
                'payload' => $payload,
                'adeudo_monto' => $usuario->adeudo_monto,
                'adeudo_descripcion' => $usuario->adeudo_descripcion,
            ];
        }

        // Chivato/Pozo Hondo/Rosalito no tienen "Modificar total": el único
        // monto ajustable es el recargo (Sí/No), decisión manual del cobrador.
        // Sea cual sea el total resultante, la transacción siempre liquida el
        // periodo completo — nunca debe quedar un residuo de adeudo por no
        // haber cobrado el recargo (a diferencia de Transferencias, donde el
        // monto sí puede ser un pago genuinamente parcial).
        $payload['adeudo_monto_previo'] = $adeudoMonto;
        $payload['adeudo_descripcion_previa'] = $usuario->adeudo_descripcion;

        return [
            'payload' => $payload,
            'adeudo_monto' => 0,
            'adeudo_descripcion' => null,
        ];
    }

    /**
     * Atajo: calcula el adeudo y evalúa debeSerCortado() para un número de
     * servicio, usando el estado actual (antes de registrar un nuevo pago).
     */
    public function debeSerCortadoPorNumero(string $numeroServicio): bool
    {
        $usuario = Usuario::where('numero_servicio', (string) $numeroServicio)->first();
        if (! $usuario) {
            return false;
        }

        $adeudo = $this->calcularAdeudoUsuario((string) $numeroServicio);

        return $this->debeSerCortado($usuario, $adeudo, now()->format('Y-m'), now()->day);
    }

    /**
     * El importe fijado reemplaza el saldo hasta su periodo. Si no se paga,
     * se conserva y se suma la tarifa por cada mes posterior, sin reconstruir
     * adeudos anteriores.
     */
    private function adeudoFijadoPorAdministrador(
        Usuario $usuario,
        string $numero,
        string $periodo,
        Carbon $curStart
    ): array {
        $tarifa = (float) preg_replace('/[^\d.]/', '', (string) ($usuario->tarifa ?? 0));
        $monto = round(max(0.0, (float) $usuario->proximo_pago_monto), 2);
        $inicio = $this->periodoStart((string) $usuario->proximo_pago);
        $mesesPosteriores = (int) $inicio->diffInMonths($curStart);

        // El ajuste reemplaza los pagos que ya existían, no los recibidos
        // después. Usar el ID permite distinguirlos incluso en el mismo
        // segundo y reconocer transferencias capturadas al mes siguiente.
        // Los saldos antiguos no guardaban este límite: sus recibos vigentes
        // del periodo también deben reconocerse, en lugar de ignorarlos todos.
        $facturas = Factura::where('numero_servicio', $numero)
            ->where('id', '>', (int) ($usuario->proximo_pago_factura_id ?? 0))
            ->whereBetween('periodo', [$usuario->proximo_pago, $periodo])
            ->get(['periodo', 'total', 'payload']);
        // El ajuste conserva su importe autorizado, incluidos cargos. Los
        // pagos posteriores liquidan lo acumulado sin generar crédito futuro.
        $costosPorPeriodo = [(string) $usuario->proximo_pago => $monto];
        for ($mes = $inicio->copy()->addMonth(); $mes->lessThanOrEqualTo($curStart); $mes->addMonth()) {
            $costosPorPeriodo[$mes->format('Y-m')] = $tarifa;
        }
        $pagado = $this->pagosAplicadosSinCreditoAutomatico(
            $facturas, $costosPorPeriodo, (string) $usuario->proximo_pago
        );
        $pendiente = round(max(0.0, $monto + ($tarifa * $mesesPosteriores) - $pagado), 2);
        $recargo = 0.0;
        if ($pendiente > 0.01) {
            $recargo = now()->day >= 8 ? 50.0 : 0.0;
            $moraRow = CargoMora::where('periodo', $periodo)->where('numero_servicio', $numero)->first();
            if ($moraRow) {
                $recargo = max($recargo, (float) $moraRow->monto);
            }
            $pendiente = round($pendiente + $recargo, 2);
        }

        // Aplicar los abonos al saldo más antiguo para que los meses del
        // recibo y las reglas de corte describan únicamente lo pendiente.
        $desde = $inicio->copy();
        $saldoAplicado = $pagado;
        $costoPeriodo = $monto;
        while ($desde->lessThan($curStart) && $saldoAplicado >= $costoPeriodo - 0.01) {
            $saldoAplicado -= $costoPeriodo;
            $desde->addMonth();
            $costoPeriodo = $tarifa;
        }
        $mesesAdeudo = $pendiente > 0.01 ? (int) $desde->diffInMonths($curStart) + 1 : 0;
        $listaMeses = [];
        for ($mes = $desde->copy(); $mesesAdeudo > 0 && $mes->lessThan($curStart); $mes->addMonth()) {
            $listaMeses[] = $mes->locale('es')->translatedFormat('F Y');
        }

        $descripcion = trim((string) ($usuario->adeudo_descripcion ?? ''));
        if ($desde->greaterThan($inicio) || $pendiente <= 0.01) {
            $descripcion = '';
        }
        $mesLabel = $curStart->locale('es')->translatedFormat('F Y');

        return [
            'ok' => true,
            'numero' => $numero,
            'mensualidad' => round($tarifa, 2),
            'es_primer_periodo' => false,
            'meses_adeudo' => $mesesAdeudo,
            'lista_meses' => $listaMeses,
            'desde_periodo' => $desde->format('Y-m'),
            'desde_mes_label' => $descripcion !== '' ? $descripcion : $desde->locale('es')->translatedFormat('F Y'),
            'hasta_periodo' => $periodo,
            'hasta_mes_label' => $mesLabel,
            'ultimo_periodo_cubierto' => $pendiente <= 0.01 ? $periodo : $desde->copy()->subMonth()->format('Y-m'),
            'recargo' => round($recargo, 2),
            'pagado_parcial' => round($pagado, 2),
            'pendiente' => $pendiente,
            'vencimiento' => $curStart->copy()->day(7)->endOfDay()->toDateString(),
            'adeudo_manual' => 0.0,
            'descripcion_manual' => $descripcion !== '' ? $descripcion : null,
            'cubierto_este_mes' => $pendiente <= 0.01,
        ];
    }

    private function servicioCancelado(Usuario $usuario): bool
    {
        if ((int) $usuario->estatus_servicio_id === 3) {
            return true;
        }

        $nombre = strtolower(trim((string) optional($usuario->estatusServicio)->nombre));

        return in_array($nombre, ['cancelado', 'baja', 'eliminado', 'inactivo'], true);
    }

    private function adeudoLiquidado(Usuario $usuario, string $numero, string $periodo, Carbon $curStart): array
    {
        $tarifa = (float) preg_replace('/[^\d.]/', '', (string) ($usuario->tarifa ?? 0));
        $dueDate = $curStart->copy()->day(7)->endOfDay();
        $desdeMes = $curStart->locale('es')->translatedFormat('F Y');

        return [
            'ok' => true,
            'numero' => $numero,
            'mensualidad' => round($tarifa, 2),
            'es_primer_periodo' => false,
            'meses_adeudo' => 0,
            'lista_meses' => [],
            'desde_periodo' => $periodo,
            'desde_mes_label' => $desdeMes,
            'hasta_periodo' => $periodo,
            'hasta_mes_label' => $desdeMes,
            'ultimo_periodo_cubierto' => $periodo,
            'recargo' => 0.0,
            'pagado_parcial' => 0.0,
            'pendiente' => 0.0,
            'vencimiento' => $dueDate->toDateString(),
            'adeudo_manual' => 0.0,
            'descripcion_manual' => null,
            'cubierto_este_mes' => true,
        ];
    }

    public function parsePeriodoFromDescripcion(string $desc): ?string
    {
        $meses = [
            'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4,
            'mayo' => 5, 'junio' => 6, 'julio' => 7, 'agosto' => 8,
            'septiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
        ];
        $pattern = '/(' . implode('|', array_keys($meses)) . ')\s+(\d{4})/i';
        if (preg_match($pattern, strtolower($desc), $m)) {
            return sprintf('%04d-%02d', (int) $m[2], $meses[$m[1]]);
        }

        // Intento secundario: buscar mes sin año (asumir año actual si es adeudo manual)
        $patternMes = '/(' . implode('|', array_keys($meses)) . ')/i';
        if (preg_match($patternMes, strtolower($desc), $m)) {
            return sprintf('%04d-%02d', (int) date('Y'), $meses[$m[1]]);
        }

        return null;
    }

    private function maxPeriodo(?string $a, ?string $b): ?string
    {
        if (! $a) {
            return $b;
        }
        if (! $b) {
            return $a;
        }
        try {
            // Comparación lexicográfica: el formato "YYYY-MM" ordena igual que
            // fechas reales, y evita el desborde de Carbon::createFromFormat('Y-m', ...)
            // (ver periodoStart()).
            return strcmp($b, $a) > 0 ? $b : $a;
        } catch (\Throwable $e) {
            return $a ?: $b;
        }
    }
}
