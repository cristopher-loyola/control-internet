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
            ->assertSeeInOrder(['Permanencia voluntaria', 'Antena', 'Comunidad', 'Comodato', 'Alámbrico', 'Contrato de 6 meses'])
            ->assertDontSee('20 Mb');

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
            ->assertSeeInOrder(['DESCRIPCIÓN PAQUETE/OFERTA', '<br><span x-text="f.paquete"></span>', 'Indefinido y sin Penalidad', 'COMPRA-VENTA', 'compra-venta:<br>$1900.00 total por', '<td colspan="3" x-text="precioTexto"></td>', '178-2022'], false)
            ->assertDontSee('INCISO')
            ->assertSee('images/contratos/qr-178-2022.png', false)
            ->assertDontSee('PAGARÉ');

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-6-meses'))
            ->assertOk()
            ->assertSeeInOrder(['DESCRIPCIÓN PAQUETE/OFERTA', 'PLAZO FORZOSO DE:', '6 MESES', 'COMODATO', '591-2022', 'PAGARÉ'])
            ->assertSee('<td colspan="3" x-text="precioTexto"></td>', false)
            ->assertDontSee('INCISO')
            ->assertSee('images/contratos/qr-pagare.png', false);

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-20mb-comunidad'))
            ->assertOk()
            ->assertSeeInOrder(['DESCRIPCIÓN PAQUETE/OFERTA', 'COMODATO', '591-2022', 'PAGARÉ'])
            ->assertSee('<td colspan="3" x-text="precioTexto"></td>', false)
            ->assertDontSee('INCISO');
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

    public function test_palomita_de_mismo_domicilio_para_la_instalacion(): void
    {
        $usuario = $this->contrataciones();

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('<input type="checkbox" x-model="f.mismo_domicilio"> Es también el domicilio de instalación', false)
                ->assertSee('x-on:keydown.tab="tabMismoDomicilio($event)"', false)
                // Con la palomita el campo se oculta y la hoja usa domicilio, municipio y estado
                ->assertSee('<div class="cn-campo" x-show="!f.mismo_domicilio"><label for="cn-dom-inst">', false)
                ->assertSee('return this.f.mismo_domicilio ? this.domicilioCompleto : t(this.f.dom_instalacion);', false)
                ->assertDontSee('Usar el mismo domicilio')
                ->assertViewHas('datos', fn (array $d) => $d['mismo_domicilio'] === false);
        }
    }

    public function test_municipio_es_lista_con_san_luis_por_defecto(): void
    {
        $usuario = $this->contrataciones();

        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSeeInOrder([
                    '<select id="cn-municipio"',
                    '<option value="San Luis de la Paz" data-cp="37900">',
                    '<option value="Dolores Hidalgo" data-cp="37800">',
                    '<option value="San Diego de la Unión" data-cp="37850">',
                    '<option value="__otro">Otro (escribir)</option>',
                    '</select>',
                    // Con "Otro" se escribe a mano: el campo guarda el mismo dato que va a la hoja
                    '<input id="cn-municipio-otro" type="text" x-ref="municipioOtro" hidden x-bind:hidden="!otroMunicipio" x-model="f.municipio"',
                ], false)
                ->assertViewHas('datos', fn (array $d) => $d['municipio'] === 'San Luis de la Paz' && $d['cp'] === '37900');
        }
    }

    public function test_paquetes_solo_ipv_y_fcs_con_su_cuota_folio_y_megas(): void
    {
        $paquetes = config('contratos.paquetes');

        $this->assertSame(['IPV12', 'IPV20', 'IPV30', 'IPV40', 'FCS20', 'FCS30', 'FCS40', 'FCS50'], array_keys($paquetes));
        $this->assertSame(['red' => 'antena', 'cuota' => '300.00', 'folio' => '665186', 'descarga' => 12, 'subida' => 5], $paquetes['IPV12']);
        $this->assertSame(['red' => 'antena', 'cuota' => '600.00', 'folio' => '665194', 'descarga' => 40, 'subida' => 20], $paquetes['IPV40']);
        $this->assertSame(['red' => 'fibra', 'cuota' => '300.00', 'folio' => '665110', 'descarga' => 30, 'subida' => 5], $paquetes['FCS20']);
        $this->assertSame(['red' => 'fibra', 'cuota' => '400.00', 'folio' => '665113', 'descarga' => 50, 'subida' => 10], $paquetes['FCS30']);
        $this->assertSame(['red' => 'fibra', 'cuota' => '600.00', 'folio' => '665118', 'descarga' => 100, 'subida' => 20], $paquetes['FCS50']);
        $this->assertSame('Ubiquiti', config('contratos.redes.antena.marca'));
        $this->assertSame('V-Sol', config('contratos.redes.fibra.marca'));
    }

    public function test_todos_eligen_paquete_y_la_hoja_lo_toma_de_ahi(): void
    {
        $usuario = $this->contrataciones();
        $porDefecto = [
            'permanencia-antena' => ['IPV12', 'Ubiquiti', 'LBE 5AC'],
            'comodato-20mb-comunidad' => ['FCS20', 'V-Sol', 'V2804N-Z'],
            'comodato-6-meses' => ['FCS20', 'V-Sol', 'V2804N-Z'],
        ];

        foreach ($porDefecto as $tipo => [$paquete, $marca, $modelo]) {
            // Permanencia voluntaria: antena y fibra; Comunidad y Alámbrico: solo fibra
            $antena = $tipo === 'permanencia-antena'
                ? ['<optgroup label="Antena">', '<option value="IPV12">IPV12 · 12 Mb · $300 al mes</option>', '<option value="IPV40">']
                : [];
            $respuesta = $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSeeInOrder([
                    '<select id="cn-paquete" x-model="f.paquete">',
                    ...$antena,
                    '<optgroup label="Fibra">', '<option value="FCS20">', '<option value="FCS50">',
                ], false);
            if (! $antena) {
                $respuesta->assertDontSee('<optgroup label="Antena">', false)
                    ->assertDontSee('<option value="IPV', false)
                    ->assertViewHas('catalogo', fn (array $c) => array_keys($c['redes']) === ['fibra']
                        && array_keys($c['paquetes']) === ['FCS20', 'FCS30', 'FCS40', 'FCS50']);
            }
            $respuesta
                // Paquete, folio, megas, cuota y tecnología de la hoja salen del paquete elegido
                ->assertSee('<span x-text="f.paquete"></span>', false)
                ->assertSee('<span x-text="paquete.folio"></span>', false)
                ->assertSee('<span x-text="paquete.descarga"></span> Mb de descarga', false)
                ->assertSee('<td class="b c" style="border-top:0" x-text="red.tecnologia"></td>', false)
                ->assertDontSee('FO30')
                ->assertViewHas('datos', fn (array $d) => $d['paquete'] === $paquete && $d['marca'] === $marca && $d['modelo'] === $modelo);
        }
    }

    public function test_modelo_es_lista_si_es_antena_y_se_escribe_si_es_fibra(): void
    {
        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            ->assertSeeInOrder([
                '<template x-if="paquete.red === \'antena\'">',
                '<select id="cn-modelo" x-model="f.modelo">', '<option value="LBE 5AC">', '<option value="LOCO 5AC">', '<option value="PBE 5AC">',
                '<option value=""></option>', // en blanco
                '</select>',
                '<template x-if="paquete.red === \'fibra\'">',
                '<input id="cn-modelo" type="text" x-model="f.modelo">',
            ], false);
    }

    public function test_numero_de_serie_fijo_solo_en_permanencia_voluntaria(): void
    {
        $usuario = $this->contrataciones();

        // Permanencia voluntaria: serie fija, sin campo para capturarla; la hoja la imprime
        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            ->assertDontSee('cn-serie', false)
            ->assertSee('<div class="cn-campo m a4"><label for="cn-equipos">', false)
            ->assertSee('<td class="b c">Número de Serie:</td><td x-text="f.serie"></td>', false)
            ->assertViewHas('datos', fn (array $d) => $d['serie'] === '2116K245AC424FF3');

        // Comunidad y Alámbrico: la serie se escribe
        foreach (['comodato-20mb-comunidad', 'comodato-6-meses'] as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSeeInOrder(['<label for="cn-modelo">', '<label for="cn-serie">Número de serie</label>', '<label for="cn-equipos">'], false)
                ->assertViewHas('datos', fn (array $d) => $d['serie'] === '');
        }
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
                ->assertSee("acepta SI $marcada NO $vacia recibir llamadas", false)
                // Método de pago: Efectivo siempre marcado; los demás a mano
                ->assertSee("$marcada Efectivo:<br>", false)
                ->assertSee("$vacia Domiciliado con Tarjeta:<br>", false)
                ->assertSee("$vacia Transferencia Bancaria<br>", false)
                ->assertSee("$vacia Depósito a cuenta Bancaria", false);
        }
    }

    public function test_costo_de_instalacion_editable_1600_600_y_500(): void
    {
        $usuario = $this->contrataciones();

        // Los tres contratos: se edita; la hoja toma lo capturado
        foreach (['permanencia-antena' => '1600', 'comodato-20mb-comunidad' => '600', 'comodato-6-meses' => '500'] as $tipo => $precio) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('<label for="cn-precio">Costo de la instalación</label>', false)
                ->assertSee('<tr><td class="b">Costo</td><td colspan="3" x-text="precioTexto"></td></tr>', false)
                ->assertViewHas('datos', fn (array $d) => $d['precio'] === $precio);
        }
    }

    public function test_vista_previa_fija_y_sigue_al_formulario(): void
    {
        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            // overflow:hidden del panel anula el sticky de la vista previa
            ->assertSee('.cs-panel:has(#contr-contrato) { overflow: clip; }', false)
            ->assertSee('position: sticky', false)
            ->assertSee('<div class="cn-form" x-ref="forma">', false)
            ->assertSee("forma.addEventListener('focusin'", false)
            ->assertSee("precio: 'precioTexto'", false);
    }

    public function test_los_campos_van_en_el_orden_del_contrato(): void
    {
        $orden = ['cn-numero', 'cn-nombre', 'cn-paterno', 'cn-materno', 'cn-calle', 'cn-ext', 'cn-int', 'cn-colonia',
            'cn-municipio', 'cn-estado', 'cn-cp', 'cn-telefono', 'cn-whatsapp', 'cn-rfc', 'cn-paquete',
            'cn-marca', 'cn-modelo', 'cn-equipos', 'cn-dom-inst', 'cn-fecha',
            'cn-precio', 'cn-correo'];
        $etiquetas = fn (array $ids) => array_map(fn ($id) => '<label for="' . $id . '">', $ids);

        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'permanencia-antena'))
            ->assertOk()
            ->assertSeeInOrder($etiquetas($orden), false)
            // costo de la instalación en Instalación; correo (segunda hoja) al final, antes de la firma
            ->assertSeeInOrder(['<legend>Instalación</legend>', 'Costo de la instalación', '<legend>Envío por correo</legend>', 'Correo electrónico'], false)
            // Una sola fecha: la de instalación es la del contrato
            ->assertDontSee('<legend>Firma</legend>', false)
            ->assertDontSee('fecha_instalacion', false)
            // La hora no se captura: siempre 9:00 am
            ->assertDontSee('cn-hora', false)
            ->assertSee('<td class="b">Hora:</td><td>9:00 am</td>', false)
            ->assertSee('<td class="b">Fecha:</td><td x-text="fechaTexto(f.fecha)"></td>', false)
            // Formulario ancho: número de servicio, nombre y apellidos en un mismo renglón (3 de 12 columnas cada uno)
            ->assertSeeInOrder(['<div class="cn-campo a3"><label for="cn-numero">', '<div class="cn-campo a3"><label for="cn-nombre">',
                '<div class="cn-campo m a3"><label for="cn-paterno">', '<div class="cn-campo m a3"><label for="cn-materno">'], false);

        $this->actingAs($this->contrataciones())
            ->get(route('contrataciones.contratos.crear', 'comodato-6-meses'))
            ->assertOk()
            ->assertSeeInOrder($etiquetas($orden), false);
    }

    public function test_alambrico_tiene_sus_propios_folios_de_fibra(): void
    {
        $usuario = $this->contrataciones();
        $folios = fn (array $c) => array_map(fn ($p) => $p['folio'], array_filter($c['paquetes'], fn ($p) => $p['red'] === 'fibra'));

        // Alámbrico: FO30, FO50, FO70 y FO100; cuota y megas no cambian
        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-6-meses'))
            ->assertOk()
            ->assertSee('FOLIO IFT:<br><span x-text="paquete.folio"></span>', false)
            ->assertSee('FCS20 · 30 Mb · $300 al mes')
            ->assertViewHas('catalogo', fn (array $c) => $folios($c) === ['FCS20' => '1344075', 'FCS30' => '1344077', 'FCS40' => '1344078', 'FCS50' => '1344079']);

        // Comunidad y Permanencia voluntaria siguen con los folios de la tabla
        foreach (['comodato-20mb-comunidad', 'permanencia-antena'] as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertViewHas('catalogo', fn (array $c) => $folios($c) === ['FCS20' => '665110', 'FCS30' => '665113', 'FCS40' => '665117', 'FCS50' => '665118']);
        }
    }

    public function test_en_comunidad_la_fibra_es_de_20_30_40_y_50_megas(): void
    {
        $usuario = $this->contrataciones();
        $megas = fn (array $c) => array_map(fn ($p) => $p['descarga'], array_filter($c['paquetes'], fn ($p) => $p['red'] === 'fibra'));

        $this->actingAs($usuario)
            ->get(route('contrataciones.contratos.crear', 'comodato-20mb-comunidad'))
            ->assertOk()
            ->assertSee('FCS20 · 20 Mb · $300 al mes')
            ->assertSee('FCS50 · 50 Mb · $600 al mes')
            ->assertViewHas('catalogo', fn (array $c) => $megas($c) === ['FCS20' => 20, 'FCS30' => 30, 'FCS40' => 40, 'FCS50' => 50]
                && $c['paquetes']['FCS20']['subida'] === 5 && $c['paquetes']['FCS20']['folio'] === '665110');

        // Los demás contratos siguen con los megas de la página
        foreach (['comodato-6-meses', 'permanencia-antena'] as $tipo) {
            $this->actingAs($usuario)
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('FCS20 · 30 Mb · $300 al mes')
                ->assertViewHas('catalogo', fn (array $c) => $megas($c) === ['FCS20' => 30, 'FCS30' => 50, 'FCS40' => 70, 'FCS50' => 100]);
        }
    }

    public function test_casilla_tambien_es_whatsapp_en_telefono(): void
    {
        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($this->contrataciones())
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSeeInOrder([
                    '<label for="cn-telefono">Teléfono</label>',
                    '<input type="checkbox" x-model="f.whatsapp_igual"> También es WhatsApp',
                    '<input id="cn-whatsapp" type="tel" x-model="f.whatsapp" x-bind:readonly="f.whatsapp_igual">',
                ], false)
                // Marcada: el WhatsApp copia el teléfono y lo sigue; desmarcada: se vacía para escribirlo
                ->assertSee("this.\$watch('f.telefono', (numero) => { if (this.f.whatsapp_igual) this.f.whatsapp = numero; });", false)
                ->assertSee("this.f.whatsapp = igual ? this.f.telefono : '';", false)
                ->assertViewHas('datos', fn (array $d) => $d['whatsapp_igual'] === false && $d['whatsapp'] === '');
        }
    }

    public function test_casilla_tambien_es_correo_electronico_en_telefono(): void
    {
        foreach (array_keys(config('contratos.tipos')) as $tipo) {
            $this->actingAs($this->contrataciones())
                ->get(route('contrataciones.contratos.crear', $tipo))
                ->assertOk()
                ->assertSeeInOrder([
                    '<input type="checkbox" x-model="f.whatsapp_igual"> También es WhatsApp',
                    '<input type="checkbox" x-model="f.correo_igual"> También es correo electrónico',
                    'x-model="f.correo" x-bind:readonly="f.correo_igual">',
                ], false)
                // Marcada: el correo copia el teléfono y lo sigue; desmarcada: se vacía para escribirlo
                ->assertSee("this.\$watch('f.telefono', (numero) => { if (this.f.correo_igual) this.f.correo = numero; });", false)
                ->assertSee("this.f.correo = igual ? this.f.telefono : '';", false)
                ->assertViewHas('datos', fn (array $d) => $d['correo_igual'] === false && $d['correo'] === '');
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
