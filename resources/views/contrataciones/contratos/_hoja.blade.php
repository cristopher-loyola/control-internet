{{--
    Carátula del contrato de adhesión, copiada de los Word originales.
    Texto fijo: $contrato (config/contratos.php) y $proveedor. Datos del cliente y del paquete elegido: Alpine (f.*, paquete, red).
    Pago y autorizaciones van en blanco: se llenan a mano.
--}}
@php
    $comodato = $contrato['formato'] === 'comodato';
    $proveedorTxt = $comodato ? 'PROVEEDOR' : 'proveedor';
    $suscriptorTxt = $comodato ? 'SUSCRIPTOR' : 'Suscriptor';
    $logo = asset('images/contratos/logo.png');
@endphp

@php
    $encabezado = function () use ($contrato, $proveedor, $logo, $comodato) {
        $lineas = collect($contrato['encabezado'])->map(fn ($l) => e($l))->implode('<br>');
        $correo = '<a href="mailto:' . e($proveedor['correo']) . '">' . e($proveedor['correo']) . '</a>';
        $web = '<a href="' . e($contrato['web']) . '">' . e($contrato['web_texto']) . '</a>';
        $contacto = $comodato
            ? '<span class="n">' . $correo . '<br>' . $web . '</span>'
            : 'EMAIL: ' . $correo . '<br>PAGINA WEB: ' . $web;

        return '<table class="ch-encabezado"><colgroup><col style="width:46%"><col></colgroup><tr>'
            . '<td class="ch-logo"><img src="' . e($logo) . '" alt="Control Internet"></td>'
            . '<td class="d b">CONTROL INTERNET<br>' . $lineas . '<br>' . $contacto . '</td>'
            . '</tr></table>';
    };
    $conceptos = function (string $titulo, ?string $subtitulo = null) {
        return '<table><colgroup><col style="width:5%"><col style="width:31%"><col style="width:8%"><col style="width:6%"><col style="width:5%"><col style="width:31%"><col style="width:8%"><col style="width:6%"></colgroup>'
            . '<tr><td colspan="8" class="banda">' . e($titulo) . ($subtitulo ? '<br>' . e($subtitulo) : '') . '</td></tr>'
            . '<tr><td class="b">1.-</td><td colspan="3"></td><td class="b">2.-</td><td colspan="3"></td></tr>'
            . '<tr><td colspan="2" class="b">DESCRIPCIÓN</td><td class="b">COSTO:</td><td></td><td colspan="2" class="b">DESCRIPCIÓN</td><td class="b">COSTO:</td><td></td></tr>'
            . '<tr class="alto2"><td colspan="4"></td><td colspan="4"></td></tr></table>';
    };
@endphp

