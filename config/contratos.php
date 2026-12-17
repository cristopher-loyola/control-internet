<?php

/*
 * Contratos de adhesión que imprime Contrataciones.
 * Lo de aquí es el texto FIJO de cada carátula, copiado tal cual de los Word originales
 * (registro PROFECO, precios, equipo). El paquete se elige en el formulario (ver 'paquetes'):
 * de él salen cuota, folio IFT, megas, tecnología y la marca del equipo.
 * Lo que se llena por cliente va en el formulario; pago y autorizaciones se imprimen en blanco.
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

// Comodato: los dos comparten registro PROFECO y pagaré; cambian el paquete por defecto y el costo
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
    'paquete' => 'FCS20', // el que aparece elegido; se cambia en el formulario
    'redes' => ['fibra'], // Comunidad y Alámbrico: solo paquetes FCS (sin antena)
    'reconexion' => '$ 50.00',
    'plazo_forzoso' => '6 MESES',
    'penalidad' => 'PAGO DEL 20% DE LOS MESES RESTANTES AL PLAZO FORZOSO',
    'equipo_entrega' => 'COMODATO',
    'numero_equipos' => 'UNO',
    'compra_venta' => null, // comodato: el equipo se presta, no se vende
    'costo_instalacion' => null, // fijo: 'costo' de cada tipo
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

    // Hora de instalación que se imprime en todos los contratos (no se captura)
    'hora_instalacion' => '9:00 am',

    // Municipio => C.P. de la cabecera. El primero queda por defecto en el formulario.
    'municipios' => [
        'San Luis de la Paz' => '37900',
        'Dolores Hidalgo' => '37800',
        'San Diego de la Unión' => '37850',
    ],

    // Paquetes que se contratan: solo IPV (antena) y FCS (fibra).
    // Cuota y folio IFT de la tabla de paquetes; bajada de la página (planes 300 a 600); subida = columna MbpsS.
    'paquetes' => [
        'IPV12' => ['red' => 'antena', 'cuota' => '300.00', 'folio' => '665186', 'descarga' => 12, 'subida' => 5],
        'IPV20' => ['red' => 'antena', 'cuota' => '400.00', 'folio' => '665190', 'descarga' => 20, 'subida' => 10],
        'IPV30' => ['red' => 'antena', 'cuota' => '500.00', 'folio' => '665192', 'descarga' => 30, 'subida' => 15],
        'IPV40' => ['red' => 'antena', 'cuota' => '600.00', 'folio' => '665194', 'descarga' => 40, 'subida' => 20],
        'FCS20' => ['red' => 'fibra', 'cuota' => '300.00', 'folio' => '665110', 'descarga' => 30, 'subida' => 5],
        'FCS30' => ['red' => 'fibra', 'cuota' => '400.00', 'folio' => '665113', 'descarga' => 50, 'subida' => 10],
        'FCS40' => ['red' => 'fibra', 'cuota' => '500.00', 'folio' => '665117', 'descarga' => 70, 'subida' => 15],
        'FCS50' => ['red' => 'fibra', 'cuota' => '600.00', 'folio' => '665118', 'descarga' => 100, 'subida' => 20],
    ],

    // Antena o fibra: texto de "tecnología" en la carátula y equipo (con más de un modelo se elige de lista)
    'redes' => [
        'antena' => ['nombre' => 'Antena', 'tecnologia' => 'Inalámbrico. Ilimitado', 'marca' => 'Ubiquiti', 'modelos' => ['LBE 5AC', 'LOCO 5AC', 'PBE 5AC', '']], // '' = en blanco
        'fibra' => ['nombre' => 'Fibra', 'tecnologia' => 'Fibra óptica', 'marca' => 'V-Sol', 'modelos' => ['V2804N-Z']],
    ],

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
            'paquete' => 'IPV12', // el que aparece elegido; se cambia en el formulario
            'reconexion' => '$50.00',
            'plazo_forzoso' => null, // Indefinido y sin Penalidad
            'penalidad' => null,
            'equipo_entrega' => 'COMPRA-VENTA',
            'numero_equipos' => 'Uno',
            'serie' => '2116K245AC424FF3', // número de serie fijo: no se captura
            'compra_venta' => '$1900.00', // cantidad a pagar por el equipo: siempre la misma
            'costo_instalacion' => '1600', // valor inicial; se edita en el formulario
            'costo' => null,
            'dias_instalacion' => 10,
            'profeco_fecha' => '31/03/2022',
            'profeco_numero' => '178-2022',
            'qr' => 'images/contratos/qr-178-2022.png',
            'pagare' => null,
            'banda' => '#e7e6e6',
        ],

        'comodato-20mb-comunidad' => array_merge($comodato, [
            'nombre' => 'Comunidad', // es un comodato; en la lista sale como Comunidad
            'detalle' => 'Comodato',
            'costo_instalacion' => '600', // valor inicial; se edita en el formulario
            'costo' => null,
            // En comunidad la fibra da otros megas de descarga (la cuota, folio y subida son los del paquete)
            'descarga' => ['FCS20' => 20, 'FCS30' => 30, 'FCS40' => 40, 'FCS50' => 50],
        ]),

        'comodato-6-meses' => array_merge($comodato, [
            'nombre' => 'Alámbrico', // es un comodato; en la lista sale como Alámbrico
            'detalle' => 'Contrato de 6 meses',
            'costo_instalacion' => '500', // valor inicial; se edita en el formulario
            'costo' => null,
            // Folio IFT propio de Alámbrico (FO30, FO50, FO70, FO100); cuota y megas son los del paquete
            'folio' => ['FCS20' => '1344075', 'FCS30' => '1344077', 'FCS40' => '1344078', 'FCS50' => '1344079'],
        ]),
    ],
];
