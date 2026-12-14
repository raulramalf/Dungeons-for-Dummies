<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\CarpetaEnemigo;
use App\Models\Enemigo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HerramientasDmTest extends TestCase
{
    use RefreshDatabase;

    private function enemigo(Usuario $u, array $extra = []): Enemigo
    {
        return Enemigo::create($extra + [
            'usuario_id' => $u->id, 'nombre' => 'Zombi', 'tipo' => 'No muerto', 'tamaño' => 'Mediano',
            'clase_de_desafio' => 0.25, 'puntos_de_experiencia' => 50, 'clase_de_armadura' => 8, 'puntos_de_golpe' => '22 (3d8 + 9)',
            'velocidad' => '6 m', 'fuerza' => 13, 'destreza' => 6, 'constitucion' => 16, 'inteligencia' => 3, 'sabiduria' => 6, 'carisma' => 5,
        ]);
    }

    private function campana(Usuario $dm): Campana
    {
        return Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Barovia', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
    }

    public function test_duplicar_numera_y_solo_sobre_enemigos_propios(): void
    {
        $dm = Usuario::factory()->create();
        $zombi = $this->enemigo($dm);

        $this->actingAs($dm)->post("/enemigos/{$zombi->id}/duplicar")->assertRedirect();
        $this->actingAs($dm)->post("/enemigos/{$zombi->id}/duplicar")->assertRedirect();
        $this->assertSame(['Zombi', 'Zombi 2', 'Zombi 3'], Enemigo::orderBy('id')->pluck('nombre')->all());

        $this->actingAs(Usuario::factory()->create())->post("/enemigos/{$zombi->id}/duplicar")->assertNotFound();
    }

    public function test_mover_varios_rechaza_enemigos_ajenos(): void
    {
        $dm = Usuario::factory()->create();
        $mio = $this->enemigo($dm);
        $ajeno = $this->enemigo(Usuario::factory()->create());
        $carpeta = CarpetaEnemigo::create(['usuario_id' => $dm->id, 'nombre' => 'Cripta']);

        $this->actingAs($dm)->patch('/enemigos/mover', ['ids' => [$mio->id, $ajeno->id], 'carpeta_id' => $carpeta->id])->assertSessionHasErrors('ids.1');
        $this->assertNull($mio->fresh()->carpeta_id);

        $this->actingAs($dm)->patchJson('/enemigos/mover', ['ids' => [$mio->id], 'carpeta_id' => $carpeta->id])->assertOk();
        $this->assertSame($carpeta->id, $mio->fresh()->carpeta_id);
    }

    public function test_anadir_carpeta_a_campana_propia(): void
    {
        $dm = Usuario::factory()->create();
        $carpeta = CarpetaEnemigo::create(['usuario_id' => $dm->id, 'nombre' => 'Cripta']);
        $this->enemigo($dm, ['carpeta_id' => $carpeta->id]);
        $this->enemigo($dm, ['carpeta_id' => $carpeta->id, 'nombre' => 'Gul']);
        $campana = $this->campana($dm);
        $ajena = $this->campana(Usuario::factory()->create());

        $datos = ['carpeta_id' => $carpeta->id, 'campana_id' => $campana->id];
        $this->actingAs($dm)->post('/enemigos/carpetas/anadir-a-campana', $datos)->assertRedirect();
        $this->actingAs($dm)->post('/enemigos/carpetas/anadir-a-campana', $datos)->assertRedirect();
        $this->assertSame(2, $campana->enemigos()->count());

        $this->actingAs($dm)->post('/enemigos/carpetas/anadir-a-campana', ['campana_id' => $ajena->id] + $datos)->assertNotFound();
        $this->actingAs($dm)->get("/campanyas/{$campana->id}")->assertOk()->assertSee('Cripta');
    }

    public function test_combate_y_bestiario_cargan_con_plantillas(): void
    {
        $dm = Usuario::factory()->create();
        $this->enemigo($dm);

        $this->actingAs($dm)->get('/combate')->assertOk()->assertSee('"pg":22', false)->assertSee('"mod":-2', false);
        $this->actingAs($dm)->get('/enemigos')->assertOk()->assertSee('Goblin');
    }
}
