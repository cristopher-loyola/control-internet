<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarRoleColorTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_colors_configuration_has_required_roles_and_non_empty_values(): void
    {
        $colors = config('role_colors.navbar');

        $this->assertIsArray($colors);
        foreach (['admin', 'tecnico', 'pagos', 'contrataciones', 'rosalito', 'pozo_hondo', 'chivato'] as $k) {
            $this->assertArrayHasKey($k, $colors);
            $this->assertIsString($colors[$k]);
            $this->assertNotSame('', trim($colors[$k]));
        }
    }

    public function test_admin_navbar_uses_admin_color(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get('/admin');

        $response->assertSee(config('role_colors.navbar.admin'), false);
    }

    public function test_tecnico_navbar_uses_tecnico_color(): void
    {
        $user = User::factory()->create(['role' => 'tecnico']);

        $response = $this->actingAs($user)->get('/tecnico');

        $response->assertSee(config('role_colors.navbar.tecnico'), false);
    }

    public function test_pagos_navbar_uses_pagos_color(): void
    {
        $user = User::factory()->create(['role' => 'pagos']);

        $response = $this->actingAs($user)->get('/pagos');

        $response->assertSee(config('role_colors.navbar.pagos'), false);
    }

    /**
     * Contrataciones ya no usa la barra superior de color: tiene su propio menú lateral
     * (componente app-contrataciones-layout), en Inicio, Clientes y Perfil.
     */
    public function test_contrataciones_usa_su_menu_lateral(): void
    {
        $user = User::factory()->create(['role' => 'contrataciones']);

        foreach (['/contrataciones/clientes', '/profile'] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('id="sidebar-contrataciones"', false)
                ->assertDontSee(config('role_colors.navbar.contrataciones'), false)
                ->assertDontSee('>Dashboard<', false)
                // Botón para plegar / desplegar el menú
                ->assertSee('aria-controls="sidebar-contrataciones"', false)
                ->assertSee('Ocultar menú');
        }

        // Perfil con su propio acomodo para celular (solo Contrataciones)
        $this->actingAs($user)->get('/profile')
            ->assertSee('id="contr-perfil"', false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/profile')
            ->assertOk()
            ->assertDontSee('id="contr-perfil"', false);

        // Marca la sección activa
        $this->actingAs($user)->get('/contrataciones/clientes')
            ->assertSeeInOrder(['aria-current="page"', 'class="cs-item is-active"', 'Clientes'], false);
    }
}
