<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contratos del perfil Contrataciones: elegir tipo, llenar a mano e imprimir.
 */
class ContratacionesContratosTest extends TestCase
{
    use RefreshDatabase;

    private function contrataciones(): User
    {
        return User::factory()->create(['role' => 'contrataciones']);
    }

    public function test_contratos_muestra_nuevo_contrato_con_los_tres_tipos(): void
    {
        $respuesta = $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('Nuevo contrato')
            ->assertSeeInOrder(['Permanencia voluntaria', 'Antena', 'Comodato', '20 Mb · Comunidad', 'Comodato', 'Contrato de 6 meses']);

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $respuesta->assertSee('href="' . route('contrataciones.contratos.crear', $tipo) . '"', false);
        }
    }

    public function test_cada_tipo_imprime_su_texto_fijo(): void
    {
        $usuario = $this->contrataciones();

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            ->assertSeeInOrder(['IPV12', '665186', '12 Mb de descarga', 'Indefinido y sin Penalidad', 'COMPRA-VENTA', '$1900.00', '178-2022'])
            ->assertSee('images/contratos/qr-178-2022.png', false)
            ->assertDontSee('PAGARÉ');

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-6-meses'))
            ->assertOk()
            ->assertSeeInOrder(['FO30', '1344075', '30 Mb de descarga', '10 Mb de subida', 'PLAZO FORZOSO DE:', '6 MESES', 'COMODATO', '$500.00', '591-2022', 'PAGARÉ'])
            ->assertSee('images/contratos/qr-pagare.png', false);

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-20mb-comunidad'))
            ->assertOk()
            ->assertSeeInOrder(['FCS20', '665110', '20 Mb de descarga', '5 Mb de subida', '$600.00']);
    }

    public function test_el_telefono_de_atencion_es_el_correcto_en_todos(): void
    {
        $usuario = $this->contrataciones();

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertSee('4681035000')
                ->assertDontSee('46810350000');
        }
    }

    public function test_todos_piden_numero_de_servicio_y_va_junto_a_suscriptor(): void
    {
        $usuario = $this->contrataciones();

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('<label for="cn-numero">Número de servicio</label>', false)
                ->assertSee('SUSCRIPTOR <span x-text="f.numero"></span>', false);
        }
    }

    public function test_domicilio_de_instalacion_se_copia_con_tab_o_con_el_boton(): void
    {
        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            ->assertSee('x-on:keydown.tab="tabMismoDomicilio($event)"', false)
            ->assertSee('Usar el mismo domicilio');
    }

    public function test_el_correo_capturado_va_junto_a_correo_electronico_autorizado(): void
    {
        $usuario = $this->contrataciones();

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('<label for="cn-correo">Correo electrónico</label>', false)
                ->assertSee('CORREO ELECTRÓNICO AUTORIZADO:</td><td class="c correo" x-text="f.correo"></td>', false);
        }
    }

    public function test_casillas_si_no_ya_marcadas(): void
    {
        $usuario = $this->contrataciones();
        $vacia = '<span class="caja"></span>';
        $marcada = '<span class="caja si"></span>';

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                // Correo: Factura a mano; Carta de Derechos Mínimos y Contrato de Adhesión en SI
                ->assertSee("Factura</td><td class=\"b\">SI $vacia NO $vacia", false)
                ->assertSee("Carta de Derechos Mínimos</td><td class=\"b\">SI $marcada NO $vacia", false)
                ->assertSee("Contrato de Adhesión</td><td class=\"b\">SI $marcada NO $vacia", false)
                // No autoriza ceder su información; sí acepta llamadas de promociones
                ->assertSee("SI $vacia NO $marcada autoriza que su información", false)
                ->assertSee("acepta SI $marcada NO $vacia recibir llamadas", false);
        }
    }

    public function test_el_formulario_empieza_vacio_para_un_cliente_nuevo(): void
    {
        // Los contratos son para clientes que aún no están dados de alta: no se cargan datos de la base
        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'comodato-6-meses'))
            ->assertOk()
            ->assertDontSee('Cargar datos')
            ->assertDontSee('name="cliente"', false)
            ->assertViewHas('datos', fn (array $d) => $d['nombre'] === ''
                && $d['numero'] === ''
                && $d['telefono'] === ''
                && $d['municipio'] === 'San Luis de la Paz'
                && $d['marca'] === 'V-Sol'
                && $d['modelo'] === 'V2804N-Z'
                && $d['fecha'] === now()->format('Y-m-d'));
    }

    public function test_tipo_desconocido_y_otros_perfiles(): void
    {
        $this->actingAs($this->contrataciones())
            ->get('/contrataciones/contratos/nuevo/otro-tipo')
            ->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('contrataciones.contratos.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('contrataciones.contratos.crear', 'permanencia-antena'))->assertForbidden();
    }
}
