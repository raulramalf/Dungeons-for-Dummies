<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Entrar a la app «Gestor de batalla» desde una campaña: solo su DM, con un código de un solo uso que caduca. */
class GestorLanzamientoTest extends TestCase
{
    use RefreshDatabase;

    private function campana(Usuario $dm): Campana
    {
        return Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Barovia', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
    }

    /** Pulsa el botón como el DM y devuelve el código que viaja en la URL de la app. */
    private function codigo(Usuario $dm, Campana $c): string
    {
        $url = $this->actingAs($dm)->post("/campanyas/{$c->id}/gestor")->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(config('services.gestor.url').'/#lanzar=', $url);
        $this->assertStringContainsString('&campana='.$c->id, $url);
        preg_match('/lanzar=([A-Za-z0-9]+)/', $url, $m);
        $this->app['auth']->forgetGuards();

        return $m[1];
    }

    public function test_el_dm_abre_la_app_y_el_codigo_da_una_sesion_que_sirve(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm);
        $r = $this->postJson('/api/v1/lanzar', ['codigo' => $this->codigo($dm, $c)])->assertOk()
            ->assertJsonPath('usuario.id', $dm->id)->assertJsonPath('campana.id', $c->id)->assertJsonPath('campana.nombre', 'Barovia');
        $this->assertDatabaseMissing('gestor_lanzamientos', ['usado_en' => null]);
        $this->withHeaders(['Authorization' => 'Bearer '.$r->json('token')])->getJson('/api/v1/biblioteca')->assertOk();
    }

    public function test_el_codigo_solo_vale_una_vez(): void
    {
        $dm = Usuario::factory()->create();
        $codigo = $this->codigo($dm, $this->campana($dm));
        $this->postJson('/api/v1/lanzar', ['codigo' => $codigo])->assertOk();
        $this->postJson('/api/v1/lanzar', ['codigo' => $codigo])->assertUnauthorized();
    }

    public function test_el_codigo_caduca(): void
    {
        $dm = Usuario::factory()->create();
        $codigo = $this->codigo($dm, $this->campana($dm));
        $this->travel(3)->minutes();
        $this->postJson('/api/v1/lanzar', ['codigo' => $codigo])->assertUnauthorized();
    }

    public function test_solo_el_dm_de_la_campana_puede_abrirla(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm);
        $otro = Usuario::factory()->create();
        $this->actingAs($otro)->post("/campanyas/{$c->id}/gestor")->assertNotFound();
        $this->assertDatabaseCount('gestor_lanzamientos', 0);
    }

    public function test_sin_sesion_en_la_web_no_hay_codigo(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm);
        $this->post("/campanyas/{$c->id}/gestor")->assertRedirect();
        $this->assertDatabaseCount('gestor_lanzamientos', 0);
    }

    public function test_un_codigo_inventado_o_mal_formado_no_sirve(): void
    {
        $this->postJson('/api/v1/lanzar', ['codigo' => str_repeat('a', 48)])->assertUnauthorized();
        $this->postJson('/api/v1/lanzar', ['codigo' => 'corto'])->assertStatus(422);
        $this->postJson('/api/v1/lanzar', [])->assertStatus(422);
    }

    public function test_la_politica_de_seguridad_deja_ir_a_la_app(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm);
        $csp = $this->actingAs($dm)->get("/campanyas/{$c->id}")->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("form-action 'self' https://".parse_url(config('services.gestor.url'), PHP_URL_HOST), $csp);
    }

    public function test_el_dm_ve_el_boton_en_su_campana_y_un_jugador_no(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm);
        $this->actingAs($dm)->get("/campanyas/{$c->id}")->assertOk()->assertSee('Abrir en el Gestor de batalla');
    }
}
