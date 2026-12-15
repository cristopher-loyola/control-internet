<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ficha del cliente en Contrataciones: dos bloques (Contacto y Servicio),
 * sin datos internos y sin renglones vacíos.
 */
class ContratacionesFichaTest extends TestCase
{
    use RefreshDatabase;

    public function test_ficha_muestra_lo_esencial_y_oculta_lo_vacio_e_interno(): void
    {
        $cliente = Usuario::factory()->create([
            'numero_servicio' => 9001,
            'nombre_cliente' => 'Cliente Ficha',
            'telefono' => '4681057656',
            'domicilio' => 'Pozo Hondo',
            'comunidad' => '-',
            'uso' => null,
            'dispositivo' => null,
            'tarifa' => 300,
            'tecnologia' => 'ina',
            'megas' => 10,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'contrataciones']))
            ->get(route('contrataciones.clientes.show', $cliente->id))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Ficha', '#9001', 'Contacto', '468 105 7656', 'Pozo Hondo', 'Servicio', '$300.00 · INA · 10 Mb'])
            ->assertSee('href="tel:4681057656"', false)
            ->assertDontSee('Servicio ID')
            ->assertDontSee('<dt>Comunidad</dt>', false)
            ->assertDontSee('<dt>Uso</dt>', false)
            ->assertDontSee('<dt>Dispositivo</dt>', false);
    }
}
