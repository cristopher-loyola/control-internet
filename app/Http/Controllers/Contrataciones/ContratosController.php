<?php

namespace App\Http\Controllers\Contrataciones;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Contratos de adhesión que Contrataciones y Soporte Técnico llenan e imprimen.
 * Son para clientes que todavía no están dados de alta: todo se captura a mano.
 * El texto fijo de cada tipo está en config/contratos.php. No se guarda nada: se imprime.
 */
class ContratosController extends Controller
{
    public function index(): View
    {
        return view('contrataciones.contratos.index', ['tipos' => config('contratos.tipos'), 'perfil' => $this->perfil()]);
    }

    public function crear(string $tipo): View
    {
        $contrato = config("contratos.tipos.$tipo");
        $municipios = config('contratos.municipios');
        $municipio = array_key_first($municipios);
        // Paquete por defecto del tipo; de su red (antena/fibra) salen marca y modelo
        $catalogo = ['paquetes' => config('contratos.paquetes'), 'redes' => config('contratos.redes')];
        // Redes del tipo (Comunidad y Alámbrico: solo fibra); sin 'redes', todas
        if ($redes = $contrato['redes'] ?? null) {
            $catalogo['paquetes'] = array_filter($catalogo['paquetes'], fn (array $p) => in_array($p['red'], $redes, true));
            $catalogo['redes'] = array_intersect_key($catalogo['redes'], array_flip($redes));
        }
        // Megas de descarga (Comunidad) y folio IFT (Alámbrico) propios del tipo; lo demás del paquete no cambia
        foreach (['descarga', 'folio'] as $dato) {
            foreach ($contrato[$dato] ?? [] as $codigo => $valor) {
                $catalogo['paquetes'][$codigo][$dato] = $valor;
            }
        }
        $red = $catalogo['redes'][$catalogo['paquetes'][$contrato['paquete']]['red']];

        $datos = [
            'numero' => '',
            'nombre' => '', 'paterno' => '', 'materno' => '',
            'calle' => '', 'ext' => '', 'int' => '', 'colonia' => '',
            'municipio' => $municipio, 'estado' => 'Gto.', 'cp' => $municipios[$municipio],
            'telefono' => '', 'tipo_tel' => 'movil', 'whatsapp' => '', 'whatsapp_igual' => false, 'rfc' => '', 'correo' => '', 'correo_igual' => false,
            'paquete' => $contrato['paquete'],
            'marca' => $red['marca'], 'modelo' => $red['modelos'][0], 'serie' => $contrato['serie'] ?? '', 'equipos' => $contrato['numero_equipos'],
            'precio' => (string) ($contrato['costo_instalacion'] ?? ''),
            'mismo_domicilio' => false, 'dom_instalacion' => '',
            'fecha' => now()->format('Y-m-d'),
        ];

        return view('contrataciones.contratos.crear', [
            'tipo' => $tipo,
            'contrato' => $contrato,
            'proveedor' => config('contratos.proveedor'),
            'datos' => $datos,
            'municipios' => $municipios,
            'catalogo' => $catalogo,
            'perfil' => $this->perfil(),
        ]);
    }

    /** Perfil desde el que se abre: da el menú (layout) y las rutas de la página. */
    private function perfil(): string
    {
        return request()->routeIs('tecnico.*') ? 'tecnico' : 'contrataciones';
    }
}
