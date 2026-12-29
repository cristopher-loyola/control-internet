<?php

namespace Tests\Feature;

use App\Models\CorteCaja;
use App\Models\Factura;
use App\Models\User;
use App\Models\Usuario;
use App\Services\WhatsAppNotifierService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerfilMatancillasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-10 09:00:00'));
        DB::table('estados')->updateOrInsert(['id' => 1], ['nombre' => 'Activado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 1], ['nombre' => 'Pagado']);
        DB::table('estatus_servicios')->updateOrInsert(['id' => 4], ['nombre' => 'Pendiente de pago']);
        DB::table('servicios')->updateOrInsert(['id' => 1], ['nombre' => 'Internet']);
        $this->mock(WhatsAppNotifierService::class)
            ->shouldReceive('enviarNotificacionReactivacion')->andReturn(false);
    }

    private function cliente(): Usuario
    {
        return Usuario::create([
            'numero_servicio' => '8500', 'nombre_cliente' => 'Cliente matancillas',
            'domicilio' => 'Domicilio de prueba', 'tarifa' => 300,
            'estado_id' => 1, 'estatus_servicio_id' => 4, 'servicio_id' => 1,
            'proximo_pago' => '2026-11',
        ]);
    }

    private function pagoConRecargo(): array
    {
        return [
            'numero_servicio' => '8500', 'total' => 350,
            'payload' => [
                'nombre' => 'Cliente matancillas', 'mensualidad' => 300,
                'recargo' => 'si', 'metodo' => 'Efectivo', 'otro' => 'no',
                'prepay' => 'no', 'cobro' => 'Matancillas',
            ],
        ];
    }

    public function test_login_redirige_al_panel_de_matancillas_y_muestra_todas_sus_secciones(): void
    {
        $cajero = User::factory()->create(['role' => 'matancillas', 'password' => bcrypt('secreto123')]);

        $this->post('/login', ['email' => $cajero->email, 'password' => 'secreto123'])
            ->assertRedirect(route('matancillas.index', absolute: false));

        foreach (['matancillas.index', 'matancillas.pagos', 'matancillas.corte', 'matancillas.historial', 'matancillas.historial-cortes'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('Matancillas');
        }
        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('matancillas.index'))
            ->assertSee(route('matancillas.corte.iniciar'), false)
            ->assertSee(route('matancillas.corte.finalizar'), false);

        // Exportar Excel aparece solo con corte activo, igual que en los demás perfiles de zona.
        $this->postJson(route('matancillas.corte.iniciar'))->assertOk();
        $this->get(route('matancillas.index'))->assertSee(route('matancillas.corte.exportar'), false);
    }

    public function test_admin_y_pagos_ven_la_tarjeta_de_matancillas(): void
    {
        foreach (['admin' => 'admin.index', 'pagos' => 'pagos.index'] as $rol => $dashboard) {
            $this->actingAs(User::factory()->create(['role' => $rol]));
            $this->get(route($dashboard))->assertOk()
                ->assertSeeInOrder(['Pagos de Rosalito', 'Pagos de Perfil Chivato', 'Pagos de Pozo Hondo', 'Pagos de Matancillas'])
                ->assertSee(route('pagos.matancillas.history'), false);
        }
    }

    public function test_admin_abre_historial_y_cortes_de_matancillas_y_su_caja_no_suma_cobros_de_matancillas(): void
    {
        $cobrador = User::factory()->create(['role' => 'matancillas']);
        $corte = CorteCaja::create([
            'user_id' => $cobrador->id, 'zona' => 'matancillas', 'fecha_inicio' => now(), 'estado' => 'cerrado', 'fecha_fin' => now(),
        ]);
        Factura::forceCreate([
            'reference_number' => 501, 'numero_servicio' => '8500', 'periodo' => '2026-11',
            'total' => 350, 'payload' => ['nombre' => 'Cliente matancillas', 'recargo' => 'si'],
            'created_by' => $cobrador->id, 'corte_caja_id' => $corte->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('pagos.matancillas.history'))->assertOk()
            ->assertSee('Matancillas')
            ->assertSee(route('pagos.matancillas.cortes'), false)
            ->assertSee('8500');
        $this->get(route('pagos.matancillas.cortes'))->assertOk()->assertSee('Matancillas');
        $this->get(route('admin.pagos.cortes.detalle-ticket', $corte->id))->assertOk()->assertSee('Matancillas');

        // La caja de oficina no debe contar lo que cobró el punto Matancillas.
        $this->getJson(route('admin.dashboard.corte'))->assertOk()
            ->assertJsonCount(0, 'ventas');
    }

    public function test_resumen_mensual_incluye_cortes_cerrados_de_matancillas_y_no_los_activos(): void
    {
        $cobrador = User::factory()->create(['role' => 'matancillas']);
        $cerrado = CorteCaja::create([
            'user_id' => $cobrador->id, 'zona' => 'matancillas', 'estado' => 'cerrado',
            'fecha_inicio' => Carbon::parse('2026-11-02 09:00'), 'fecha_fin' => Carbon::parse('2026-11-08 18:00'),
        ]);
        $activo = CorteCaja::create([
            'user_id' => $cobrador->id, 'zona' => 'matancillas', 'estado' => 'activo',
            'fecha_inicio' => Carbon::parse('2026-11-09 09:00'),
        ]);
        // $350 con recargo: al resumen entran 350 - 50 (reconexión) - 10 (comisión) = 290.
        Factura::forceCreate([
            'reference_number' => 701, 'numero_servicio' => '8701', 'periodo' => '2026-11', 'total' => 350,
            'payload' => ['nombre' => 'Cliente corte cerrado', 'recargo' => 'si'],
            'created_by' => $cobrador->id, 'corte_caja_id' => $cerrado->id,
        ]);
        Factura::forceCreate([
            'reference_number' => 702, 'numero_servicio' => '8702', 'periodo' => '2026-11', 'total' => 300,
            'payload' => ['nombre' => 'Cliente corte activo', 'recargo' => 'no'],
            'created_by' => $cobrador->id, 'corte_caja_id' => $activo->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $csv = $this->get(route('admin.dashboard.export', ['format' => 'csv', 'period' => 'month', 'month' => '2026-11']))
            ->assertOk()->streamedContent();

        $this->assertStringContainsString('MATANCILLAS', $csv);
        $this->assertStringContainsString('Cliente corte cerrado', $csv);
        $this->assertStringContainsString('290.00', $csv);
        $this->assertStringNotContainsString('Cliente corte activo', $csv);
    }

    public function test_perfiles_no_pueden_entrar_al_otro(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pozo_hondo']));
        $this->get(route('matancillas.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'matancillas']));
        $this->get(route('pozo_hondo.index'))->assertForbidden();
    }

    public function test_no_cobra_sin_corte_activo(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'matancillas']));
        $this->cliente();

        $this->postJson(route('matancillas.recibos.facturas.store'), $this->pagoConRecargo())
            ->assertStatus(422);
        $this->assertSame(0, Factura::count());
    }

    public function test_cobra_cliente_registrado_y_el_corte_separa_comision_sin_recargo(): void
    {
        $cajero = User::factory()->create(['role' => 'matancillas']);
        $this->actingAs($cajero);
        $usuario = $this->cliente();

        $this->getJson(route('matancillas.recibos.lookup', ['numero' => '8500']))
            ->assertOk()->assertJsonPath('data.nombre_cliente', 'Cliente matancillas');

        $this->postJson(route('matancillas.corte.iniciar'))->assertOk();
        $corte = CorteCaja::where('zona', 'matancillas')->where('user_id', $cajero->id)->firstOrFail();

        $id = $this->postJson(route('matancillas.recibos.facturas.store'), $this->pagoConRecargo())
            ->assertOk()->assertJsonPath('ok', true)->json('id');

        // El pago queda en la tabla general: admin lo ve y el cliente pasa a Pagado.
        $factura = Factura::findOrFail($id);
        $this->assertEquals($corte->id, $factura->corte_caja_id);
        $this->assertSame(350.0, (float) $factura->total);
        $this->assertSame(1, $usuario->refresh()->estatus_servicio_id);

        // Un pago de otro perfil no se mezcla en el corte de matancillas.
        $otro = User::factory()->create(['role' => 'pozo_hondo']);
        $corteOtro = CorteCaja::create([
            'user_id' => $otro->id, 'zona' => 'pozo_hondo', 'fecha_inicio' => now(), 'estado' => 'activo',
        ]);
        Factura::forceCreate([
            'reference_number' => 999, 'numero_servicio' => '8500', 'periodo' => '2026-10',
            'total' => 300, 'payload' => [], 'created_by' => $otro->id, 'corte_caja_id' => $corteOtro->id,
        ]);

        $this->getJson(route('matancillas.corte.activo'))->assertOk()
            ->assertJsonPath('corte.total_pagos', 1)
            ->assertJsonPath('corte.total_recaudado', 300);

        $this->get(route('matancillas.corte'))->assertOk()
            ->assertViewHas('totalComisionRecibo', 10)
            ->assertViewHas('pagos', fn ($pagos) => $pagos->count() === 1 && (float) $pagos->first()['total'] === 300.0);

        $excel = $this->get(route('matancillas.corte.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Reporte de Corte de Caja - Matancillas', $excel);
        $this->assertStringContainsString('290.00', $excel);

        $this->get(route('matancillas.historial'))->assertOk()
            ->assertViewHas('pagos', fn ($pagos) => $pagos->count() === 1);

        $this->postJson(route('matancillas.corte.finalizar'))->assertOk()
            ->assertJsonPath('corte.total_recaudado', 300)
            ->assertJsonPath('corte.total_pagos', 1);

        $this->get(route('matancillas.historial-cortes'))->assertOk()
            ->assertViewHas('cortes', fn ($cortes) => $cortes->count() === 1);
        $this->getJson(route('matancillas.corte.detalle', $corte->id))->assertOk()
            ->assertJsonPath('total_caja', 300)
            ->assertJsonPath('total_comision_recibo', 10);

        $this->postJson(route('matancillas.corte.reanudar'))->assertOk()
            ->assertJsonPath('corte.id', $corte->id);
    }

    /** Un cobro se ve como pagado en todas las zonas, pero solo entra al corte de la zona que cobró. */
    public function test_lo_cobrado_en_matancillas_se_ve_pagado_en_todas_y_solo_entra_a_su_corte(): void
    {
        $zonas = ['rosalito', 'pozo_hondo', 'chivato', 'mesas', 'matancillas'];
        $cajeros = [];
        foreach ($zonas as $zona) {
            $cajeros[$zona] = User::factory()->create(['role' => $zona]);
            $this->actingAs($cajeros[$zona])->postJson(route("$zona.corte.iniciar"))->assertOk();
        }
        $this->cliente();

        $this->actingAs($cajeros['matancillas'])
            ->postJson(route('matancillas.recibos.facturas.store'), $this->pagoConRecargo())
            ->assertOk()->assertJsonPath('ok', true);

        foreach ($zonas as $zona) {
            $esperados = $zona === 'matancillas' ? 1 : 0;
            $this->actingAs($cajeros[$zona]);
            $this->getJson(route("$zona.recibos.lookup", ['numero' => '8500']))->assertOk()
                ->assertJsonPath('data.estatus', 'Pagado');
            $this->getJson(route("$zona.corte.activo"))->assertOk()->assertJsonPath('corte.total_pagos', $esperados);
            $this->get(route("$zona.corte"))->assertOk()
                ->assertViewHas('pagos', fn ($pagos) => $pagos->count() === $esperados);
            $this->get(route("$zona.historial"))->assertOk()
                ->assertViewHas('pagos', fn ($pagos) => $pagos->count() === $esperados);
        }
    }

    public function test_lo_cobrado_en_otra_zona_no_entra_al_corte_de_matancillas(): void
    {
        $mesas = User::factory()->create(['role' => 'mesas']);
        $matancillas = User::factory()->create(['role' => 'matancillas']);
        $this->actingAs($matancillas)->postJson(route('matancillas.corte.iniciar'))->assertOk();
        $this->actingAs($mesas)->postJson(route('mesas.corte.iniciar'))->assertOk();
        $this->cliente();
        $id = $this->postJson(route('mesas.recibos.facturas.store'), $this->pagoConRecargo())->assertOk()->json('id');

        $this->actingAs($matancillas);
        $this->getJson(route('matancillas.corte.activo'))->assertOk()->assertJsonPath('corte.total_pagos', 0);
        // Tampoco puede eliminar un pago de otra zona, ni entrar a su perfil.
        $this->delete(route('matancillas.pagos.eliminar', $id));
        $this->assertNotSoftDeleted('facturas', ['id' => $id]);
        $this->get(route('mesas.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('pagos.matancillas.history'))->assertOk()->assertDontSee('8500');
        $this->get(route('pagos.mesas.history'))->assertOk()->assertSee('8500');
    }

    public function test_admin_puede_crear_un_usuario_con_rol_matancillas(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.usuarios.index'))->assertOk()
            ->assertSee('<option value="mesas">Mesas</option>', false)
            ->assertSee('<option value="matancillas">Matancillas</option>', false);
    }
}
