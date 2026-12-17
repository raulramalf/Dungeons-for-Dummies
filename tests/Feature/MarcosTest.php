<?php

namespace Tests\Feature;

use App\Models\Clase;
use App\Models\MarcoUsuario;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\TiradaLoteria;
use App\Models\Usuario;
use App\Support\Marcos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarcosTest extends TestCase
{
    use RefreshDatabase;

    private function personaje(Usuario $u): Personaje
    {
        return Personaje::create([
            'usuario_id' => $u->id, 'nombre' => 'Pj', 'nivel' => 1,
            'raza_id' => (Raza::first() ?? Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']))->id,
            'clase_id' => (Clase::first() ?? Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]))->id,
        ]);
    }

    private function dar(Usuario $u, string $marco): void
    {
        MarcoUsuario::create(['usuario_id' => $u->id, 'marco' => $marco]);
    }

    public function test_el_catalogo_tiene_120_marcos_y_los_ultrararos_son_animados(): void
    {
        $todos = Marcos::todos();
        $this->assertCount(120, $todos);
        foreach (['comun', 'raro', 'epico', 'legendario', 'ultrararo'] as $rareza) {
            foreach (['perfil', 'personaje'] as $tipo) {
                $lista = array_filter($todos, fn ($m) => $m['rareza'] === $rareza && $m['tipo'] === $tipo);
                $this->assertCount(12, $lista, "$rareza/$tipo");
            }
        }
        foreach ($todos as $m) {
            $this->assertFileExists(public_path($m['archivo']));
            if ($m['rareza'] === 'ultrararo') {
                $this->assertTrue($m['animado'], $m['id']);
            }
        }
    }

    public function test_cada_tirada_da_un_marco_de_su_rareza_y_lo_guarda(): void
    {
        $admin = Usuario::factory()->create(['rol' => 'admin']);
        $r = $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk();
        $marco = $r->json('marco');
        $this->assertNotNull($marco);
        $this->assertSame($r->json('rareza'), $marco['rareza']);
        $this->assertTrue($marco['nuevo']);
        $this->assertSame($marco['id'], TiradaLoteria::first()->marco);
        $this->assertDatabaseHas('marcos_usuario', ['usuario_id' => $admin->id, 'marco' => $marco['id'], 'veces' => 1]);
    }

    public function test_un_marco_repetido_suma_veces(): void
    {
        $admin = Usuario::factory()->create(['rol' => 'admin']);
        $this->dar($admin, 'comun-perfil-01');
        for ($i = 0; $i < 25; $i++) {
            $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk();
        }
        $this->assertSame(26, (int) MarcoUsuario::where('usuario_id', $admin->id)->sum('veces'));
        $pagina = $this->actingAs($admin)->get('/admin/loteria')->assertOk()->assertSee('Tu colección')->assertDontSee('<?php', false);
        $this->assertSame(3, substr_count($pagina->getContent(), 'data-rodillo>'));
    }

    public function test_poner_y_quitar_el_marco_del_perfil(): void
    {
        $u = Usuario::factory()->create();
        $this->dar($u, 'raro-perfil-02');

        $this->actingAs($u)->post('/perfil/marco', ['marco' => 'raro-perfil-02'])->assertRedirect();
        $this->assertSame('raro-perfil-02', $u->fresh()->marco_perfil);
        $this->actingAs($u)->get('/perfil')->assertOk()->assertSee('images/marcos/raro/perfil-02.svg', false);

        $this->actingAs($u)->post('/perfil/marco', ['marco' => ''])->assertRedirect();
        $this->assertNull($u->fresh()->marco_perfil);
    }

    public function test_no_se_puede_poner_un_marco_que_no_tienes_o_de_otro_tipo(): void
    {
        $u = Usuario::factory()->create();
        $this->dar($u, 'raro-personaje-02');

        $this->actingAs($u)->post('/perfil/marco', ['marco' => 'ultrararo-perfil-01'])->assertSessionHasErrors('marco');
        $this->actingAs($u)->post('/perfil/marco', ['marco' => 'raro-personaje-02'])->assertSessionHasErrors('marco');
        $this->actingAs($u)->post('/perfil/marco', ['marco' => 'no-existe'])->assertSessionHasErrors('marco');
        $this->assertNull($u->fresh()->marco_perfil);
    }

    public function test_marco_de_personaje_solo_para_su_dueno(): void
    {
        $u = Usuario::factory()->create();
        $otro = Usuario::factory()->create();
        $pj = $this->personaje($u);
        $this->dar($u, 'epico-personaje-03');
        $this->dar($otro, 'epico-personaje-03');

        $this->actingAs($otro)->post("/personajes/{$pj->id}/marco", ['marco' => 'epico-personaje-03'])->assertForbidden();
        $this->assertNull($pj->fresh()->marco);

        $this->actingAs($u)->post("/personajes/{$pj->id}/marco", ['marco' => 'epico-personaje-03'])->assertRedirect();
        $this->assertSame('epico-personaje-03', $pj->fresh()->marco);
        $this->actingAs($u)->get("/personajes/{$pj->id}")->assertOk()->assertSee('images/marcos/epico/personaje-03.svg', false);
        $this->actingAs($u)->get("/personajes/{$pj->id}/editar")->assertOk()->assertSee('Marco del personaje');
    }

    public function test_sin_marcos_no_sale_el_selector(): void
    {
        $u = Usuario::factory()->create();
        $this->actingAs($u)->get('/perfil')->assertOk()->assertDontSee('Marco de tu foto');
    }

    public function test_sin_la_migracion_de_marcos_las_paginas_no_fallan(): void
    {
        Schema::drop('marcos_usuario');
        Marcos::reiniciar();
        $u = Usuario::factory()->create(['rol' => 'admin']);
        $pj = $this->personaje($u);

        $this->actingAs($u)->get('/perfil')->assertOk();
        $this->actingAs($u)->get("/personajes/{$pj->id}/editar")->assertOk();
        $this->actingAs($u)->get('/admin/loteria')->assertOk();
        $this->actingAs($u)->postJson('/admin/loteria/tirar')->assertOk()->assertJsonPath('marco', null);
    }
}
