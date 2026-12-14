<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Raza;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomebrewTest extends TestCase
{
    use RefreshDatabase;

    private function ve(Usuario $u, string $nombre): bool
    {
        return Raza::visiblesPara($u->id)->where('nombre', $nombre)->exists();
    }

    public function test_sin_lo_obligatorio_queda_en_borrador_y_no_se_puede_elegir(): void
    {
        $u = Usuario::factory()->create();
        $this->actingAs($u)->post('/homebrew/raza', ['nombre' => 'Goblin'])->assertRedirect();
        $raza = Raza::where('nombre', 'Goblin')->firstOrFail();
        $this->assertSame('borrador', $raza->estado);
        $this->assertFalse($this->ve($u, 'Goblin'));

        $this->actingAs($u)->put("/homebrew/raza/{$raza->id}", ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 30,
            'rasgos' => [['nombre' => 'Escape ágil', 'descripcion' => 'Se escabulle.']]])->assertRedirect();
        $this->assertSame('privada', $raza->fresh()->estado);
        $this->assertSame(['Escape ágil: Se escabulle.'], $raza->fresh()->rasgos);
        $this->assertTrue($this->ve($u, 'Goblin'));
        $this->assertFalse($this->ve(Usuario::factory()->create(), 'Goblin'));
        $this->actingAs($u)->get('/homebrew')->assertOk()->assertSee('Goblin');
        $this->actingAs($u)->get("/homebrew/raza/{$raza->id}")->assertOk();
        $this->actingAs($u)->get('/homebrew/raza/crear?desde=' . $raza->id)->assertOk()->assertSee('Goblin (variante)');
    }

    public function test_el_master_aprueba_y_la_ve_su_mesa(): void
    {
        [$dm, $jugador, $otro, $fuera] = Usuario::factory()->count(4)->create()->all();
        $campana = Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Mesa', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
        $campana->usuarios()->attach([$jugador->id, $otro->id]);

        $this->actingAs($jugador)->post('/homebrew/raza', ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 30]);
        $raza = Raza::where('nombre', 'Goblin')->firstOrFail();
        $this->actingAs($jugador)->post("/homebrew/raza/{$raza->id}/proponer", ['campana_id' => $campana->id]);
        $this->assertSame('pendiente', $raza->fresh()->estado);
        $this->assertFalse($this->ve($otro, 'Goblin'));

        $this->actingAs($otro)->post("/homebrew/raza/{$raza->id}/resolver", ['decision' => 'aprobar'])->assertForbidden();
        $this->actingAs($dm)->get('/homebrew')->assertSee('Goblin');
        $this->actingAs($dm)->post("/homebrew/raza/{$raza->id}/resolver", ['decision' => 'aprobar']);
        $this->assertTrue($this->ve($otro, 'Goblin'));
        $this->assertFalse($this->ve($fuera, 'Goblin'));
        $this->actingAs($fuera)->get("/homebrew/raza/{$raza->id}")->assertNotFound();
    }

    public function test_clase_con_subclase_y_no_elegible_por_extranos(): void
    {
        [$u, $fuera] = Usuario::factory()->count(2)->create()->all();
        $this->actingAs($u)->post('/homebrew/clase', ['nombre' => 'Inventor', 'dado_golpe' => 'd8', 'tiradas_salvacion' => ['Constitucion', 'Inteligencia']]);
        $clase = Clase::where('nombre', 'Inventor')->firstOrFail();
        $this->assertSame('privada', $clase->estado);
        $this->actingAs($u)->post("/homebrew/clase/{$clase->id}/subclases", ['sub_nombre' => 'Alquimista', 'sub_nivel' => 3])->assertRedirect();
        $this->assertSame(1, $clase->subclases()->count());
        $this->actingAs($u)->get("/homebrew/clase/{$clase->id}")->assertOk()->assertSee('Alquimista');
        $this->actingAs($u)->get('/personajes/crear')->assertOk()->assertSee('Inventor');
        $this->actingAs($fuera)->get('/personajes/crear')->assertOk()->assertDontSee('Inventor');
        $this->actingAs($fuera)->post('/personajes', ['clase_id' => $clase->id])->assertSessionHasErrors('clase_id');
    }
}
