<?php

/*
 * Contratos de adhesión que imprime Contrataciones.
 * Lo de aquí es el texto FIJO de cada carátula, copiado tal cual de los Word originales
 * (registro PROFECO, paquete, folio IFT, precios, equipo). Lo que se llena por cliente
 * va en el formulario de la vista; pago y autorizaciones se imprimen en blanco.
 */

$proveedor = [
    'nombre' => 'Jaime Mendieta Espínola',
    'firma' => 'Ing. M.C. Jaime Mendieta Espínola',
    'rfc' => 'MEEJ720109DR9',
    'telefono' => '4681035000',
    'correo' => 'atencionaclientesci@hotmail.com',
    'pago_efectivo' => 'Rayón 517 Col. La Central. San Luis de la Paz. Horario: 9:00 a 5:30 diariamente',
    'pago_transferencia' => 'Cuenta 0172175983 CLABE: 012680001721759830 BBVA',
    'pago_deposito' => 'cuenta 0172175983 BBVA a nombre de Jaime Mendieta Espínola',
];

// Comodato: los dos comparten registro PROFECO, equipo y pagaré; cambian paquete, velocidad y costo
$comodato = [
    'nombre' => 'Comodato',
    'encabezado' => [
        'JAIME MENDIETA ESPÍNOLA',
        'RFC: MEEJ720109DR9',
        'Calle Rayón #517 col. La Central, San Luis de la Paz,',
        'San Luis de la Paz, Guanajuato. Código postal 37900',
        'CAT: 4681035000',
    ],
    'web' => 'https://www.controlinternet.com.mx',
    'web_texto' => 'https://www.controlinternet.com.mx',
    // Formato del documento: 'comodato' lleva número de contrato, "el SUSCRIPTOR/PROVEEDOR" en mayúsculas y pagaré
    'formato' => 'comodato',
    'paquete_nota' => null,
    'tecnologia' => 'Fibra óptica',
    'mensualidad' => '$ 300.00',
    'reconexion' => '$ 50.00',
    'plazo_forzoso' => '6 MESES',
    'penalidad' => 'PAGO DEL 20% DE LOS MESES RESTANTES AL PLAZO FORZOSO',
    'equipo_entrega' => 'COMODATO',
    'marca' => 'V-Sol',
    'modelo' => 'V2804N-Z',
    'numero_equipos' => 'UNO',
    'compra_venta' => null,
    'dias_instalacion' => 7,
    'profeco_fecha' => '06/10/2022',
    'profeco_numero' => '591-2022',
    'qr' => 'images/contratos/qr-591-2022.png',
    'pagare' => [
        'monto' => '$ 1,000.00',
        'monto_letra' => 'Un mil pesos 00/100 M.N.',
        'qr' => 'images/contratos/qr-pagare.png',
    ],
    'banda' => '#dce6f2',
];

return [
    'proveedor' => $proveedor,

    'tipos' => [
        'permanencia-antena' => [
            'nombre' => 'Permanencia voluntaria',
            'detalle' => 'Antena',
            'encabezado' => [
                'JAIME MENDIETA ESPINOLA',
                'RFC: MEEJ720109DR9',
                'Rayón, número 517, colonia La Central, C.P. 37906,',
                'San Luis de la Paz, Guanajuato.',
                'CAT: 468-103-5000',
            ],
            'web' => 'https://www.controlinternet.com.mx',
            'web_texto' => 'www.controlinternet.com.mx',
            'formato' => 'antena',
            'paquete' => 'IPV12',
            'paquete_nota' => '(INCISO l) Nom numeral 5.1.2.1)',
            'folio_ift' => '665186',
            'descarga' => '12',
            'subida' => '5',
            'tecnologia' => 'Inalámbrico. Ilimitado',
            'mensualidad' => '$300.00',
            'reconexion' => '$50.00',
            'plazo_forzoso' => null, // Indefinido y sin Penalidad
            'penalidad' => null,
            'equipo_entrega' => 'COMPRA-VENTA',
            'marca' => 'Ubiquiti',
            'modelo' => 'LBE 5AC',
            'numero_equipos' => 'Uno',
            'compra_venta' => '$1900.00',
            'costo' => '$1900.00',
            'dias_instalacion' => 10,
            'profeco_fecha' => '31/03/2022',
            'profeco_numero' => '178-2022',
            'qr' => 'images/contratos/qr-178-2022.png',
            'pagare' => null,
            'banda' => '#e7e6e6',
        ],

        'comodato-20mb-comunidad' => array_merge($comodato, [
            'detalle' => '20 Mb · Comunidad',
            'paquete' => 'FCS20',
            'folio_ift' => '665110',
            'descarga' => '20',
            'subida' => '5',
            'costo' => '$600.00',
        ]),

        'comodato-6-meses' => array_merge($comodato, [
            'detalle' => 'Contrato de 6 meses',
            'paquete' => 'FO30',
            'folio_ift' => '1344075',
            'descarga' => '30',
            'subida' => '10',
            'costo' => '$500.00',
        ]),
    ],
];
