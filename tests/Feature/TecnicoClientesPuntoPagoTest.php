<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use App\Services\MorosidadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TecnicoClientesPuntoPagoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_punto_sigue_la_regla_de_cortes(): void
    {
        $tecnico = User::factory()->create(['role' => 'tecnico']);
        Usuario::factory()->create(['numero_servicio' => 9001, 'nombre_cliente' => 'Cliente Verde']);
        Usuario::factory()->create(['numero_servicio' => 9002, 'nombre_cliente' => 'Cliente Amarillo']);
        Usuario::factory()->create(['numero_servicio' => 9003, 'nombre_cliente' => 'Cliente Rojo']);

        // 9001 pagó; 9002 solo debe el mes en curso; 9003 debe meses anteriores (Cortes lo marca «por cortar»).
        $adeudos = [
            '9001' => ['pendiente' => 0, 'desde_mes_label' => '', 'corte' => false],
            '9002' => ['pendiente' => 300, 'desde_mes_label' => 'diciembre 2026', 'corte' => false],
            '9003' => ['pendiente' => 650, 'desde_mes_label' => 'noviembre 2026', 'corte' => true],
        ];
        $this->mock(MorosidadService::class, function ($mock) use ($adeudos) {
            $mock->shouldReceive('calcularAdeudoUsuario')->andReturnUsing(fn (string $numero) => $adeudos[$numero]);
            $mock->shouldReceive('debeSerCortado')->andReturnUsing(fn ($usuario, array $adeudo) => $adeudo['corte']);
        });

        $this->actingAs($tecnico)
            ->get(route('tecnico.clientes.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'punto-pago al-corriente', 'Cliente Verde',
                'punto-pago mes-actual', 'Cliente Amarillo',
                'punto-pago corte', 'Cliente Rojo',
            ], false)
            ->assertSee('Debe meses anteriores: por cortar');
    }
}
