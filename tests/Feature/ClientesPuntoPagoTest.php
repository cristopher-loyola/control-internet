<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use App\Services\MorosidadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Semáforo de pago junto al nombre en Clientes (Soporte Técnico y Admin),
 * con la regla de Cortes: verde al corriente, amarillo solo el mes en curso,
 * rojo debe meses anteriores (por cortar).
 */
class ClientesPuntoPagoTest extends TestCase
{
    use RefreshDatabase;

    private function clientesConTresEstados(): void
    {
        Usuario::factory()->create(['numero_servicio' => 9001, 'nombre_cliente' => 'Cliente Verde']);
        Usuario::factory()->create(['numero_servicio' => 9002, 'nombre_cliente' => 'Cliente Amarillo']);
        Usuario::factory()->create(['numero_servicio' => 9003, 'nombre_cliente' => 'Cliente Rojo']);

        // 9001 pagó; 9002 solo debe el mes en curso; 9003 debe meses anteriores (Cortes lo marca «por cortar»).
        $adeudos = [
            '9001' => ['pendiente' => 0, 'desde_mes_label' => '', 'corte' => false],
            '9002' => ['pendiente' => 300, 'desde_mes_label' => 'diciembre 2026', 'corte' => false],
            '9003' => ['pendiente' => 650, 'desde_mes_label' => 'noviembre 2026', 'corte' => true],
        ];
        // Parcial: puntoPago() corre su código real sobre estos adeudos.
        $this->partialMock(MorosidadService::class, function ($mock) use ($adeudos) {
            $mock->shouldReceive('calcularAdeudoUsuario')->andReturnUsing(fn (string $numero) => $adeudos[$numero]);
            $mock->shouldReceive('debeSerCortado')->andReturnUsing(fn ($usuario, array $adeudo) => $adeudo['corte']);
        });
    }

    private function semaforoEnOrden(): array
    {
        return [
            'punto-pago al-corriente', 'Cliente Verde',
            'punto-pago mes-actual', 'Cliente Amarillo',
            'punto-pago corte', 'Cliente Rojo',
        ];
    }

    public function test_soporte_tecnico_muestra_semaforo_y_texto_de_adeudo(): void
    {
        $this->clientesConTresEstados();

        $this->actingAs(User::factory()->create(['role' => 'tecnico']))
            ->get(route('tecnico.clientes.index'))
            ->assertOk()
            ->assertSeeInOrder($this->semaforoEnOrden(), false)
            ->assertSee('Debe meses anteriores: por cortar')
            ->assertSee('Adeuda desde noviembre 2026');
    }

    public function test_admin_muestra_solo_el_semaforo_sin_texto_de_adeudo(): void
    {
        $this->clientesConTresEstados();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.clientes.index'))
            ->assertOk()
            ->assertSeeInOrder($this->semaforoEnOrden(), false)
            ->assertSee('Debe meses anteriores: por cortar')
            ->assertDontSee('Adeuda desde noviembre 2026');
    }
}
