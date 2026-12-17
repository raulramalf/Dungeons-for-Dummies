<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemaCampanaTest extends TestCase
{
    use RefreshDatabase;

    private function campana(Usuario $dm, ?string $tema): Campana
    {
        return Campana::create([
            'dungeon_master_id' => $dm->id, 'nombre' => 'Candlekeep', 'estado' => 'activa',
            'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo(), 'tema' => $tema,
        ]);
    }

    public function test_dentro_de_la_campana_manda_su_paleta_y_fuera_la_de_cada_persona(): void
    {
        config(['app.navidad' => 'off']);
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm, 'arcano');

        $this->actingAs($dm)->withCookie('tema', 'taberna')->get("/campanyas/{$c->id}")
            ->assertOk()->assertSee('data-theme="arcano"', false);

        $this->actingAs($dm)->withCookie('tema', 'taberna')->get('/campanyas')
            ->assertSee('data-theme="taberna"', false);
    }

    public function test_sin_paleta_de_campana_se_respeta_la_del_usuario(): void
    {
        config(['app.navidad' => 'off']);
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm, null);

        $this->actingAs($dm)->withCookie('tema', 'taberna')->get("/campanyas/{$c->id}")
            ->assertSee('data-theme="taberna"', false);
    }

    public function test_el_master_puede_cambiarla_y_se_valida_la_clave(): void
    {
        $dm = Usuario::factory()->create();
        $c = $this->campana($dm, null);
        $datos = ['nombre' => 'Candlekeep', 'nivel_inicial' => 1, 'estado' => 'activa'];

        $this->actingAs($dm)->patch("/campanyas/{$c->id}", $datos + ['tema' => 'pergamino'])->assertRedirect();
        $this->assertSame('pergamino', $c->fresh()->tema);

        $this->actingAs($dm)->patch("/campanyas/{$c->id}", $datos + ['tema' => 'inventado'])->assertSessionHasErrors('tema');
        $this->actingAs($dm)->patch("/campanyas/{$c->id}", $datos + ['tema' => ''])->assertRedirect();
        $this->assertNull($c->fresh()->tema);
    }
}