<div class="ch-hojas" id="cn-hojas" x-ref="hojas" style="--banda: {{ $contrato['banda'] }}">
    {{-- ========== Hoja 1 ========== --}}
    <section class="ch-pagina">
        {!! $encabezado() !!}

        <div class="bloque">
            <table>
                <tr><td class="banda">SUSCRIPTOR <span x-text="f.numero"></span></td></tr>
            </table>
            <table>
                <tr class="alto"><td class="c" x-text="f.nombre"></td><td class="c" x-text="f.paterno"></td><td class="c" x-text="f.materno"></td></tr>
                <tr class="etq"><td>Nombre</td><td>Apellido Paterno</td><td>Apellido Materno</td></tr>
                <tr><td colspan="3" class="banda">DOMICILIO</td></tr>
            </table>
            <table>
                <colgroup><col style="width:28%"><col style="width:6%"><col style="width:6%"><col style="width:22%"><col style="width:17%"><col style="width:10%"><col style="width:11%"></colgroup>
                <tr class="alto">
                    <td x-text="f.calle"></td><td x-text="f.ext"></td><td x-text="f.int"></td><td x-text="f.colonia"></td>
                    <td x-text="f.municipio"></td><td class="c" x-text="f.estado"></td><td class="c" x-text="f.cp"></td>
                </tr>
                <tr class="etq"><td>Calle</td><td>#Ext.</td><td>#Int.</td><td>Colonia</td><td>Alcaldía/Municipio</td><td>Estado</td><td>C.P.</td></tr>
            </table>
            <table>
                <colgroup><col style="width:25%"><col style="width:22%"><col style="width:10%"><col style="width:20%"><col style="width:6%"><col style="width:17%"></colgroup>
                <tr class="alto">
                    <td class="b">TELÉFONO {{ $comodato ? 'Fijo' : 'FIJO' }} <span class="caja" :class="{ si: f.tipo_tel === 'fijo' }"></span> Móvil <span class="caja" :class="{ si: f.tipo_tel === 'movil' }"></span></td>
                    <td x-text="f.telefono"></td>
                    <td class="b c">Whatsapp</td>
                    <td x-text="f.whatsapp"></td>
                    <td class="b">RFC</td>
                    <td x-text="f.rfc"></td>
                </tr>
            </table>
        </div>

        <div class="bloque">
            <table>
                <colgroup><col style="width:23%"><col style="width:17%"><col style="width:14%"><col style="width:18%"><col style="width:28%"></colgroup>
                <tr><td colspan="5" class="banda">SERVICIO DE INTERNET FIJO</td></tr>
                <tr>
                    <td class="b {{ $comodato ? '' : 'c' }}">DESCRIPCIÓN PAQUETE/OFERTA
                        <br><span x-text="f.paquete"></span></td>
                    <td colspan="2" class="b"><div class="c">TARIFA</div>FOLIO IFT:<br><span x-text="paquete.folio"></span></td>
                    <td class="b c">FECHA DE PAGO<br>Modalidad<br>{{ $comodato ? 'Mensualidades' : 'mensualidades' }} fijas<br>POR ADELANTADO</td>
                    <td>Del 01 al 07 de cada mes. Corte de servicio el 08 del mes en curso. Cargo por reconexión $50.00</td>
                </tr>
                <tr>
                    {{-- Megas y tecnología van sin línea entre ellas: el borde es compartido, se quita en las dos celdas --}}
                    <td class="b c" style="border-bottom:0"><span x-text="paquete.descarga"></span> Mb de descarga<br><br><span x-text="paquete.subida"></span> Mb de subida</td>
                    <td class="b">{{ $comodato ? 'Total, Mensualidad' : 'Total Mensualidad' }}</td>
                    <td class="b" x-text="@js($comodato ? '$ ' : '$') + paquete.cuota + ' M.N'"></td>
                    @if ($contrato['plazo_forzoso'])
                        <td class="b c">VIGENCIA DEL CONTRATO</td>
                        <td class="b c">PLAZO FORZOSO DE:<br>{{ $contrato['plazo_forzoso'] }}</td>
                    @else
                        <td colspan="2" class="b c">VIGENCIA Y PENALIDAD</td>
                    @endif
                </tr>
                <tr>
                    <td class="b c" style="border-top:0" x-text="red.tecnologia"></td>
                    <td class="b">Aplica Tarifa por Reconexión:<br><span class="ch-sino">SI <span class="caja si"></span> NO <span class="caja"></span></span></td>
                    <td class="b">{{ $contrato['reconexion'] }} M.N</td>
                    @if ($contrato['plazo_forzoso'])
                        <td class="b c">PENALIDAD</td>
                        <td class="b c">{{ $contrato['penalidad'] }}</td>
                    @else
                        <td colspan="2" class="b c"><span class="caja si"></span> Indefinido y sin Penalidad</td>
                    @endif
                </tr>
                <tr><td colspan="5" class="b c">En el Estado de cuenta y/o factura se podrá visualizar la fecha de corte del servicio y fecha de pago.</td></tr>
            </table>
        </div>

        <table class="ch-lado">
            <colgroup><col style="width:49%"><col style="width:2%"><col style="width:49%"></colgroup>
            <tr>
                <td>
                    <div class="bloque">
                        <table>
                            <colgroup><col style="width:36%"><col></colgroup>
                            <tr><td colspan="2" class="b c">DATOS DEL EQUIPO<br>
                                @if ($comodato) _______________________Entregado en: {{ $contrato['equipo_entrega'] }}
                                @else Equipo entregado en&nbsp;&nbsp; {{ $contrato['equipo_entrega'] }} @endif</td></tr>
                            <tr><td class="b c">Marca:</td><td x-text="f.marca"></td></tr>
                            <tr><td class="b c">Modelo:</td><td x-text="f.modelo"></td></tr>
                            <tr><td class="b c">Número de Serie:</td><td x-text="f.serie"></td></tr>
                            <tr><td class="b c">Número de Equipos:</td><td x-text="f.equipos"></td></tr>
                            @if ($contrato['compra_venta'])
                                <tr><td colspan="2" class="b">Cantidad a pagar por equipo en caso de compra-venta:<br>{{ $contrato['compra_venta'] }} total por <span class="caja"></span>mes <span class="caja"></span>pago único</td></tr>
                            @else
                                <tr><td class="b c">Garantía de cumplimiento de obligación:</td><td>Pagaré para garantizar la devolución del equipo entregado en comodato.</td></tr>
                            @endif
                        </table>
                    </div>
                </td>
                <td></td>
                <td>
                    <div class="bloque">
                        <table>
                            <colgroup><col style="width:20%"><col style="width:40%"><col style="width:15%"><col style="width:25%"></colgroup>
                            <tr><td colspan="4" class="b c">INSTALACIÓN DEL EQUIPO</td></tr>
                            <tr><td colspan="2" class="b c">Domicilio Instalación:</td><td colspan="2" x-text="domicilioInstalacion"></td></tr>
                            <tr><td class="b">Fecha:</td><td x-text="fechaTexto(f.fecha)"></td><td class="b">Hora:</td><td>{{ config('contratos.hora_instalacion') }}</td></tr>
                            @if ($contrato['costo_instalacion'])
                                <tr><td class="b">Costo</td><td colspan="3" x-text="precioTexto"></td></tr>
                            @else
                                <tr><td class="b">Costo</td><td colspan="3">{{ $contrato['costo'] }}</td></tr>
                            @endif
                            <tr><td colspan="4">EL PROVEEDOR" deberá efectuar las instalaciones y empezar a prestar el servicio en un plazo que no exceda de {{ $contrato['dias_instalacion'] }} días hábiles posteriores a la firma del contrato.</td></tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div class="bloque">
            <table>
                <colgroup><col style="width:27%"><col></colgroup>
                <tr><td colspan="2" class="banda">MÉTODO DE PAGO</td></tr>
                <tr>
                    <td rowspan="2" class="b ch-opciones">
                        <span class="caja si"></span> Efectivo:<br>
                        <span class="caja"></span> Domiciliado con Tarjeta:<br>
                        <span class="caja"></span> Transferencia Bancaria<br>
                        <span class="caja"></span> Depósito a cuenta Bancaria
                    </td>
                    <td class="b">Datos para el método de pago elegido{{ $comodato ? '.' : '' }}</td>
                </tr>
                <tr>
                    <td>Efectivo: {{ $proveedor['pago_efectivo'] }}<br>
                        Transferencia bancaria: {{ $proveedor['pago_transferencia'] }}<br>
                        Deposito a cuenta: {{ $proveedor['pago_deposito'] }}</td>
                </tr>
            </table>
        </div>

        <div class="bloque">
            <table>
                <colgroup><col style="width:10%"><col style="width:40%"><col style="width:18%"><col style="width:32%"></colgroup>
                <tr><td colspan="4" class="banda">AUTORIZACIÓN PARA CARGO DE TARJETA DE CRÉDITO O DÉBITO</td></tr>
                <tr>
                    <td colspan="4" class="c">Por medio de la presente SÍ <span class="caja"></span> NO <span class="caja"></span> autorizo a "EL PROVEEDOR", para que cargue a mi tarjeta de crédito o débito, la cantidad por concepto de servicios que mensualmente me presta. La vigencia de los cargos será por ________________ meses.
                        <br><br>__________________<br><b>Firma</b></td>
                </tr>
                <tr><td class="b">Banco:</td><td></td><td class="b">Número de Tarjeta:</td><td></td></tr>
            </table>
            {!! $conceptos('SERVICIOS ADICIONALES') !!}
        </div>

        <p class="ch-num">1</p>
    </section>

    {{-- ========== Hoja 2 ========== --}}
    <section class="ch-pagina">
        {!! $encabezado() !!}

        <div class="bloque">
            {!! $conceptos('CONCEPTOS FACTURABLES', '(Ejemplo: Costo por cambio de domicilio, Costos administrativos adicionales)') !!}
            <table>
                <colgroup><col style="width:10%"><col style="width:13%"><col style="width:24%"><col style="width:15%"><col style="width:22%"><col style="width:16%"></colgroup>
                <tr><td colspan="6" class="banda">EL SUSCRIPTOR AUTORIZA SE LE ENVIE POR CORREO ELECTRÓNICO:</td></tr>
                {{-- Marcas fijas: Carta y Contrato siempre SI; Factura se marca a mano --}}
                <tr>
                    <td class="b">Factura</td><td class="b">SI <span class="caja"></span> NO <span class="caja"></span></td>
                    <td class="b">Carta de Derechos Mínimos</td><td class="b">SI <span class="caja si"></span> NO <span class="caja"></span></td>
                    <td class="b">Contrato de Adhesión</td><td class="b">SI <span class="caja si"></span> NO <span class="caja"></span></td>
                </tr>
            </table>
            <table>
                <colgroup><col style="width:28%"><col style="width:28%"><col style="width:18%"><col style="width:26%"></colgroup>
                <tr class="alto"><td class="b c">CORREO ELECTRÓNICO AUTORIZADO:</td><td class="c correo" x-text="f.correo"></td><td class="b c">FIRMA SUSCRIPTOR:</td><td></td></tr>
                <tr><td colspan="4" class="banda">AUTORIZACIÓN PARA USO DE INFORMACIÓN DEL SUSCRIPTOR</td></tr>
                <tr>
                    {{-- Marcas fijas: 1 siempre NO (no se ceden datos), 2 siempre SI (acepta llamadas de promociones) --}}
                    <td colspan="4" class="ch-autoriza">
                        <p>1. El {{ $suscriptorTxt }} SI <span class="caja"></span> NO <span class="caja si"></span> autoriza que su información sea cedida o transmitida por el {{ $proveedorTxt }} a terceros con fines mercadotécnicos o publicitarios. <b>FIRMA</b>_________________</p>
                        <p>2. El {{ $comodato ? 'SUSCRIPTOR' : 'suscriptor' }} acepta SI <span class="caja si"></span> NO <span class="caja"></span> recibir llamadas del {{ $proveedorTxt }} de promociones de servicios o paquetes. <b>FIRMA</b>_______________</p>
                    </td>
                </tr>
                <tr><td colspan="4" class="banda">MEDIOS DE CONTACTO DEL PROVEEDOR PARA QUEJAS, ACLARACIONES, CONSULTAS Y CANCELACIONES</td></tr>
            </table>
            <table>
                <colgroup><col style="width:27%"><col style="width:26%"><col></colgroup>
                <tr><td class="b">TELÉFONO:</td><td class="b">{{ $proveedor['telefono'] }}</td><td>Disponible las 24 horas del día los 7 días de la semana</td></tr>
                <tr><td class="b">CORREO ELECTRÓNICO:</td><td class="c"><a href="mailto:{{ $proveedor['correo'] }}">{{ $proveedor['correo'] }}</a></td><td>Disponible las 24 horas del día los 7 días de la semana</td></tr>
                <tr><td class="b">CENTROS DE ATENCIÓN A CLIENTES:</td><td colspan="2">Consultar horarios disponibles, días disponibles y centros de atención a clientes disponibles en la página de internet{{ $comodato ? '' : ':' }} <a href="{{ $contrato['web'] }}">{{ $contrato['web_texto'] }}</a></td></tr>
                <tr><td colspan="3" class="banda">LA PRESENTE CARÁTULA Y EL CONTRATO DE ADHESIÓN SE ENCUENTRAN DISPONIBLES EN:</td></tr>
            </table>
            <table>
                <colgroup><col style="width:44%"><col></colgroup>
                <tr><td>1.&nbsp; La página del {{ $proveedorTxt }}</td><td>{{ $comodato ? '' : ': ' }}<a href="{{ $contrato['web'] }}">{{ $contrato['web_texto'] }}</a></td></tr>
                <tr><td>2.&nbsp; Buró comercial de PROFECO</td><td>https://burocomercial.profeco.gob.mx/</td></tr>
                <tr><td>3.&nbsp; Físicamente en los centros de atención del {{ $proveedorTxt }}</td><td>Consultar centros de atención a clientes en{{ $comodato ? '' : ' :' }} <a href="{{ $contrato['web'] }}">{{ $contrato['web_texto'] }}</a></td></tr>
            </table>
            <table>
                <tr>
                    <td class="ch-profeco">
                        <p class="b">LA PRESENTE CARÁTULA SE RIGE CONFORME A LAS CLÁUSULAS DEL CONTRATO DE ADHESIÓN REGISTRADO EN PROFECO EL {{ $contrato['profeco_fecha'] }}{{ $comodato ? ',' : ' ,' }} CON NÚMERO: {{ $contrato['profeco_numero'] }} DISPONIBLE EN EL SIGUIENTE CÓDIGO:</p>
                        <img class="ch-qr" src="{{ asset($contrato['qr']) }}" alt="Código QR del contrato {{ $contrato['profeco_numero'] }}">
                        <p class="b {{ $comodato ? '' : 'c' }}">LAS FIRMAS INSERTAS ABAJO SON LA ACEPTACIÓN DE LA PRESENTE CARÁTULA Y CLAUSULADO DEL CONTRATO CON NÚMERO @if ($comodato)<span x-text="f.numero"></span>@endif</p>
                    </td>
                </tr>
            </table>
        </div>

        <p class="ch-firmado">Este contrato se firmó por duplicado en la Ciudad de San Luis de la Paz, Gto. <span x-text="fechaTexto(f.fecha)"></span></p>

        <table class="ch-firmas">
            <tr>
                <td><span class="ch-linea">{{ $proveedor['firma'] }}</span><br><br><b>PROVEEDOR</b></td>
                <td><span class="ch-linea" x-text="nombreCompleto || ' '"></span><br><br><b>SUSCRIPTOR</b></td>
            </tr>
        </table>

        <p class="ch-num">2</p>
    </section>

    {{-- ========== Hoja 3: pagaré (solo comodato) ========== --}}
    @if ($contrato['pagare'])
        @php
            $pagare = $contrato['pagare'];
            $montoCorto = str_replace(' ', '', $pagare['monto']);
        @endphp
        <section class="ch-pagina">
            {!! $encabezado() !!}

            <div class="ch-pagare">
                <p class="b">PAGARÉ</p>
                <p class="d">BUENO POR {{ $pagare['monto'] }} ({{ $pagare['monto_letra'] }})</p>
                <p class="d">Ciudad de San Luis de la Paz, Gto.,&nbsp; a <span x-text="fechaTexto(f.fecha)"></span>.</p>
                <p>Por el presente pagaré reconozco deber y me obligo a pagar incondicionalmente en esta Ciudad a <b>{{ mb_strtoupper($proveedor['nombre']) }}</b> la cantidad de {{ $montoCorto }} ({{ $pagare['monto_letra'] }}) por cada equipo que se haya entregado y no haya sido devuelto, una vez terminada la relación contractual del presente contrato que fue celebrada con fecha <b x-text="fechaTexto(f.fecha)"></b><br>
                    (Este pagaré no podrá cobrarse de manera autónoma a las establecidas en el presente contrato de adhesión)</p>
                <p>Nombre: <span class="ch-linea ch-ancha" x-text="nombreCompleto || ' '"></span>ACEPTO: _______________________.</p>
                <p>Domicilio: <span class="ch-linea" x-text="domicilioPagare"></span></p>
                {{-- Un solo renglón: la raya de la firma toma lo que deje la fecha --}}
                <p class="ch-firma-pagare">Firma:<span class="ch-raya"></span>Lugar y fecha:&nbsp;<span class="ch-linea">Rayón 517. Col. La central, San Luis de la Paz, Gto. <span x-text="fechaTexto(f.fecha)"></span>.</span></p>
            </div>

            <p class="ch-leido">Leído que fue por las partes el contenido de este Anexo 1 del Contrato y sabedoras de su alcance legal, lo firman por duplicado en la ciudad de San Luis de la Paz, Gto. <span x-text="fechaLeido"></span>, entregándose le una copia del mismo a EL CLIENTE.</p>

            <table class="ch-firmas ch-firmas-pagare">
                <tr>
                    <td>______________________________________________<br><b>ING. M. en C. {{ mb_strtoupper($proveedor['nombre']) }}<br>“EL PROVEEDOR”</b></td>
                    <td>___________________________________________<br><b><span x-text="nombreCompleto || ' '"></span><br>“EL SUSCRIPTOR”</b></td>
                </tr>
            </table>

            <img class="ch-qr ch-qr-pagare" src="{{ asset($pagare['qr']) }}" alt="Código QR del pagaré">

            <p class="ch-num">3</p>
        </section>
    @endif
</div>
