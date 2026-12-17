<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\CarpetaCampana;
use App\Models\Enemigo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarpetasCampanaTest extends TestCase
{
    use RefreshDatabase;

    private function montar(): array
    {
        $dm = Usuario::factory()->create();
        $campana = Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Barovia', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
        $enemigo = Enemigo::create([
            'usuario_id' => $dm->id, 'nombre' => 'Zombi', 'tipo' => 'No muerto', 'tamaño' => 'Mediano',
            'clase_de_desafio' => 0.25, 'puntos_de_experiencia' => 50, 'clase_de_armadura' => 8, 'puntos_de_golpe' => '22',
            'velocidad' => '6 m', 'fuerza' => 13, 'destreza' => 6, 'constitucion' => 16, 'inteligencia' => 3, 'sabiduria' => 6, 'carisma' => 5,
        ]);
        $campana->enemigos()->attach($enemigo->id, ['visible_jugadores' => false]);

        return [$dm, $campana, $enemigo];
    }

    public function test_el_master_crea_ordena_mueve_y_borra_sin_perder_enemigos(): void
    {
        [$dm, $campana, $enemigo] = $this->montar();
        $this->actingAs($dm);

        $this->post("/campanyas/{$campana->id}/carpetas", ['nombre' => 'Sesión 1'])->assertRedirect();
        $this->post("/campanyas/{$campana->id}/carpetas", ['nombre' => 'Sesión 2'])->assertRedirect();
        [$uno, $dos] = $campana->carpetas()->get()->all();

        $this->patch("/campanyas/{$campana->id}/carpetas/{$dos->id}/orden", ['direccion' => 'subir']);
        $this->assertSame(['Sesión 2', 'Sesión 1'], $campana->carpetas()->pluck('nombre')->all());

        $this->patch("/campanyas/{$campana->id}/enemigos/{$enemigo->id}/carpeta", ['carpeta_campana_id' => $uno->id]);
        $this->assertSame($uno->id, (int) $campana->enemigos()->first()->pivot->carpeta_campana_id);
        $this->get("/campanyas/{$campana->id}")->assertOk()->assertSee('Sesión 1');

        $this->delete("/campanyas/{$campana->id}/carpetas/{$uno->id}")->assertRedirect();
        $this->assertNull($campana->enemigos()->first()->pivot->carpeta_campana_id);
    }

    public function test_otro_usuario_no_puede_tocarlas_ni_usar_una_de_otra_campana(): void
    {
        [$dm, $campana, $enemigo] = $this->montar();
        [$otro, $ajena] = $this->montar();
        $carpetaAjena = CarpetaCampana::create(['campana_id' => $ajena->id, 'nombre' => 'Suya']);

        $this->actingAs($otro)->post("/campanyas/{$campana->id}/carpetas", ['nombre' => 'X'])->assertNotFound();
        $this->actingAs($dm)->patch("/campanyas/{$campana->id}/enemigos/{$enemigo->id}/carpeta", ['carpeta_campana_id' => $carpetaAjena->id])->assertNotFound();
        $this->actingAs($dm)->post("/campanyas/{$campana->id}/enemigos", ['enemigo_id' => $enemigo->id, 'carpeta_campana_id' => $carpetaAjena->id])->assertSessionHasErrors('carpeta_campana_id');
    }

    public function test_los_jugadores_ven_las_carpetas_solo_con_enemigos_visibles(): void
    {
        [$dm, $campana, $enemigo] = $this->montar();
        $visible = CarpetaCampana::create(['campana_id' => $campana->id, 'nombre' => 'Capítulo uno']);
        CarpetaCampana::create(['campana_id' => $campana->id, 'nombre' => 'Secreto final']);
        $campana->enemigos()->updateExistingPivot($enemigo->id, ['visible_jugadores' => true, 'carpeta_campana_id' => $visible->id]);

        // Un jugador unido a la campaña (un extraño ya no puede verla: ver AutorizacionTest)
        $jugador = Usuario::factory()->create();
        $campana->usuarios()->attach($jugador->id, ['rol' => 'jugador']);

        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")
            ->assertOk()->assertSee('Capítulo uno')->assertSee('Zombi')->assertDontSee('Secreto final');
    }
}
