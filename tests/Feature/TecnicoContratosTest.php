<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Soporte Técnico tiene la misma sección de Contratos que Contrataciones, con su propio menú y rutas.
 */
class TecnicoContratosTest extends TestCase
{
    use RefreshDatabase;

    private function tecnico(): User
    {
        return User::factory()->create(['role' => 'tecnico']);
    }

    public function test_contratos_aparece_en_el_menu_de_soporte_tecnico(): void
    {
        $this->actingAs($this->tecnico())
            ->get(route('tecnico.contratos.index'))
            ->assertOk()
            ->assertSee('Menú de Soporte Técnico', false)
            ->assertSeeInOrder([route('tecnico.instalaciones.index'), route('tecnico.contratos.index'), route('tecnico.cortes.index')], false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('<h1 class="ct-titulo">Contratos</h1>', false);
    }

    public function test_nuevo_contrato_abre_los_tres_tipos_dentro_de_soporte_tecnico(): void
    {
        $tecnico = $this->tecnico();
        $tipos = array_keys(config('contratos.tipos'));

        $respuesta = $this->actingAs($tecnico)
            ->get(route('tecnico.contratos.index'))
            ->assertOk()
            ->assertSee('Nuevo contrato')
            ->assertSeeInOrder(['Permanencia voluntaria', 'Comunidad', 'Alámbrico'])
            ->assertDontSee('/contrataciones/contratos', false);
        foreach ($tipos as $tipo) {
            $respuesta->assertSee('href="' . route('tecnico.contratos.crear', $tipo) . '"', false);
        }

        foreach ($tipos as $tipo) {
            $this->actingAs($tecnico)
                ->get(route('tecnico.contratos.crear', $tipo))
                ->assertOk()
                ->assertSee('Menú de Soporte Técnico', false)
                ->assertSee('href="' . route('tecnico.contratos.index') . '" class="cn-volver"', false)
                // overflow-y-auto del main (Bootstrap, con !important) anula el sticky de la vista previa
                ->assertSee('main:has(#contr-contrato) { overflow: clip !important; }', false)
                ->assertViewHas('perfil', 'tecnico');
        }
    }

    public function test_contrataciones_sigue_con_sus_rutas_y_cada_perfil_solo_entra_a_las_suyas(): void
    {
        $contrataciones = User::factory()->create(['role' => 'contrataciones']);

        $this->actingAs($contrataciones)
            ->get(route('contrataciones.contratos.index'))
            ->assertOk()
            ->assertSee('href="' . route('contrataciones.contratos.crear', 'permanencia-antena') . '"', false)
            ->assertDontSee('ct-titulo">Contratos', false)
            ->assertDontSee('/tecnico/contratos', false);
        $this->actingAs($contrataciones)->get(route('tecnico.contratos.index'))->assertForbidden();

        $this->actingAs($this->tecnico())->get(route('contrataciones.contratos.index'))->assertForbidden();
    }
}
