<?php

namespace Tests\Feature;

use App\Models\TiradaLoteria;
use App\Models\Usuario;
use App\Support\Loteria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoteriaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => 'admin']);
    }

    public function test_solo_los_administradores_pueden_entrar(): void
    {
        $jugador = Usuario::factory()->create(['rol' => 'jugador']);
        $this->actingAs($jugador)->get('/admin/loteria')->assertForbidden();
        $this->actingAs($jugador)->postJson('/admin/loteria/tirar')->assertForbidden();
        $this->assertSame(0, TiradaLoteria::count());

        $this->get('/inicio')->assertDontSee('/admin/loteria', false);
        $this->actingAs($this->admin())->get('/admin/loteria')->assertOk()->assertSee('La Tragaperras del Dragón');
    }

    public function test_la_tirada_la_decide_el_servidor_y_se_guarda(): void
    {
        $admin = $this->admin();
        $r = $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk();
        $dados = $r->json('dados');
        $this->assertCount(3, $dados);
        foreach ($dados as $d) {
            $this->assertArrayHasKey($d, Loteria::DADOS);
        }
        $this->assertSame(Loteria::rareza($dados), $r->json('rareza'));
        $this->assertNull($r->json('restantes'));
        $this->assertDatabaseHas('tiradas_loteria', ['usuario_id' => $admin->id, 'rareza' => $r->json('rareza')]);
    }

    public function test_limite_de_tiradas_diarias(): void
    {
        config(['loteria.tiradas_diarias' => 2]);
        $admin = $this->admin();
        $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk()->assertJson(['restantes' => 1]);
        $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk()->assertJson(['restantes' => 0]);
        $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertStatus(429);
        $this->assertSame(2, TiradaLoteria::count());

        // Al día siguiente vuelve a poder
        $this->travel(1)->days();
        $this->actingAs($admin)->postJson('/admin/loteria/tirar')->assertOk();
    }

    public function test_reglas_de_rareza(): void
    {
        $this->assertSame('ultrararo', Loteria::rareza(['d20', 'd20', 'd20']));
        $this->assertSame('legendario', Loteria::rareza(['d6', 'd6', 'd6']));
        $this->assertSame('epico', Loteria::rareza(['d20', 'd4', 'd20']));
        $this->assertSame('epico', Loteria::rareza(['d12', 'd12', 'd8']));
        $this->assertSame('raro', Loteria::rareza(['d8', 'd4', 'd8']));
        $this->assertSame('comun', Loteria::rareza(['d4', 'd6', 'd8']));
    }
}
