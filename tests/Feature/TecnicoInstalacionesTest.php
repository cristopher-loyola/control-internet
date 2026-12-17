<?php

namespace Tests\Feature;

use App\Models\Instalacion;
use App\Models\Instalador;
use App\Models\User;
use App\Models\Usuario;
use App\Services\InstalacionesClienteService;
use Illuminate\Support\Facades\Exceptions;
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
                'fecha_instalacion' => '2026-12-05',
                'mac' => 'a1b2c3d4e5f6',
                'ip' => '10.0.0.25',
                'coordenadas' => '21.1234567, -101.6543210',
                'instaladores' => [$instalador->id, $ayudante->id],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('instalaciones', [
            'usuario_id' => $cliente->id,
            'fecha_instalacion' => '2026-12-05',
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
            'fecha_instalacion' => '2026-12-01',
            'mac' => 'AA:BB:CC:DD:EE:FF',
            'ip' => '',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$instalador->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('instalaciones', ['usuario_id' => $cliente->id, 'ip' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:BB:CC:DD:EE:FF', 'ip' => '10.0.0.9']);
    }

    public function test_la_fecha_de_instalacion_puede_quedar_vacia(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5503, 'nombre_cliente' => 'Cliente Sin Fecha']);
        $instalador = Instalador::create(['nombre' => 'Instalador Fecha']);

        $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
            'numero_servicio' => '5503',
            'fecha_instalacion' => '',
            'mac' => 'AA:BB:CC:DD:EE:10',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$instalador->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('instalaciones', ['usuario_id' => $cliente->id, 'fecha_instalacion' => null]);
        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('Cliente Sin Fecha');
    }

    public function test_datos_invalidos_no_guardan_nada(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index'))
            ->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => 'abc',
                'fecha_instalacion' => now()->addDay()->toDateString(),
                'mac' => 'ZZ12',
                'ip' => '300.1.1.1',
                'coordenadas' => '500, 20',
                'instaladores' => [],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasErrors(['numero_servicio', 'fecha_instalacion', 'mac', 'ip', 'coordenadas', 'instaladores']);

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
            'fecha_instalacion' => '2026-12-01',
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

        foreach ([['5601', 'A1:B2:C3:D4:E5:F6', [$ana->id, $luis->id], '2026-11-28'], ['5602', '11:22:33:44:55:66', [$luis->id], '2026-12-02']] as [$numero, $mac, $quienes, $fecha]) {
            $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => $numero,
                'fecha_instalacion' => $fecha,
                'mac' => $mac,
                'coordenadas' => '21.298194, -100.526667',
                'instaladores' => $quienes,
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('Registrar nueva instalación')
            ->assertSee('Instalaciones registradas')
            ->assertSee('2 en total')
            ->assertSee('Cliente Uno')
            ->assertSee('A1:B2:C3:D4:E5:F6')
            ->assertSee('Ana Lista, Luis Lista')
            ->assertSee('Captura Prueba')
            ->assertSeeInOrder(['02/12/2026', '28/11/2026']) // la instalación más reciente primero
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

    private function registrar(User $tecnico, array $datos): \App\Models\Instalacion
    {
        $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), $datos + [
            'fecha_instalacion' => '2026-12-01',
            'coordenadas' => '21.1, -101.6',
        ])->assertSessionHasNoErrors();

        return \App\Models\Instalacion::latest('id')->firstOrFail();
    }

    public function test_caja_nap_es_opcional_y_se_guarda_como_la_ubicacion(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 5801, 'nombre_cliente' => 'Cliente Nap']);
        $ana = Instalador::create(['nombre' => 'Ana Nap']);

        // Con caja NAP: se guarda "lat,lng" con 6 decimales, igual que la ubicación
        $conNap = $this->registrar($tecnico, ['numero_servicio' => '5801', 'mac' => 'AA:00:00:00:58:01', 'instaladores' => [$ana->id],
            'coordenadas_nap' => '21.2981944, -100.5266667']);
        $this->assertSame('21.298194,-100.526667', $conNap->coordenadas_nap);
        $this->assertSame('21.298194, -100.526667', $conNap->datosEdicion()['coordenadas_nap']);

        // Sin caja NAP (antena): también se registra
        $sinNap = $this->registrar($tecnico, ['numero_servicio' => '5802', 'mac' => 'AA:00:00:00:58:02', 'instaladores' => [$ana->id]]);
        $this->assertNull($sinNap->coordenadas_nap);
        $this->assertSame('', $sinNap->datosEdicion()['coordenadas_nap']);

        // Mal escrita: error solo en la caja NAP
        $this->actingAs($tecnico)->post(route('tecnico.instalaciones.store'), [
            'numero_servicio' => '5803', 'fecha_instalacion' => '2026-12-01', 'mac' => 'AA:00:00:00:58:03',
            'coordenadas' => '21.1, -101.6', 'coordenadas_nap' => 'caja 4', 'instaladores' => [$ana->id],
        ])->assertSessionHasErrors(['coordenadas_nap'])->assertSessionDoesntHaveErrors(['coordenadas']);

        // Editar: se cambia y se puede quitar
        $editar = fn (?string $nap) => $this->actingAs($tecnico)->put(route('tecnico.instalaciones.update', $sinNap->id), [
            'numero_servicio' => '5802', 'fecha_instalacion' => '2026-12-01', 'mac' => 'AA:00:00:00:58:02',
            'coordenadas' => '21.1, -101.6', 'coordenadas_nap' => $nap, 'instaladores' => [$ana->id],
        ])->assertSessionHasNoErrors();
        $editar('21.3, -100.5');
        $this->assertSame('21.300000,-100.500000', $sinNap->refresh()->coordenadas_nap);
        $editar('');
        $this->assertNull($sinNap->refresh()->coordenadas_nap);

        // En la lista: enlace al mapa de la caja NAP
        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('<label for="coordenadas_nap" class="inst-label">Ubicación de la caja <span', false)
            ->assertSee('https://www.google.com/maps?q=21.298194,-100.526667', false)
            ->assertSee('>Caja</a>', false)
            ->assertSee('<div><dt>Caja</dt>', false)
            ->assertDontSee('Caja NAP</', false);
    }

    public function test_editar_corrige_datos_y_copia_la_nueva_mac_al_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5701, 'ip' => '10.0.0.1']);
        $ana = Instalador::create(['nombre' => 'Ana Edita']);
        $beto = Instalador::create(['nombre' => 'Beto Edita']);
        $instalacion = $this->registrar($tecnico, ['numero_servicio' => '5701', 'mac' => 'AA:AA:AA:AA:AA:01', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index', ['page' => 1]))
            ->put(route('tecnico.instalaciones.update', $instalacion->id), [
                'numero_servicio' => '5701',
                'fecha_instalacion' => '2026-11-30',
                'mac' => 'bbbbbbbbbb02',
                'ip' => '10.0.0.50',
                'coordenadas' => '21.2, -101.7',
                'instaladores' => [$beto->id],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index', ['page' => 1]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('aviso_instalacion.titulo', 'Instalación actualizada');

        $instalacion->refresh();
        $this->assertSame('2026-11-30', substr((string) $instalacion->fecha_instalacion, 0, 10));
        $this->assertSame('BB:BB:BB:BB:BB:02', $instalacion->mac);
        $this->assertSame('21.200000,-101.700000', $instalacion->coordenadas);
        $this->assertSame('Beto Edita', $instalacion->instalador);
        $this->assertSame([$beto->id], $instalacion->instaladores()->pluck('instaladores.id')->all());
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'BB:BB:BB:BB:BB:02', 'ip' => '10.0.0.50']);
    }

    public function test_editar_solo_la_fecha_no_pisa_la_ficha_del_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5702, 'ip' => '10.0.0.2']);
        $ana = Instalador::create(['nombre' => 'Ana Fecha']);
        $instalacion = $this->registrar($tecnico, ['numero_servicio' => '5702', 'mac' => 'AA:AA:AA:AA:AA:03', 'instaladores' => [$ana->id]]);

        // Después alguien cambió el equipo desde Clientes
        $cliente->update(['mac' => 'CC:CC:CC:CC:CC:04']);
        $historialAntes = \App\Models\HistorialUsuario::where('usuario_original_id', $cliente->id)->count();

        $this->actingAs($tecnico)->put(route('tecnico.instalaciones.update', $instalacion->id), [
            'numero_servicio' => '5702',
            'fecha_instalacion' => '2026-11-15',
            'mac' => 'AA:AA:AA:AA:AA:03',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$ana->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'CC:CC:CC:CC:CC:04', 'ip' => '10.0.0.2']);
        $this->assertSame($historialAntes, \App\Models\HistorialUsuario::where('usuario_original_id', $cliente->id)->count());
    }

    public function test_editar_conserva_a_quien_ya_no_esta_en_la_lista(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 5703]);
        $ana = Instalador::create(['nombre' => 'Ana Lista']);
        $beto = Instalador::create(['nombre' => 'Beto Lista']);
        $carla = Instalador::create(['nombre' => 'Carla Lista']);
        $instalacion = $this->registrar($tecnico, ['numero_servicio' => '5703', 'mac' => 'AA:AA:AA:AA:AA:05', 'instaladores' => [$ana->id, $beto->id]]);

        $beto->delete();

        $this->actingAs($tecnico)->put(route('tecnico.instalaciones.update', $instalacion->id), [
            'numero_servicio' => '5703',
            'fecha_instalacion' => '2026-12-01',
            'mac' => 'AA:AA:AA:AA:AA:05',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$carla->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Beto Lista, Carla Lista', $instalacion->refresh()->instalador);
    }

    public function test_editar_con_errores_regresa_a_la_misma_instalacion(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 5704]);
        $ana = Instalador::create(['nombre' => 'Ana Error']);
        $instalacion = $this->registrar($tecnico, ['numero_servicio' => '5704', 'mac' => 'AA:AA:AA:AA:AA:06', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index'))
            ->put(route('tecnico.instalaciones.update', $instalacion->id), [
                'editando' => $instalacion->id,
                'numero_servicio' => '5704',
                'fecha_instalacion' => now()->addDays(3)->toDateString(),
                'mac' => 'AA:AA:AA:AA:AA:06',
                'coordenadas' => '21.1, -101.6',
                'instaladores' => [$ana->id],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasErrors(['fecha_instalacion'])
            ->assertSessionHasInput('editando', $instalacion->id);

        $this->assertSame('2026-12-01', substr((string) $instalacion->refresh()->fecha_instalacion, 0, 10));
    }

    public function test_registrar_una_instalacion_mas_vieja_no_cambia_la_ficha(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5901, 'ip' => null]);
        $ana = Instalador::create(['nombre' => 'Ana Orden']);

        $this->registrar($tecnico, ['numero_servicio' => '5901', 'fecha_instalacion' => '2026-12-05', 'mac' => 'AA:AA:AA:AA:AA:51', 'ip' => '10.0.5.1', 'instaladores' => [$ana->id]]);
        // Se captura después una instalación de un mes antes (la casa anterior)
        $this->registrar($tecnico, ['numero_servicio' => '5901', 'fecha_instalacion' => '2026-11-05', 'mac' => 'AA:AA:AA:AA:AA:50', 'ip' => '10.0.5.0', 'instaladores' => [$ana->id]]);

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:AA:AA:AA:AA:51', 'ip' => '10.0.5.1']);
    }

    public function test_cambiar_la_fecha_de_la_vieja_la_vuelve_la_vigente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5902, 'ip' => null]);
        $ana = Instalador::create(['nombre' => 'Ana Fecha Vieja']);

        $vieja = $this->registrar($tecnico, ['numero_servicio' => '5902', 'fecha_instalacion' => '2026-11-01', 'mac' => 'AA:AA:AA:AA:AA:60', 'ip' => '10.0.6.0', 'instaladores' => [$ana->id]]);
        $this->registrar($tecnico, ['numero_servicio' => '5902', 'fecha_instalacion' => '2026-11-20', 'mac' => 'AA:AA:AA:AA:AA:61', 'ip' => '10.0.6.1', 'instaladores' => [$ana->id]]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:AA:AA:AA:AA:61']);

        // Corregir la fecha de la primera: en realidad fue la más reciente
        $this->actingAs($tecnico)->put(route('tecnico.instalaciones.update', $vieja->id), [
            'numero_servicio' => '5902',
            'fecha_instalacion' => '2026-11-25',
            'mac' => 'AA:AA:AA:AA:AA:60',
            'ip' => '10.0.6.0',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$ana->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:AA:AA:AA:AA:60', 'ip' => '10.0.6.0']);
    }

    public function test_eliminar_la_mas_reciente_devuelve_la_mac_de_la_anterior(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5903, 'ip' => null]);
        $ana = Instalador::create(['nombre' => 'Ana Anterior']);

        $this->registrar($tecnico, ['numero_servicio' => '5903', 'fecha_instalacion' => '2026-11-01', 'mac' => 'AA:AA:AA:AA:AA:70', 'ip' => '10.0.7.0', 'instaladores' => [$ana->id]]);
        $nueva = $this->registrar($tecnico, ['numero_servicio' => '5903', 'fecha_instalacion' => '2026-12-01', 'mac' => 'AA:AA:AA:AA:AA:71', 'ip' => '10.0.7.1', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertSee('Es su instalaci', false); // va dentro de @js(), que escapa los acentos

        $this->actingAs($tecnico)->delete(route('tecnico.instalaciones.destroy', $nueva->id))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:AA:AA:AA:AA:70', 'ip' => '10.0.7.0']);
    }

    public function test_cambiar_de_cliente_actualiza_las_dos_fichas(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $equivocado = Usuario::factory()->create(['numero_servicio' => 5904, 'ip' => null]);
        $correcto = Usuario::factory()->create(['numero_servicio' => 5905, 'ip' => null]);
        $ana = Instalador::create(['nombre' => 'Ana Cliente']);

        $this->registrar($tecnico, ['numero_servicio' => '5904', 'fecha_instalacion' => '2026-10-01', 'mac' => 'AA:AA:AA:AA:AA:80', 'ip' => '10.0.8.0', 'instaladores' => [$ana->id]]);
        $mal = $this->registrar($tecnico, ['numero_servicio' => '5904', 'fecha_instalacion' => '2026-12-01', 'mac' => 'AA:AA:AA:AA:AA:81', 'ip' => '10.0.8.1', 'instaladores' => [$ana->id]]);

        // Se registró con el número equivocado: pasa al cliente correcto
        $this->actingAs($tecnico)->put(route('tecnico.instalaciones.update', $mal->id), [
            'numero_servicio' => '5905',
            'fecha_instalacion' => '2026-12-01',
            'mac' => 'AA:AA:AA:AA:AA:81',
            'ip' => '10.0.8.1',
            'coordenadas' => '21.1, -101.6',
            'instaladores' => [$ana->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('usuarios', ['id' => $correcto->id, 'mac' => 'AA:AA:AA:AA:AA:81', 'ip' => '10.0.8.1']);
        $this->assertDatabaseHas('usuarios', ['id' => $equivocado->id, 'mac' => 'AA:AA:AA:AA:AA:80', 'ip' => '10.0.8.0']);
    }

    public function test_eliminar_quita_la_instalacion_sin_tocar_al_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 5705, 'nombre_cliente' => 'Cliente Borrar']);
        $ana = Instalador::create(['nombre' => 'Ana Borrar']);
        $instalacion = $this->registrar($tecnico, ['numero_servicio' => '5705', 'mac' => 'AA:AA:AA:AA:AA:07', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index'))
            ->delete(route('tecnico.instalaciones.destroy', $instalacion->id))
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHas('aviso_instalacion', ['titulo' => 'Instalación eliminada', 'detalle' => '5705 · Cliente Borrar']);

        $this->assertDatabaseMissing('instalaciones', ['id' => $instalacion->id]);
        $this->assertDatabaseCount('instalacion_instalador', 0);
        $this->assertDatabaseHas('instaladores', ['id' => $ana->id]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:AA:AA:AA:AA:07']);
    }

    public function test_otros_perfiles_no_pueden_entrar(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('tecnico.instalaciones.index'))->assertForbidden();
        $this->actingAs($admin)->postJson(route('tecnico.instalaciones.instaladores.store'), ['nombre' => 'X'])->assertForbidden();
        $this->actingAs($admin)->delete(route('tecnico.instalaciones.destroy', 1))->assertForbidden();
        $this->actingAs($admin)->put(route('tecnico.instalaciones.update', 1), [])->assertForbidden();
    }

    public function test_busqueda_de_cliente_avisa_si_ya_tiene_instalacion(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 5801, 'nombre_cliente' => 'Cliente Previo']);
        $ana = Instalador::create(['nombre' => 'Ana Previa']);

        $this->actingAs($tecnico)
            ->getJson(route('tecnico.instalaciones.cliente', ['numero' => 5801]))
            ->assertOk()
            ->assertJsonPath('instalaciones_previas', 0)
            ->assertJsonPath('ultima_instalacion', null);

        $this->registrar($tecnico, ['numero_servicio' => '5801', 'fecha_instalacion' => '2026-11-20', 'mac' => 'AA:AA:AA:AA:AA:20', 'instaladores' => [$ana->id]]);
        $reciente = $this->registrar($tecnico, ['numero_servicio' => '5801', 'fecha_instalacion' => '2026-12-04', 'mac' => 'AA:AA:AA:AA:AA:21', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->getJson(route('tecnico.instalaciones.cliente', ['numero' => 5801]))
            ->assertOk()
            ->assertJsonPath('instalaciones_previas', 2)
            ->assertJsonPath('ultima_instalacion.id', $reciente->id)
            ->assertJsonPath('ultima_instalacion.cuando', 'del 04/12/2026')
            ->assertJsonPath('ultima_instalacion.fecha', '2026-12-04')
            ->assertJsonPath('ultima_instalacion.mac', 'AA:AA:AA:AA:AA:21')
            ->assertJsonPath('ultima_instalacion.instaladores', [(string) $ana->id])
            ->assertJsonPath('ultima_instalacion.etiqueta', '5801 · Cliente Previo');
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

    public function test_numero_que_aun_no_esta_en_clientes_queda_en_espera(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Espera']);

        $this->actingAs($tecnico)
            ->post(route('tecnico.instalaciones.store'), [
                'numero_servicio' => '7001',
                'fecha_instalacion' => '2026-12-03',
                'mac' => 'AA:00:00:00:70:01',
                'ip' => '10.7.0.1',
                'coordenadas' => '21.1, -101.6',
                'instaladores' => [$ana->id],
            ])
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('aviso_instalacion.detalle', '7001 · En espera de registro');

        $this->assertDatabaseHas('instalaciones', ['usuario_id' => null, 'numero_servicio_pendiente' => 7001, 'mac' => 'AA:00:00:00:70:01']);

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('1 en total · 1 en espera de registro')
            ->assertSee('7001')
            ->assertSee('En espera de registro');

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index', ['buscar' => '7001']))
            ->assertOk()
            ->assertSee('AA:00:00:00:70:01');
    }

    public function test_al_dar_de_alta_el_cliente_se_une_la_instalacion_y_toma_la_mac_mas_reciente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Alta']);
        $vieja = $this->registrar($tecnico, ['numero_servicio' => '7002', 'fecha_instalacion' => '2026-11-01', 'mac' => 'AA:00:00:00:70:21', 'ip' => '10.7.0.21', 'instaladores' => [$ana->id]]);
        $nueva = $this->registrar($tecnico, ['numero_servicio' => '7002', 'fecha_instalacion' => '2026-12-02', 'mac' => 'AA:00:00:00:70:22', 'ip' => '10.7.0.22', 'instaladores' => [$ana->id]]);

        // Rayón (o cualquier perfil) da de alta al cliente con ese número.
        $cliente = Usuario::factory()->create(['numero_servicio' => 7002, 'mac' => null, 'ip' => null]);

        $this->assertDatabaseHas('instalaciones', ['id' => $vieja->id, 'usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);
        $this->assertDatabaseHas('instalaciones', ['id' => $nueva->id, 'usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:00:00:00:70:22', 'ip' => '10.7.0.22']);
        $this->assertDatabaseHas('usuarios_historial', ['usuario_original_id' => $cliente->id, 'accion' => 'Actualizado']);
    }

    public function test_dar_de_alta_sin_instalacion_no_toca_la_ficha(): void
    {
        $cliente = Usuario::factory()->create(['numero_servicio' => 7010, 'mac' => 'BB:00:00:00:70:10', 'ip' => '10.7.0.10']);

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'BB:00:00:00:70:10', 'ip' => '10.7.0.10']);
        $this->assertDatabaseMissing('usuarios_historial', ['usuario_original_id' => $cliente->id]);
    }

    public function test_cambiar_el_numero_de_un_cliente_une_las_que_esperaban_ese_numero(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Cambio']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 7003, 'mac' => null]);
        $espera = $this->registrar($tecnico, ['numero_servicio' => '7004', 'mac' => 'AA:00:00:00:70:04', 'instaladores' => [$ana->id]]);

        $cliente->update(['numero_servicio' => 7004]);

        $this->assertDatabaseHas('instalaciones', ['id' => $espera->id, 'usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:00:00:00:70:04']);
    }

    public function test_si_la_union_falla_el_alta_del_cliente_sigue(): void
    {
        Exceptions::fake();
        $this->mock(InstalacionesClienteService::class)
            ->shouldReceive('vincularEnEspera')
            ->andThrow(new \RuntimeException('falla de prueba'));

        $cliente = Usuario::factory()->create(['numero_servicio' => 7005]);

        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'numero_servicio' => 7005]);
        Exceptions::assertReported(\RuntimeException::class);
    }

    public function test_al_abrir_instalaciones_se_unen_las_que_ya_tienen_cliente(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Red']);
        $espera = $this->registrar($tecnico, ['numero_servicio' => '7006', 'mac' => 'AA:00:00:00:70:06', 'instaladores' => [$ana->id]]);

        // Alta por un camino que no dispara eventos del modelo.
        $cliente = Usuario::withoutEvents(fn () => Usuario::factory()->create(['numero_servicio' => 7006, 'nombre_cliente' => 'Cliente Red', 'mac' => null]));
        $this->assertDatabaseHas('instalaciones', ['id' => $espera->id, 'usuario_id' => null]);

        $this->actingAs($tecnico)->get(route('tecnico.instalaciones.index'))
            ->assertOk()
            ->assertSee('Cliente Red')
            ->assertDontSee('en espera de registro');

        $this->assertDatabaseHas('instalaciones', ['id' => $espera->id, 'usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:00:00:00:70:06']);
    }

    public function test_busqueda_de_numero_en_espera_avisa_de_la_instalacion_previa(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Busca']);
        $espera = $this->registrar($tecnico, ['numero_servicio' => '7007', 'fecha_instalacion' => '2026-12-04', 'mac' => 'AA:00:00:00:70:07', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->getJson(route('tecnico.instalaciones.cliente', ['numero' => 7007]))
            ->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('instalaciones_previas', 1)
            ->assertJsonPath('ultima_instalacion.id', $espera->id)
            ->assertJsonPath('ultima_instalacion.numero', '7007')
            ->assertJsonPath('ultima_instalacion.cuando', 'del 04/12/2026')
            ->assertJsonPath('ultima_instalacion.etiqueta', '7007 · En espera de registro');
    }

    public function test_editar_cambia_entre_en_espera_y_cliente_registrado(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Edita']);
        $cliente = Usuario::factory()->create(['numero_servicio' => 7008, 'mac' => 'CC:00:00:00:70:08']);
        $espera = $this->registrar($tecnico, ['numero_servicio' => '7009', 'mac' => 'AA:00:00:00:70:09', 'instaladores' => [$ana->id]]);
        $datos = ['fecha_instalacion' => '2026-12-01', 'mac' => 'AA:00:00:00:70:09', 'coordenadas' => '21.1, -101.6', 'instaladores' => [$ana->id]];

        // El técnico se equivocó de número: era el 7008, que ya está en Clientes.
        $this->actingAs($tecnico)
            ->put(route('tecnico.instalaciones.update', $espera->id), ['numero_servicio' => '7008'] + $datos)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('instalaciones', ['id' => $espera->id, 'usuario_id' => $cliente->id, 'numero_servicio_pendiente' => null]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:00:00:00:70:09']);

        // Y de vuelta a un número sin alta: queda en espera; la ficha del 7008 no cambia.
        $this->actingAs($tecnico)
            ->put(route('tecnico.instalaciones.update', $espera->id), ['numero_servicio' => '7009'] + $datos)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('aviso_instalacion.detalle', '7009 · En espera de registro');
        $this->assertDatabaseHas('instalaciones', ['id' => $espera->id, 'usuario_id' => null, 'numero_servicio_pendiente' => 7009]);
        $this->assertDatabaseHas('usuarios', ['id' => $cliente->id, 'mac' => 'AA:00:00:00:70:09']);
    }

    public function test_eliminar_una_en_espera(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Borra']);
        $espera = $this->registrar($tecnico, ['numero_servicio' => '7011', 'mac' => 'AA:00:00:00:70:11', 'instaladores' => [$ana->id]]);

        $this->actingAs($tecnico)
            ->from(route('tecnico.instalaciones.index'))
            ->delete(route('tecnico.instalaciones.destroy', $espera->id))
            ->assertRedirect(route('tecnico.instalaciones.index'))
            ->assertSessionHas('aviso_instalacion.detalle', '7011 · En espera de registro');

        $this->assertDatabaseMissing('instalaciones', ['id' => $espera->id]);
    }

    public function test_numero_en_espera_no_aparece_como_disponible_ni_se_puede_apartar(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        $ana = Instalador::create(['nombre' => 'Ana Disponibles']);
        $this->registrar($tecnico, ['numero_servicio' => '6005', 'mac' => 'AA:00:00:00:60:05', 'instaladores' => [$ana->id]]);
        $rango = ['rango_inicio' => 6000, 'rango_fin' => 6010];

        foreach (['admin', 'pagos'] as $rol) {
            $usuario = User::factory()->create(['role' => $rol]);

            $numeros = collect($this->actingAs($usuario)
                ->getJson(route("{$rol}.clientes.numeros-disponibles", $rango))
                ->assertOk()
                ->json('numeros'))->pluck('numero');
            $this->assertNotContains(6005, $numeros, "{$rol} ofrece un número en espera");
            $this->assertContains(6004, $numeros);

            $this->actingAs($usuario)
                ->postJson(route("{$rol}.clientes.numeros-disponibles.apartar"), ['numero' => 6005])
                ->assertStatus(422)
                ->assertJsonPath('message', 'Este número ya tiene una instalación en espera de registro.');
        }

        $this->assertDatabaseMissing('numeros_apartados', ['numero_servicio' => 6005]);
    }
}
