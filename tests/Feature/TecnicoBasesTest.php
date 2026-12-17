<?php

namespace Tests\Feature;

use App\Models\Base;
use App\Models\BaseEquipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Soporte Técnico → Estaciones (en el código, "bases"): inventario de equipos, cada uno con foto, ficha y link de compra.
 */
class TecnicoBasesTest extends TestCase
{
    use RefreshDatabase;

    private function tecnico(): User
    {
        return User::factory()->create(['role' => 'tecnico']);
    }

    public function test_bases_aparece_en_el_menu_y_empieza_vacia(): void
    {
        $this->actingAs($this->tecnico())
            ->get(route('tecnico.bases.index'))
            ->assertOk()
            ->assertSeeInOrder([route('tecnico.contratos.index'), route('tecnico.bases.index'), route('tecnico.cortes.index')], false)
            ->assertSee('aria-current="page"', false)
            // En pantalla se llaman "Estaciones" (en el código y la BD, "bases")
            ->assertSee('/tecnico/estaciones', false)
            ->assertSeeInOrder(['<span class="sb-label">Estaciones</span>', '<h1 class="bs-titulo">Estaciones</h1>'], false)
            ->assertSee('Aún no hay estaciones.')
            ->assertSee('Agregar estación')
            ->assertDontSee('Bases')
            ->assertDontSee('Agregar base');
    }

    public function test_solo_soporte_tecnico_entra_a_bases(): void
    {
        $base = Base::create(['nombre' => 'Cerro']);

        $this->actingAs(User::factory()->create(['role' => 'contrataciones']))
            ->get(route('tecnico.bases.show', $base))
            ->assertStatus(403);

        $this->get(route('tecnico.bases.index'))->assertStatus(403);
    }

