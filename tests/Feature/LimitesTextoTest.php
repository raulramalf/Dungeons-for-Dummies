<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** S-12: los textos libres tienen tope de longitud y los números de rango (antes: megas por campo o 500 en PostgreSQL). */
class LimitesTextoTest extends TestCase
{
    use RefreshDatabase;

    private function enemigo(array $extra = []): array
    {
        return $extra + [
            'nombre' => 'Goblin', 'tipo' => 'Humanoide', 'tamaño' => 'Pequeño', 'clase_de_desafio' => 0.25,
            'puntos_de_experiencia' => 50, 'clase_de_armadura' => 15, 'puntos_de_golpe' => '7 (2d6)', 'velocidad' => '30 pies',
            'fuerza' => 8, 'destreza' => 14, 'constitucion' => 10, 'inteligencia' => 10, 'sabiduria' => 8, 'carisma' => 8,
        ];
    }

    public function test_enemigo_valido_se_crea(): void
    {
        $this->actingAs(Usuario::factory()->create())->post('/enemigos', $this->enemigo(['acciones' => 'Cimitarra.']))
            ->assertSessionHasNoErrors()->assertRedirect('/enemigos');
        $this->assertDatabaseHas('enemigos', ['nombre' => 'Goblin']);
    }

    public function test_enemigo_rechaza_textos_enormes_y_numeros_fuera_de_rango(): void
    {
        $this->actingAs(Usuario::factory()->create())->post('/enemigos', $this->enemigo([
            'acciones' => str_repeat('a', 10001),
            'alineamiento' => str_repeat('b', 256),
            'fuerza' => 999,
            'puntos_de_experiencia' => 99999999999,
            'puntos_de_golpe' => str_repeat('1', 300),
        ]))->assertSessionHasErrors(['acciones', 'alineamiento', 'fuerza', 'puntos_de_experiencia', 'puntos_de_golpe']);
        $this->assertDatabaseCount('enemigos', 0);
    }

    public function test_campana_sesion_y_nota_tienen_tope(): void
    {
        $dm = Usuario::factory()->create();
        $campana = Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Mesa', 'estado' => 'activa',
            'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);

        $this->actingAs($dm)->post("/campanyas/{$campana->id}/sesiones", [
            'titulo' => 'Uno', 'numero_sesion' => 1, 'resumen' => str_repeat('r', 60001),
        ])->assertSessionHasErrors('resumen');

        $this->actingAs($dm)->post("/campanyas/{$campana->id}/notas", [
            'titulo' => 'Nota', 'contenido' => str_repeat('n', 20001),
        ])->assertSessionHasErrors('contenido');

        $this->assertDatabaseCount('sesiones', 0);
    }
}
