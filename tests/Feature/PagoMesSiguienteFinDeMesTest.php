<?php

namespace Tests\Feature;

use App\Models\CorteCaja;
use App\Models\Factura;
use App\Models\User;
use App\Models\Usuario;
use App\Services\MorosidadService;
use App\Services\WhatsAppNotifierService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * "Hoy + 1 mes" a fin de mes no debe saltarse un mes: el 30 de enero más un
 * mes daba "30 de febrero", que se recorría a marzo.
 */
class PagoMesSiguienteFinDeMesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('estados')->updateOrInsert(['id' => 1], ['nombre' => 'Activado']);
        DB::table('estados')->updateOrInsert(['id' => 2], ['nombre' => 'Desactivado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 1], ['nombre' => 'Pagado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 3], ['nombre' => 'Cancelado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 4], ['nombre' => 'Pendiente de pago']);
        DB::table('servicios')->updateOrInsert(['id' => 1], ['nombre' => 'Internet']);
        $this->mock(WhatsAppNotifierService::class)
            ->shouldReceive('enviarNotificacionReactivacion')->andReturn(false);
    }

    public static function dias(): array
    {
        return [
            '28 de enero' => ['2027-01-28', '2027-02'],
            '29 de enero' => ['2027-01-29', '2027-02'],
            '30 de enero' => ['2027-01-30', '2027-02'],
            '31 de enero' => ['2027-01-31', '2027-02'],
            '30 de enero de año bisiesto' => ['2028-01-30', '2028-02'],
            '31 de agosto' => ['2027-08-31', '2027-09'],
            '31 de diciembre' => ['2026-12-31', '2027-01'],
        ];
    }

    public static function zonas(): array
    {
        return [['chivato'], ['pozo_hondo'], ['rosalito'], ['mesas'], ['matancillas']];
    }

    private function cliente(array $atributos = []): Usuario
    {
        return Usuario::create(array_merge([
            'numero_servicio' => '8500', 'nombre_cliente' => 'Cliente fin de mes',
            'domicilio' => 'Domicilio de prueba', 'tarifa' => 300,
            'estado_id' => 1, 'estatus_servicio_id' => 1, 'servicio_id' => 1,
        ], $atributos));
    }

    private function pagar(string $ruta, array $payload = [], float $total = 300)
    {
        return $this->postJson(route($ruta), [
            'numero_servicio' => '8500', 'total' => $total,
            'payload' => array_merge([
                'nombre' => 'Cliente fin de mes', 'mensualidad' => 300, 'recargo' => 'no',
                'otro' => 'no', 'prepay' => 'no', 'pago_anterior' => 0,
            ], $payload),
        ]);
    }

    #[DataProvider('dias')]
    public function test_administrador_y_pagos_guardan_el_mes_que_sigue(string $hoy, string $esperado): void
    {
        foreach (['admin' => 'admin.pagos.facturas.store', 'pagos' => 'pagos.recibos.facturas.store'] as $rol => $ruta) {
            Factura::query()->forceDelete();
            Usuario::query()->delete();
            $this->cliente();
            $this->actingAs(User::factory()->create(['role' => $rol]));

            $this->travelTo(Carbon::parse($hoy)->startOfMonth()->setTime(10, 0));
            $this->pagar($ruta)->assertOk();
            $this->travelTo(Carbon::parse("$hoy 11:00:00"));
            $this->pagar($ruta, ['mes_siguiente' => true])->assertOk();

            $this->assertSame($esperado, Factura::latest('id')->value('periodo'), "$rol, $hoy");
        }
    }

    public function test_quien_paga_febrero_el_30_de_enero_no_lo_vuelve_a_deber(): void
    {
        $this->cliente();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->travelTo(Carbon::parse('2027-01-05 10:00:00'));
        $this->pagar('admin.pagos.facturas.store')->assertOk();
        $this->travelTo(Carbon::parse('2027-01-30 11:00:00'));
        $this->pagar('admin.pagos.facturas.store', ['mes_siguiente' => true])->assertOk();

        $this->travelTo(Carbon::parse('2027-02-10 09:00:00'));
        $this->assertEquals(0, app(MorosidadService::class)->calcularAdeudoUsuario('8500')['pendiente']);
        $this->travelTo(Carbon::parse('2027-03-01 09:00:00'));
        $marzo = app(MorosidadService::class)->calcularAdeudoUsuario('8500');
        $this->assertEquals(300, $marzo['pendiente']);
        $this->assertSame('2027-03', $marzo['desde_periodo']);
    }

    #[DataProvider('zonas')]
    public function test_las_zonas_guardan_el_mes_que_sigue(string $zona): void
    {
        $this->travelTo(Carbon::parse('2027-01-30 11:00:00'));
        $this->cliente();
        $cajero = User::factory()->create(['role' => $zona]);
        $this->actingAs($cajero);
        CorteCaja::create(['user_id' => $cajero->id, 'zona' => $zona, 'fecha_inicio' => now(), 'estado' => 'activo']);

        $this->pagar("$zona.recibos.facturas.store", ['mes_siguiente' => true])->assertOk();

        $this->assertSame('2027-02', Factura::latest('id')->value('periodo'));
    }

    public function test_pago_que_abona_al_adeudo_viejo_programa_febrero(): void
    {
        $this->travelTo(Carbon::parse('2027-01-30 11:00:00'));
        $this->cliente(['adeudo_monto' => 200, 'adeudo_descripcion' => 'Adeudo anterior']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        // 300 de enero + 50 de recargo + 100 al adeudo viejo
        $this->pagar('admin.pagos.facturas.store', ['recargo' => 'si'], 450)->assertOk();

        $cliente = Usuario::where('numero_servicio', '8500')->first();
        $this->assertSame('2027-02', $cliente->proximo_pago);
        $this->assertEquals(100, $cliente->adeudo_monto);
    }

    public function test_cancelar_el_servicio_programa_febrero(): void
    {
        $this->travelTo(Carbon::parse('2027-01-30 11:00:00'));
        $this->cliente();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->pagar('admin.pagos.facturas.store', ['otro' => 'cancelacion', 'cancelacion_monto' => 0], 0)->assertOk();

        $this->assertSame('2027-02', Usuario::where('numero_servicio', '8500')->value('proximo_pago'));
    }

    public function test_alta_sin_mes_de_primer_pago_queda_en_febrero(): void
    {
        $this->travelTo(Carbon::parse('2027-01-30 11:00:00'));
        // En MySQL estas columnas ya aceptan NULL (migración 2026_03_05); en SQLite no se aplica.
        Schema::table('usuarios', function (Blueprint $table) {
            foreach (['estado_id', 'estatus_servicio_id', 'servicio_id'] as $columna) {
                $table->unsignedBigInteger($columna)->nullable()->change();
            }
        });
        foreach (['admin' => '8601', 'contrataciones' => '8602'] as $rol => $numero) {
            $this->actingAs(User::factory()->create(['role' => $rol]));
            $this->post(route("$rol.clientes.store"), [
                'numero_servicio' => $numero, 'nombre_cliente' => 'Alta fin de mes', 'domicilio' => 'Calle 1',
                'comunidad' => 'Centro', 'telefono' => '4680000000', 'uso' => 'Residencial', 'megas' => 20,
                'tecnologia' => 'ina', 'dispositivo' => 'como dato', 'tarifa' => 300, 'primer_pago' => 150,
            ])->assertSessionHasNoErrors();

            $alta = Usuario::where('numero_servicio', $numero)->first();
            $this->assertNotNull($alta, $rol);
            $this->assertStringStartsWith('2027-02-07', (string) $alta->primer_pago_vencimiento, $rol);
            $this->assertStringStartsWith('2027-02-01', (string) $alta->fecha_contratacion, $rol);
        }
    }
}
