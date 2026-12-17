<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El "correo" de la cuenta puede ser un usuario sin @ (ej. "tecnico"). */
class UsuarioSinArrobaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_perfil_acepta_un_correo_sin_arroba(): void
    {
        $usuario = User::factory()->create(['role' => 'tecnico']);

        $this->actingAs($usuario)
            ->patch('/profile', ['name' => 'Técnico', 'email' => 'tecnico'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('tecnico', $usuario->refresh()->email);
    }

    public function test_los_campos_de_correo_no_exigen_arroba_en_el_navegador(): void
    {
        // type="email" haría que el navegador pida la @ antes de enviar
        $tipoDelCorreo = function (string $html): string {
            $this->assertSame(1, preg_match('/<input\b[^>]*\bname="email"[^>]*>/s', $html, $campo));
            preg_match('/\btype="([^"]+)"/', $campo[0], $tipo);

            return $tipo[1];
        };

        $this->assertSame('text', $tipoDelCorreo($this->get('/login')->getContent()));

        $admin = User::factory()->create(['role' => 'admin']);
        $html = $this->actingAs($admin)->get(route('admin.usuarios.index'))->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('/<input\b[^>]*\bname="email"[^>]*\btype="text"/s', $html));
        $this->assertStringNotContainsString('type="email"', $html);
    }

    public function test_se_inicia_sesion_con_un_usuario_sin_arroba(): void
    {
        $usuario = User::factory()->create(['email' => 'tecnico']);

        $this->post('/login', ['email' => 'tecnico', 'password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_admin_crea_y_edita_usuarios_sin_arroba(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.usuarios.store'), [
                'name' => 'Técnico 2',
                'email' => 'tecnico2',
                'role' => 'tecnico',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->assertSessionHasNoErrors();

        $nuevo = User::where('email', 'tecnico2')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.usuarios.update', $nuevo), [
                'name' => 'Técnico 2',
                'email' => 'tecnico3',
                'role' => 'tecnico',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('tecnico3', $nuevo->refresh()->email);
    }
}
