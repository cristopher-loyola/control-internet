<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use App\Services\MorosidadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * En Contrataciones el cliente se edita directo desde la lista (modal Editar),
 * sin pasar por la ficha.
 */
class ContratacionesEditarTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = User::factory()->create(['role' => 'contrataciones']);
        $this->partialMock(MorosidadService::class, function ($mock) {
            $mock->shouldReceive('calcularAdeudoUsuario')->andReturn(['pendiente' => 0]);
            $mock->shouldReceive('debeSerCortado')->andReturn(false);
        });
    }

    public function test_la_lista_abre_editar_en_lugar_de_ver(): void
    {
        $cliente = Usuario::factory()->create(['numero_servicio' => 9001, 'nombre_cliente' => 'Cliente Lista']);

        $this->actingAs($this->usuario)
            ->get(route('contrataciones.clientes.index'))
            ->assertOk()
            ->assertSee('x-on:click="editar(', false)
            ->assertSee('aria-label="Editar a Cliente Lista"', false)
            ->assertSee('id="contrataciones-clientes-edit-form"', false)
            ->assertDontSee(route('contrataciones.clientes.show', $cliente->id), false);
    }

    public function test_al_guardar_regresa_a_la_misma_pagina_de_la_lista(): void
    {
        $cliente = Usuario::factory()->create(['numero_servicio' => 9001, 'nombre_cliente' => 'Antes']);
        $listaFiltrada = route('contrataciones.clientes.index', ['q' => 'Antes', 'page' => 2]);

        $this->actingAs($this->usuario)
            ->from($listaFiltrada)
            ->post(route('contrataciones.clientes.edit'), [
                'id' => $cliente->id,
                'numero_servicio' => 9001,
                'nombre_cliente' => 'Después',
                'tarifa' => '400.00',
                'tecnologia' => 'ina',
                // El modal manda estado y estatus marcados (antes llegaban vacíos y la base los rechaza)
                'estado_id' => $cliente->estado_id,
                'estatus_servicio_id' => $cliente->estatus_servicio_id,
            ])
            ->assertRedirect($listaFiltrada)
            ->assertSessionHas('status', 'cliente-actualizado');

        $cliente->refresh();
        $this->assertSame('Después', $cliente->nombre_cliente);
        $this->assertSame(20, (int) $cliente->megas); // MegasAssigner: $400 INA = 20
    }

    public function test_si_hay_error_reabre_el_formulario_con_lo_capturado(): void
    {
        $cliente = Usuario::factory()->create(['numero_servicio' => 9001, 'nombre_cliente' => 'Antes']);
        Usuario::factory()->create(['numero_servicio' => 9002]);
        $lista = route('contrataciones.clientes.index');

        $this->actingAs($this->usuario)
            ->from($lista)
            ->post(route('contrataciones.clientes.edit'), [
                'id' => $cliente->id,
                'numero_servicio' => 9002, // ya lo usa otro cliente
                'nombre_cliente' => 'Nombre Capturado',
            ])
            ->assertRedirect($lista)
            ->assertSessionHasErrors(['numero_servicio'], null, 'clienteEdit');

        $this->actingAs($this->usuario)
            ->get($lista)
            ->assertOk()
            ->assertSee('numero de servicio en uso')
            ->assertSee('Nombre Capturado')
            ->assertDontSee('_token&quot;', false);
    }
}
