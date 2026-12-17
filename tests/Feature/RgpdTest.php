<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Raza;
use App\Models\Personaje;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** L-01…L-04: páginas legales, consentimiento, supresión real y portabilidad. */
class RgpdTest extends TestCase
{
    use RefreshDatabase;

    private function pj(Usuario $u, array $extra = []): Personaje
    {
        return Personaje::create($extra + [
            'usuario_id' => $u->id, 'nombre' => 'Pj', 'nivel' => 1,
            'raza_id' => (Raza::first() ?? Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']))->id,
            'clase_id' => (Clase::first() ?? Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]))->id,
        ]);
    }

    public function test_las_paginas_legales_son_publicas_y_marcan_lo_que_falta(): void
    {
        foreach (['/aviso-legal', '/privacidad', '/cookies'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
        $this->get('/aviso-legal')->assertSee('[COMPLETAR: nombre del titular]')->assertDontSee('NIF/NIE');
        config(['legal.nif' => '00000000T']);
        $this->get('/aviso-legal')->assertSee('NIF/NIE: 00000000T');
        config(['legal.titular' => 'Persona Titular']);
        $this->get('/aviso-legal')->assertSee('Persona Titular')->assertDontSee('[COMPLETAR: nombre del titular]');
        $this->get('/login')->assertSee(route('legal.privacidad'));
    }

    public function test_el_registro_exige_consentimiento_y_edad_y_guarda_la_version(): void
    {
        $datos = ['nombre' => 'Ana', 'email' => 'ana@ejemplo.com', 'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123'];

        $this->post('/register', $datos)->assertSessionHasErrors(['acepto_privacidad', 'edad_minima']);
        $this->assertGuest();

        $this->post('/register', $datos + ['acepto_privacidad' => '1', 'edad_minima' => '1'])->assertRedirect('/');
        $usuario = Usuario::where('email', 'ana@ejemplo.com')->first();
        $this->assertSame(config('legal.version_privacidad'), $usuario->privacidad_version);
        $this->assertNotNull($usuario->privacidad_aceptada_at);
    }

    public function test_borrar_la_cuenta_suprime_datos_tokens_y_archivos(): void
    {
        Storage::fake('public');
        $usuario = Usuario::factory()->create(['password' => Hash::make('clave-larga-123')]);
        $otro = Usuario::factory()->create();

        $avatar = UploadedFile::fake()->image('a.jpg')->store('avatares', 'public');
        $usuario->forceFill(['avatar' => $avatar])->save();
        $fotoPj = UploadedFile::fake()->image('p.jpg')->store('personajes/1', 'public');
        $ajena = UploadedFile::fake()->image('o.jpg')->store('avatares', 'public');
        $otro->forceFill(['avatar' => $ajena])->save();

        $pj = $this->pj($usuario, ['imagenes_personaje' => json_encode([$fotoPj])]);
        $campana = Campana::create(['dungeon_master_id' => $usuario->id, 'nombre' => 'Mía', 'estado' => 'activa',
            'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
        $usuario->createToken('app');
        DB::table('password_reset_tokens')->insert(['email' => $usuario->email, 'token' => 'x', 'created_at' => now()]);

        $this->actingAs($usuario)->delete('/profile', ['password' => 'clave-larga-123'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertDatabaseMissing('usuarios', ['id' => $usuario->id]);
        $this->assertDatabaseMissing('personajes', ['id' => $pj->id]);
        $this->assertDatabaseMissing('campanas', ['id' => $campana->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $usuario->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $usuario->email]);
        Storage::disk('public')->assertMissing([$avatar, $fotoPj]);
        Storage::disk('public')->assertExists($ajena);
        $this->assertDatabaseHas('usuarios', ['id' => $otro->id]);
    }

    public function test_exportar_mis_datos_incluye_lo_propio_y_nada_secreto_ni_ajeno(): void
    {
        $usuario = Usuario::factory()->create();
        $otro = Usuario::factory()->create();
        $this->pj($usuario, ['nombre' => 'Mi Elfa']);
        $this->pj($otro, ['nombre' => 'Ajeno']);
        $usuario->createToken('app');

        $r = $this->actingAs($usuario)->get('/perfil/mis-datos')->assertOk();
        $this->assertStringContainsString('attachment;', $r->headers->get('Content-Disposition'));
        $json = $r->getContent();

        $this->assertStringContainsString('Mi Elfa', $json);
        $this->assertStringContainsString($usuario->email, $json);
        $this->assertStringNotContainsString('Ajeno', $json);
        $this->assertStringNotContainsString($otro->email, $json);
        $this->assertStringNotContainsString($usuario->password, $json);
        $this->assertStringNotContainsString('"token"', $json);
    }

    public function test_el_comando_purga_las_cuentas_borradas_a_medias(): void
    {
        $antigua = Usuario::factory()->create();
        $antigua->delete(); // como hacía el borrado antiguo (SoftDeletes)
        $activa = Usuario::factory()->create();

        $this->artisan('cuentas:purgar-borradas --simular')->assertSuccessful();
        $this->assertSoftDeleted($antigua);

        $this->artisan('cuentas:purgar-borradas')->assertSuccessful();
        $this->assertDatabaseMissing('usuarios', ['id' => $antigua->id]);
        $this->assertDatabaseHas('usuarios', ['id' => $activa->id]);
    }
}
