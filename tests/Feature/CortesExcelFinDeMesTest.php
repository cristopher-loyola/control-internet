<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El Excel de cortes resalta a quien debe dos meses anteriores o más. "Hoy - 1
 * mes" el 31 de diciembre daba "31 de noviembre", que se recorría a diciembre,
 * y resaltaba también a quien solo debía el mes anterior.
 */
class CortesExcelFinDeMesTest extends TestCase
{
    use RefreshDatabase;

    public static function dias(): array
    {
        // hoy, mes en curso, mes anterior, dos meses antes
        return [
            '30 de diciembre' => ['2026-12-30', '2026-12', '2026-11', '2026-10'],
            '31 de diciembre' => ['2026-12-31', '2026-12', '2026-11', '2026-10'],
            '1 de enero' => ['2027-01-01', '2027-01', '2026-12', '2026-11'],
            '30 de marzo' => ['2027-03-30', '2027-03', '2027-02', '2027-01'],
        ];
    }

    #[DataProvider('dias')]
    public function test_solo_resalta_a_quien_debe_dos_meses_anteriores(string $hoy, string $actual, string $anterior, string $dosAntes): void
    {
        $this->travelTo(Carbon::parse("$hoy 10:00:00"));
        DB::table('estados')->updateOrInsert(['id' => 1], ['nombre' => 'Activado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 4], ['nombre' => 'Pendiente de pago']);
        DB::table('servicios')->updateOrInsert(['id' => 1], ['nombre' => 'Internet']);
        foreach (['8701' => $actual, '8702' => $anterior, '8703' => $dosAntes] as $numero => $debeDesde) {
            Usuario::create([
                'numero_servicio' => (string) $numero, 'nombre_cliente' => 'Cliente corte', 'domicilio' => 'Calle 1',
                'tarifa' => 300, 'estado_id' => 1, 'estatus_servicio_id' => 4, 'servicio_id' => 1, 'proximo_pago' => $debeDesde,
            ]);
        }

        foreach (['admin', 'pagos', 'tecnico'] as $rol) {
            $excel = $this->actingAs(User::factory()->create(['role' => $rol]))
                ->get(route("$rol.cortes.export.csv"))->assertOk()->streamedContent();

            $this->assertStringNotContainsString('8701', $excel, "$rol: quien solo debe el mes en curso no se corta");
            $this->assertStringContainsString('<tr><td>8702</td>', $excel, "$rol: un mes anterior, sin resaltar");
            $this->assertStringContainsString('<tr class="varios-meses"><td>8703</td>', $excel, "$rol: dos meses anteriores, resaltado");
        }
    }
}