    public function test_ubicacion_y_notas_estan_ocultas_y_lo_guardado_no_se_toca(): void
    {
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.index'))
            ->assertSee('placeholder="Ej. Saverio"', false)
            ->assertDontSee('Cerro del Gallo')
            ->assertDontSee('name="coordenadas"', false)
            ->assertDontSee('name="notas"', false);

        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.store'), ['nombre' => '  Saverio ', 'coordenadas' => 'no se lee', 'notas' => 'tampoco'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tecnico.bases.show', Base::first()));

        $base = Base::first();
        $this->assertSame(['Saverio', null, null], [$base->nombre, $base->coordenadas, $base->notas]);

        // Una base con ubicación y notas de antes: no se muestran y cambiar el nombre no las borra
        $base->forceFill(['coordenadas' => '21.298194,-100.526667', 'notas' => 'Llave con Juan'])->save();
        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.show', $base))
            ->assertSee('Cambiar nombre')
            ->assertDontSee('Editar datos')
            ->assertDontSee('Ver ubicación en el mapa')
            ->assertDontSee('Llave con Juan');

        $this->actingAs($tecnico)
            ->from(route('tecnico.bases.index'))
            ->post(route('tecnico.bases.store'), ['nombre' => 'Saverio'])
            ->assertSessionHasErrorsIn('base', ['nombre']);

        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.update', $base), ['nombre' => 'Saverio Norte'])
            ->assertSessionHasNoErrors();
        $base->refresh();
        $this->assertSame(['Saverio Norte', '21.298194,-100.526667', 'Llave con Juan'], [$base->nombre, $base->coordenadas, $base->notas]);
        $this->assertSame(1, Base::count());
    }

    public function test_si_se_vuelven_a_pedir_ubicacion_y_notas_funcionan(): void
    {
        config(['bases.ubicacion_y_notas' => true]);
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.index'))
            ->assertSee('name="coordenadas"', false)
            ->assertSee('name="notas"', false);

        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.store'), ['nombre' => 'Saverio', 'coordenadas' => '21.2981944 ,  -100.5266667', 'notas' => 'Llave con Juan'])
            ->assertSessionHasNoErrors();

        $base = Base::first();
        $this->assertSame(['21.298194,-100.526667', 'Llave con Juan'], [$base->coordenadas, $base->notas]);

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.show', $base))
            ->assertSee('Editar datos')
            ->assertSee('Ver ubicación en el mapa')
            ->assertSee('Llave con Juan');

        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.store'), ['nombre' => 'Otra', 'coordenadas' => 'por el cerro'])
            ->assertSessionHasErrorsIn('base', ['coordenadas']);

        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.update', $base), ['nombre' => 'Saverio', 'coordenadas' => '', 'notas' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame([null, null], [$base->refresh()->coordenadas, $base->notas]);
    }

    public function test_equipos_se_agregan_editan_y_quitan_y_se_resumen_por_tipo(): void
    {
        $tecnico = $this->tecnico();
        $base = Base::create(['nombre' => 'Cerro']);

        foreach ([
            ['tipo' => 'antena', 'descripcion' => 'LiteBeam 5AC', 'cantidad' => 3, 'notas' => 'Sector norte'],
            ['tipo' => 'panel', 'descripcion' => '450 W', 'cantidad' => 4],
            ['tipo' => 'bateria', 'descripcion' => '', 'cantidad' => 1],
        ] as $equipo) {
            $this->actingAs($tecnico)
                ->post(route('tecnico.bases.equipos.store', $base), $equipo)
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('tecnico.bases.show', $base) . '#equipos');
        }

        $this->assertSame('3 antenas · 4 paneles solares · 1 batería', $base->load('equipos')->resumenEquipos());

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.show', $base))
            ->assertOk()
            ->assertSeeInOrder(['Antenas', 'LiteBeam 5AC', 'Sector norte', '3 pzas', 'Paneles solares', '450 W', 'Baterías', 'Sin marca ni modelo'])
            // El formulario de equipos va sin textos de ejemplo
            ->assertDontSee('x-bind:placeholder', false)
            ->assertDontSee('IP, sector, capacidad')
            ->assertDontSee('Ej. Ubiquiti')
            ->assertDontSee('Controladores');

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.index'))
            ->assertSee('3 antenas · 4 paneles solares · 1 batería');

        $antena = $base->equipos()->where('tipo', 'antena')->first();
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $antena]), ['tipo' => 'antena', 'descripcion' => 'LiteBeam 5AC Gen2', 'cantidad' => 2])
            ->assertSessionHasNoErrors();
        $this->assertSame(['LiteBeam 5AC Gen2', 2, null], [$antena->refresh()->descripcion, $antena->cantidad, $antena->notas]);

        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.equipos.store', $base), ['tipo' => 'router', 'cantidad' => 0])
            ->assertSessionHasErrorsIn('equipo', ['tipo', 'cantidad']);

        // Un equipo de otra base no se toca desde esta
        $otra = Base::create(['nombre' => 'Otra']);
        $this->actingAs($tecnico)
            ->delete(route('tecnico.bases.equipos.destroy', [$otra, $antena]))
            ->assertNotFound();

        $this->actingAs($tecnico)
            ->delete(route('tecnico.bases.equipos.destroy', [$base, $antena]))
            ->assertRedirect(route('tecnico.bases.show', $base) . '#equipos');
        $this->assertSame(2, $base->equipos()->count());
    }

    public function test_cada_equipo_puede_llevar_ficha_tecnica_y_link_de_compra(): void
    {
        Storage::fake('local');
        $tecnico = $this->tecnico();
        $base = Base::create(['nombre' => 'Saverio']);

        // Link sin https:// también vale; la ficha se guarda privada en la carpeta de la estación
        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.equipos.store', $base), [
                'tipo' => 'inversor', 'descripcion' => '1000 W', 'cantidad' => 1,
                'enlace_compra' => 'www.mercadolibre.com.mx/inversor-1000w',
                'ficha' => UploadedFile::fake()->create('Ficha inversor.pdf', 300, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $equipo = $base->equipos()->first();
        $this->assertSame('https://www.mercadolibre.com.mx/inversor-1000w', $equipo->enlace_compra);
        $this->assertSame('Ficha inversor.pdf', $equipo->ficha_nombre);
        $this->assertStringStartsWith('bases/' . $base->id . '/fichas/', $equipo->ficha_ruta);
        Storage::disk('local')->assertExists($equipo->ficha_ruta);

        $urlFicha = route('tecnico.bases.equipos.ficha', [$base, $equipo]);
        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.show', $base))
            // Agregar y editar se hacen en un modal; en la página solo queda el botón
            ->assertSee('<dialog class="bs-modal" x-ref="modalEquipo"', false)
            ->assertSee('x-on:click="nuevoEquipo()">Agregar equipo</button>', false)
            ->assertSee('enctype="multipart/form-data" class="bs-form-equipo"', false)
            ->assertSee('name="ficha"', false)
            ->assertSee('name="enlace_compra"', false)
            ->assertSee('href="' . $urlFicha . '"', false)
            ->assertSee('href="https://www.mercadolibre.com.mx/inversor-1000w" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('Dónde se compró · mercadolibre.com.mx');

        $this->actingAs($tecnico)->get($urlFicha)
            ->assertOk()
            ->assertHeader('content-disposition', 'inline; filename="Ficha inversor.pdf"');

        // Editar sin subir otra: la ficha se queda
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'inversor', 'cantidad' => 2, 'enlace_compra' => ''])
            ->assertSessionHasNoErrors();
        $anterior = $equipo->ficha_ruta;
        $equipo->refresh();
        $this->assertSame([2, null, $anterior], [$equipo->cantidad, $equipo->enlace_compra, $equipo->ficha_ruta]);

        // Subir otra la reemplaza (la anterior se borra)
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'inversor', 'cantidad' => 2, 'ficha' => UploadedFile::fake()->image('ficha.png')])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($anterior);
        $this->assertSame('ficha.png', $equipo->refresh()->ficha_nombre);
        Storage::disk('local')->assertExists($equipo->ficha_ruta);

        // "Quitarla"
        $actual = $equipo->ficha_ruta;
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'inversor', 'cantidad' => 2, 'quitar_ficha' => '1'])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($actual);
        $this->assertSame([null, null], [$equipo->refresh()->ficha_ruta, $equipo->ficha_nombre]);
        $this->actingAs($tecnico)->get($urlFicha)->assertNotFound();

        // Link que no es página y archivo que no es ficha
        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.equipos.store', $base), [
                'tipo' => 'antena', 'cantidad' => 1, 'enlace_compra' => 'javascript:alert(1)',
                'ficha' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrorsIn('equipo', ['enlace_compra', 'ficha']);

        // Quitar el equipo borra su ficha
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'inversor', 'cantidad' => 2, 'ficha' => UploadedFile::fake()->create('f.pdf', 10, 'application/pdf')]);
        $ruta = $equipo->refresh()->ficha_ruta;
        $this->actingAs($tecnico)->delete(route('tecnico.bases.equipos.destroy', [$base, $equipo]));
        Storage::disk('local')->assertMissing($ruta);
        $this->assertSame(0, $base->equipos()->count());
    }

    public function test_cada_equipo_lleva_su_foto_y_ya_no_hay_apartado_de_fotos(): void
    {
        Storage::fake('local');
        $tecnico = $this->tecnico();
        $base = Base::create(['nombre' => 'Cerro']);

        $this->actingAs($tecnico)
            ->get(route('tecnico.bases.show', $base))
            ->assertSee('name="foto" accept="image/*"', false)
            ->assertDontSee('id="fotos"', false)
            ->assertDontSee('Subir fotos');

        $this->actingAs($tecnico)
            ->post(route('tecnico.bases.equipos.store', $base), ['tipo' => 'panel', 'descripcion' => '450 W', 'cantidad' => 4, 'foto' => UploadedFile::fake()->image('panel.jpg', 800, 600)])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('aviso_base', 'Equipo agregado.');
        $equipo = $base->equipos()->first();
        $this->assertStringStartsWith('bases/' . $base->id . '/fotos/', $equipo->foto_ruta);
        Storage::disk('local')->assertExists($equipo->foto_ruta);

        // En la lista: miniatura que abre la foto; un equipo sin foto no muestra nada en su lugar
        $base->equipos()->create(['tipo' => 'bateria', 'cantidad' => 2]);
        $url = route('tecnico.bases.equipos.foto', [$base, $equipo]);
        $respuesta = $this->actingAs($tecnico)
            ->withSession(['aviso_base' => 'Equipo agregado.'])
            ->get(route('tecnico.bases.show', $base))
            ->assertSee('<div class="bs-aviso" role="status">Equipo agregado.</div>', false)
            ->assertSeeInOrder(['class="bs-equipo-foto"', 'src="' . $url . '?v=', '450 W', '4 pzas', 'class="bs-equipo sin-foto"', '2 pzas'], false);
        $this->assertSame(1, substr_count($respuesta->getContent(), 'class="bs-equipo-foto"'));
        $this->actingAs($tecnico)->get($url)->assertOk();

        // Solo imágenes
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'panel', 'cantidad' => 4, 'foto' => UploadedFile::fake()->create('lista.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrorsIn('equipo', ['foto']);

        // Otra foto reemplaza la anterior; "quitar_foto" la borra
        $vieja = $equipo->foto_ruta;
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'panel', 'cantidad' => 4, 'foto' => UploadedFile::fake()->image('nueva.png')])
            ->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($vieja);
        $nueva = $equipo->refresh()->foto_ruta;
        Storage::disk('local')->assertExists($nueva);

        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'panel', 'cantidad' => 4, 'quitar_foto' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertNull($equipo->refresh()->foto_ruta);
        Storage::disk('local')->assertMissing($nueva);
        $this->actingAs($tecnico)->get($url)->assertNotFound();

        // Quitar el equipo borra su foto; eliminar la estación borra sus equipos y la carpeta
        $this->actingAs($tecnico)
            ->put(route('tecnico.bases.equipos.update', [$base, $equipo]), ['tipo' => 'panel', 'cantidad' => 4, 'foto' => UploadedFile::fake()->image('otra.jpg')]);
        $ruta = $equipo->refresh()->foto_ruta;
        $this->actingAs($tecnico)->delete(route('tecnico.bases.equipos.destroy', [$base, $equipo]));
        Storage::disk('local')->assertMissing($ruta);

        $base->equipos()->create(['tipo' => 'antena', 'cantidad' => 1]);
        $this->actingAs($tecnico)
            ->delete(route('tecnico.bases.destroy', $base))
            ->assertRedirect(route('tecnico.bases.index'));
        $this->assertSame([0, 0], [Base::count(), BaseEquipo::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles('bases/' . $base->id));
    }
}
