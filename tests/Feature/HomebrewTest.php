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

    public function test_subclase_sobre_una_clase_existente_y_hechizo_propio(): void
    {
        $autor = \App\Models\Usuario::factory()->create();
        $otro = \App\Models\Usuario::factory()->create();
        $clase = \App\Models\Clase::forceCreate(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'tiradas_salvacion' => ['Fuerza'], 'puntos_golpe_nivel_1' => 10, 'competencias_armadura' => [], 'competencias_armas' => []]);

        $this->actingAs($autor)->post('/homebrew/subclase', ['nombre' => 'Caballero rúnico', 'clase_id' => $clase->id, 'nivel_disponible' => 3, 'descripcion' => 'Runas.'])->assertRedirect();
        $this->actingAs($autor)->post('/homebrew/conjuro', ['nombre' => 'Chispa', 'nivel' => 0])->assertRedirect();
        $sub = \App\Models\Subclase::firstWhere('nombre', 'Caballero rúnico');
        $conjuro = \App\Models\Conjuro::firstWhere('nombre', 'Chispa');
        $this->assertSame('privada', $sub->estado);
        $this->assertSame('borrador', $conjuro->estado);

        $this->actingAs($autor)->put("/homebrew/conjuro/{$conjuro->id}", ['nombre' => 'Chispa', 'nivel' => 0, 'escuela' => 'Evocación', 'descripcion' => 'Una chispa.', 'clases' => ['Wizard']])->assertRedirect();
        $this->assertSame('privada', $conjuro->fresh()->estado);

        // Las clases homebrew propias también se pueden marcar; las ajenas no
        \App\Models\Clase::forceCreate(['nombre' => 'Runista', 'estado' => 'privada', 'creada_por' => $autor->id, 'dado_golpe' => 'd8', 'tiradas_salvacion' => [], 'puntos_golpe_nivel_1' => 8, 'competencias_armadura' => [], 'competencias_armas' => []]);
        $datos = ['nombre' => 'Chispa', 'nivel' => 0, 'escuela' => 'Evocación', 'descripcion' => 'Una chispa.', 'clases' => ['Wizard', 'Runista']];
        $this->actingAs($autor)->get("/homebrew/conjuro/{$conjuro->id}")->assertSee('Runista');
        $this->actingAs($autor)->put("/homebrew/conjuro/{$conjuro->id}", $datos)->assertSessionHasNoErrors();
        $this->assertSame(['Wizard', 'Runista'], $conjuro->fresh()->clases);
        $this->actingAs($otro)->post('/homebrew/conjuro', $datos)->assertSessionHasErrors('clases.1');

        $this->assertSame(1, \App\Models\Subclase::visiblesPara($autor->id)->count());
        $this->assertSame(0, \App\Models\Subclase::visiblesPara($otro->id)->count());
        $this->assertSame(0, \App\Models\Conjuro::visiblesPara($otro->id)->count());

        $this->actingAs($autor)->get('/homebrew')->assertOk()->assertSee('Caballero rúnico')->assertSee('Chispa');
        foreach (["subclase/{$sub->id}", "conjuro/{$conjuro->id}", 'subclase/crear', 'conjuro/crear', 'clase/crear'] as $ruta) {
            $this->actingAs($autor)->get("/homebrew/$ruta")->assertOk();
        }
        $this->actingAs($otro)->get("/homebrew/subclase/{$sub->id}")->assertNotFound();

        // Se comparten en el Tablón sin aprobación de nadie; quien los guarda se queda una copia
        foreach (['subclase' => $sub->id, 'conjuro' => $conjuro->id] as $tipo => $id) {
            $this->actingAs($autor)->post('/tablon', ['tipo' => $tipo, 'id' => $id])->assertRedirect();
        }
        $this->actingAs($otro)->get('/tablon')->assertOk()->assertSee('Caballero rúnico')->assertSee('Chispa');
        foreach (\App\Models\Publicacion::all() as $p) {
            $this->actingAs($otro)->post("/tablon/{$p->id}/guardar")->assertSessionHas('success');
        }
        $this->assertSame(1, \App\Models\Subclase::visiblesPara($otro->id)->count());
        $this->assertSame(1, \App\Models\Conjuro::visiblesPara($otro->id)->count());
    }

    public function test_sin_lo_obligatorio_queda_en_borrador_y_no_se_puede_elegir(): void
    {
        $u = Usuario::factory()->create();
        $this->actingAs($u)->post('/homebrew/raza', ['nombre' => 'Goblin'])->assertRedirect();
        $raza = Raza::where('nombre', 'Goblin')->firstOrFail();
        $this->assertSame('borrador', $raza->estado);
        $this->assertFalse($this->ve($u, 'Goblin'));

        $this->actingAs($u)->put("/homebrew/raza/{$raza->id}", ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 7.5,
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

        $this->actingAs($jugador)->post('/homebrew/raza', ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 7.5]);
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

    public function test_un_admin_la_hace_global_y_el_autor_ya_no_puede_cambiarla(): void
    {
        [$autor, $otro, $admin] = Usuario::factory()->count(3)->create()->all();
        $admin->forceFill(['rol' => 'admin'])->save();
        $this->actingAs($autor)->post('/homebrew/raza', ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 7.5]);
        $raza = Raza::where('nombre', 'Goblin')->firstOrFail();

        $this->actingAs($autor)->post("/homebrew/raza/{$raza->id}/publicar", ['decision' => 'global'])->assertForbidden();
        $this->actingAs($admin)->get('/homebrew')->assertOk()->assertSee('Aceptar como global');
        $this->actingAs($admin)->post("/homebrew/raza/{$raza->id}/publicar", ['decision' => 'global']);
        $this->assertTrue($this->ve($otro, 'Goblin'));
        $this->actingAs($autor)->get("/homebrew/raza/{$raza->id}")->assertNotFound();
        $this->actingAs($autor)->delete("/homebrew/raza/{$raza->id}")->assertNotFound();

        $this->actingAs($admin)->post("/homebrew/raza/{$raza->id}/publicar", ['decision' => 'quitar']);
        $this->assertFalse($this->ve($otro, 'Goblin'));
    }

    public function test_una_copia_del_tablon_de_algo_ya_global_no_sale_para_el_admin_hasta_que_la_edita(): void
    {
        [$autor, $otro, $admin] = Usuario::factory()->count(3)->create()->all();
        $admin->forceFill(['rol' => 'admin'])->save();
        $this->actingAs($autor)->post('/homebrew/raza', ['nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 7.5]);
        $original = Raza::where('nombre', 'Goblin')->firstOrFail();
        $this->actingAs($admin)->post("/homebrew/raza/{$original->id}/publicar", ['decision' => 'global']);

        // Otra persona se guarda una copia (idéntica) desde el Tablón
        \App\Support\GuardarPublicacion::para($original->fresh(), $otro->id);

        $pagina = $this->actingAs($admin)->get('/homebrew')->assertOk();
        $pagina->assertDontSee('Copias de algo ya aceptado');
        $this->assertMatchesRegularExpression('/Sin aceptar <span class="hb-estado">0<\/span>/', $pagina->getContent());
        $this->assertMatchesRegularExpression('/Aceptado <span class="hb-estado">1<\/span>/', $pagina->getContent());

        // Si la cambia, ya es otra cosa y sí hay que revisarla
        $copia = Raza::where('creada_por', $otro->id)->where('nombre', 'Goblin')->firstOrFail();
        $copia->update(['velocidad' => 9]);
        $pagina = $this->actingAs($admin)->get('/homebrew')->assertOk();
        $this->assertMatchesRegularExpression('/Sin aceptar <span class="hb-estado">1<\/span>/', $pagina->getContent());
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

    public function test_la_descripcion_admite_formato_y_tablas_pero_se_limpia(): void
    {
        $autor = \App\Models\Usuario::factory()->create();
        $sucio = '<h2 onclick="x()">Título</h2><p style="color:red">Hola <strong>mundo</strong></p><table><tr><td colspan="2">A</td></tr></table><script>alert(1)</script><img src="file:///etc/passwd">';

        $this->actingAs($autor)->post('/homebrew/raza', ['nombre' => 'Formateada', 'descripcion' => $sucio,
            'rasgos' => [['nombre' => 'Rasgo', 'descripcion' => '<p></p>']]])->assertRedirect();
        $raza = Raza::firstWhere('nombre', 'Formateada');

        $html = \App\Support\HtmlSeguro::limpiar($raza->descripcion);
        $this->assertStringContainsString('<h2>Título</h2>', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('colspan', $html);
        $this->assertSame('', \App\Support\HtmlSeguro::guardar('<p></p>'));
        $this->assertSame('Tom & Jerry', \App\Support\HtmlSeguro::guardar('Tom & Jerry'));
    }
}
