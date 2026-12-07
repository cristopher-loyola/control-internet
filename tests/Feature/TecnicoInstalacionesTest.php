<?php

namespace Tests\Feature;

use App\Models\Instalador;
use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TecnicoInstalacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tecnico_registra_instalacion_y_actualiza_mac_e_ip_del_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5501, 'mac' => null, 'ip' => '10.0.0.1']);
        $instalador = Instalador::create(['nombre' => 'Instalador Prueba']);
        $ayudante = Instalador::create(['nombre' => 'Ayudante Prueba']);

        $this->actingAs($tecnico)
            ->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => '5501',
                'mac' => 'a1b2c3d4e5f6',
                'ip' => '10.0.0.25',
                'coordenadas' => '21.1234567, -101.6543210',
                'instaladores' => [$instalador->id, $ayudante->id],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('instalaciones', [
            'usuario_id' => $cliente->id,
            'mac' => 'A1:B2:C3:D4:E5:F6',
            'ip' => '10.0.0.25',
            'coordenadas' => '21.123457,-101.654321',
            'instalador' => 'Ayudante Prueba, Instalador Prueba',
            'registrado_por' => $tecnico->id,
        ]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'A1:B2:C3:D4:E5:F6', 'ip' => '10.0.0.25']);
        $this->assertDatabaseHas('usuarios_historial', ['usuario_original_id' => $cliente->id, 'accion' => 'Actualizado']);
        $instalacion = \App\Models\Instalacion::where('usuario_id', $cliente->id)->firstOrFail();
        $this->assertEqualsCanonicalizing([$instalador->id, $ayudante->id], $instalacion->instaladores()->pluck('instaladores.id')->all());
    }

    public function test_sin_ip_el_cliente_conserva_la_que_tenia(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5502, 'ip' => '10.0.0.9']);
        $instalador = Instalador::create(['nombre' => 'Instalador Dos']);

        $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
            'numero_servicio' => '5502',
            'mac' => 'AA:BB:CC:DD:EE:FF',
            'ip' => '',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$instalador->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('instalaciones', ['usuario_id' => $cliente->id, 'ip' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:BB:CC:DD:EE:FF', 'ip' => '10.0.0.9']);
    }

    public function test_datos_invalidos_no_guardan_nada(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index'))
            ->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => '999999',
                'mac' => 'ZZ12',
                'ip' => '300.1.1.1',
                'coordenadas' => '500, 20',
                'instaladores' => [],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasErrors(['numero_servicio', 'mac', 'ip', 'coordenadas', 'instaladores']);

        $this->assertDatabaseCount('instalaciones', 0);
    }

    public function test_tecnico_agrega_y_quita_instaladores_sin_tocar_cortadores(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cortadoresAntes = \App\Models\Cortador::count();

        $id = $this->actingAs($tecnico)
            ->postJson(route('tecnico.instalaciones.instaladores.store'), ['nombre' => '  Juan   Pérez '])
            ->assertOk()
            ->assertJsonPath('instalador.nombre', 'Juan Pérez')
            ->json('instalador.id');

        $this->actingAs($tecnico)
            ->postJson(route('tecnico.instalaciones.instaladores.store'), ['nombre' => 'Juan Pérez'])
            ->assertStatus(422)
            ->assertJsonPath('errors.nombre.0', 'Ese nombre ya está en la lista.');

        $this->assertSame($cortadoresAntes, \App\Models\Cortador::count());

        $this->actingAs($tecnico)
            ->deleteJson(route('tecnico.instalaciones.instaladores.destroy', $id))
            ->assertOk();
        $this->assertDatabaseMissing('instaladores', ['id' => $id]);
    }

    public function test_quitar_instalador_conserva_su_nombre_en_instalaciones(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5504]);
        $instalador = Instalador::create(['nombre' => 'Instalador Tres']);

        $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
            'numero_servicio' => '5504',
            'mac' => 'AA:BB:CC:DD:EE:01',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$instalador->id],
        ])->assertSessionHasNoErrors();

        $this->actingAs($tecnico)->deleteJson(route('tecnico.instalaciones.instaladores.destroy', $instalador->id))->assertOk();

        $this->assertDatabaseHas('instalaciones', ['usuario_id' => $cliente->id, 'instalador' => 'Instalador Tres']);
        $this->assertDatabaseCount('instalacion_instalador', 0);
    }

    public function test_lista_muestra_instalaciones_y_busca_por_mac_nombre_e_instalador(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico', 'name' => 'Captura Prueba']);
        $ana = Instalador::create(['nombre' => 'Ana Lista']);
        $luis = Instalador::create(['nombre' => 'Luis Lista']);
        Usuario::factory()->create(['numero_servicio' => 5601, 'nombre_cliente' => 'Cliente Uno']);
        Usuario::factory()->create(['numero_servicio' => 5602, 'nombre_cliente' => 'Cliente Dos']);

        foreach ([['5601', 'A1:B2:C3:D4:E5:F6', [$ana->id, $luis->id]], ['5602', '11:22:33:44:55:66', [$luis->id]]] as [$numero, $mac, $quienes]) {
            $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => $numero,
                'mac' => $mac,
                'coordenadas' => '21.298194, -100.526667',
                'instaladores' => $quienes,
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('Instalaciones registradas')
            ->assertSee('2 en total')
            ->assertSee('Cliente Uno')
            ->assertSee('A1:B2:C3:D4:E5:F6')
            ->assertSee('Ana Lista, Luis Lista')
            ->assertSee('Captura Prueba')
            ->assertSee('https://www.google.com/maps?q=21.298194,-100.526667', false);

        // MAC sin ":" y en minúsculas
        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index', ['buscar' => 'e5f6']))
            ->assertSee('Cliente Uno')->assertDontSee('Cliente Dos');

        // Número de servicio
        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index', ['buscar' => '5602']))
            ->assertSee('Cliente Dos')->assertDontSee('Cliente Uno');

        // Instalador
        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index', ['buscar' => 'Ana']))
            ->assertSee('Cliente Uno')->assertDontSee('Cliente Dos');

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index', ['buscar' => 'nadie']))
            ->assertSee('No hay instalaciones que coincidan');
    }

    public function test_otros_perfiles_no_pueden_entrar(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('tecnico.instalaciones.index'))->assertForbidden();
        $this->actingAs($admin)->postJson(route('tecnico.instalaciones.instaladores.store'), ['nombre' => 'X'])->assertForbidden();
    }

    public function test_busqueda_de_cliente_por_numero(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 5503, 'nombre_cliente' => 'Cliente Prueba', 'mac' => '-']);

        $this->actingAs($tecnico)
            ->getJson(route('tecnico.instalaciones.cliente', ['numero' => 5503]))
            ->assertOk()
            ->assertJson(['ok' => true, 'nombre' => 'Cliente Prueba', 'mac' => null]);

        $this->actingAs($tecnico)
            ->getJson(route('tecnico.instalaciones.cliente', ['numero' => 404404]))
            ->assertNotFound();
    }
}
