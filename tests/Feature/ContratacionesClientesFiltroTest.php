<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lista de Clientes de Contrataciones: filtros de búsqueda, rango y dirección (como Soporte Técnico).
 */
class ContratacionesClientesFiltroTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtra_por_direccion_comunidad_o_zona(): void
    {
        Usuario::factory()->create(['numero_servicio' => 1101, 'nombre_cliente' => 'Ana Domicilio', 'domicilio' => 'Pozo Hondo', 'comunidad' => '-', 'zona' => null]);
        Usuario::factory()->create(['numero_servicio' => 1102, 'nombre_cliente' => 'Beto Comunidad', 'domicilio' => 'Centro', 'comunidad' => 'Pozo Hondo', 'zona' => null]);
        Usuario::factory()->create(['numero_servicio' => 1103, 'nombre_cliente' => 'Carla Zona', 'domicilio' => 'Centro', 'comunidad' => '-', 'zona' => 'POZO HONDO']);
        Usuario::factory()->create(['numero_servicio' => 1104, 'nombre_cliente' => 'Dario Otro', 'domicilio' => 'El Rosalito', 'comunidad' => '-', 'zona' => null]);
        $usuario = User::factory()->create(['role' => 'contrataciones']);

        $this->actingAs($usuario)
            ->get(route('contrataciones.clientes.index', ['dir' => 'pozo hondo']))
            ->assertOk()
            ->assertSee(['Ana Domicilio', 'Beto Comunidad', 'Carla Zona'])
            ->assertDontSee('Dario Otro')
            // Se queda escrito y aparece Limpiar
            ->assertSee('name="dir" value="pozo hondo"', false)
            ->assertSee('>Limpiar</a>', false);

        // Junto con la búsqueda (por número: la de nombre usa SOUNDEX de MySQL, que SQLite no tiene)
        $this->actingAs($usuario)
            ->get(route('contrataciones.clientes.index', ['dir' => 'Pozo Hondo', 'q' => '1102']))
            ->assertOk()
            ->assertSee('Beto Comunidad')
            ->assertDontSee(['Ana Domicilio', 'Carla Zona', 'Dario Otro']);
    }

    public function test_el_formulario_tiene_busqueda_rango_y_direccion_con_sugerencias(): void
    {
        Usuario::factory()->create(['numero_servicio' => 1201, 'domicilio' => 'Pozo Hondo', 'comunidad' => '-', 'zona' => null]);

        $this->actingAs(User::factory()->create(['role' => 'contrataciones']))
            ->get(route('contrataciones.clientes.index'))
            ->assertOk()
            ->assertSeeInOrder(['name="q"', 'name="tec"', 'name="dir"', 'list="contrataciones-clientes-direcciones"', '>Buscar</button>'], false)
            ->assertSee('placeholder="Dirección, comunidad o zona"', false)
            ->assertSee('<datalist id="contrataciones-clientes-direcciones">', false)
            ->assertSee('<option value="Pozo Hondo"></option>', false)
            ->assertDontSee('>Limpiar</a>', false);
    }
}
