<?php

namespace App\Http\Controllers\Contrataciones;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Contratos de adhesión que Contrataciones llena e imprime.
 * Son para clientes que todavía no están dados de alta: todo se captura a mano.
 * El texto fijo de cada tipo está en config/contratos.php. No se guarda nada: se imprime.
 */
class ContratosController extends Controller
{
    public function index(): View
    {
        return view('contrataciones.contratos.index', ['tipos' => config('contratos.tipos')]);
    }

    public function crear(string $tipo): View
    {
        $contrato = config("contratos.tipos.$tipo");

        $datos = [
            'numero' => '',
            'nombre' => '', 'paterno' => '', 'materno' => '',
            'calle' => '', 'ext' => '', 'int' => '', 'colonia' => '',
            'municipio' => 'San Luis de la Paz', 'estado' => 'Gto.', 'cp' => '37900',
            'telefono' => '', 'tipo_tel' => 'movil', 'whatsapp' => '', 'rfc' => '', 'correo' => '',
            'marca' => $contrato['marca'], 'modelo' => $contrato['modelo'], 'serie' => '', 'equipos' => $contrato['numero_equipos'],
            'dom_instalacion' => '', 'fecha_instalacion' => '', 'hora' => '',
            'fecha' => now()->format('Y-m-d'),
        ];

        return view('contrataciones.contratos.crear', [
            'tipo' => $tipo,
            'contrato' => $contrato,
            'proveedor' => config('contratos.proveedor'),
            'datos' => $datos,
        ]);
    }
}
