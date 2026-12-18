<?php

namespace Tests\Feature;

use App\Models\Clase;
use App\Models\Dote;
use App\Models\Estadistica;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Hallazgo S-02: las descripciones (homebrew) no meten HTML peligroso en las fichas PDF. */
class FichaPdfTest extends TestCase
{
    use RefreshDatabase;

    private function personaje(Usuario $u): Personaje
    {
        $pj = Personaje::create([
            'usuario_id' => $u->id, 'nombre' => 'Thordak', 'nivel' => 3,
            'raza_id' => Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano'])->id,
            'clase_id' => Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10])->id,
        ]);
        Estadistica::create(['personaje_id' => $pj->id, 'pg_maximos' => 20, 'pg_actuales' => 20, 'clase_de_armadura' => 15]);
        $dote = Dote::create(['nombre' => 'Dote trampa',
            'descripcion' => '<b>Útil</b><img src="file:///etc/passwd"><link rel="stylesheet" href="http://evil/x.css"><script>x()</script>']);
        $pj->dotes()->attach($dote->id);

        return $pj;
    }

    /** @return array<string, array{string}> */
    public static function plantillas(): array
    {
        return ['oficial' => ['oficial'], 'mística' => ['mistica'], 'clásica' => ['clasica']];
    }

    #[DataProvider('plantillas')]
    public function test_la_plantilla_no_lleva_recursos_de_usuario(string $plantilla): void
    {
        $u = Usuario::factory()->create();
        $pj = $this->personaje($u)->load(['raza', 'clase', 'subclase', 'trasfondo', 'estadisticas', 'equipo', 'trucos.conjuro', 'dotes']);

        $html = view("personajes.ficha_pdf_{$plantilla}", ['personaje' => $pj, 'tipo' => 'completa'])->render();

        $this->assertStringContainsString('<b>Útil</b>', $html);
        $this->assertStringNotContainsString('file:///etc/passwd', $html);
        $this->assertStringNotContainsString('http://evil', $html);
        $this->assertStringNotContainsString('<script>x()', $html);
    }

    public function test_la_ficha_oficial_lleva_los_rasgos_de_clase_y_subclase_a_su_nivel(): void
    {
        $u = Usuario::factory()->create();
        $pj = $this->personaje($u);
        $pj->clase->update(['rasgos' => [
            ['nombre' => 'Rasgo nivel uno', 'descripcion' => 'Se ve.', 'nivel' => 1],
            ['nombre' => 'Rasgo nivel nueve', 'descripcion' => 'Aún no.', 'nivel' => 9],
        ]]);
        $sub = \App\Models\Subclase::create(['nombre' => 'Senda X', 'clase_id' => $pj->clase_id, 'nivel_disponible' => 3,
            'rasgos' => [['nombre' => 'Rasgo de subclase', 'descripcion' => 'También se ve.']]]);
        $pj->update(['subclase_id' => $sub->id]);
        $pj->raza->update(['rasgos' => ['Visión en la oscuridad']]);
        $pj = $pj->fresh()->load(['raza', 'clase', 'subclase', 'trasfondo', 'estadisticas', 'equipo', 'trucos.conjuro', 'dotes']);

        foreach (['oficial', 'mistica', 'clasica'] as $plantilla) {
            $html = view("personajes.ficha_pdf_{$plantilla}", ['personaje' => $pj, 'tipo' => 'completa'])->render();

            // Arriba solo el nombre; la explicación va en el recuadro final de descripciones
            $this->assertStringContainsString('Rasgo nivel uno', $html);
            $this->assertStringContainsString('Descripción de rasgos', $html);
            $this->assertStringContainsString('Se ve.', $html);
            $this->assertStringContainsString('También se ve.', $html);
            $this->assertStringContainsString('Visión en la oscuridad', $html);
            $this->assertStringNotContainsString('Rasgo nivel nueve', $html);
            // Un rasgo de subclase sin nivel propio no hereda el nivel de la subclase (era un dato inventado)
            $this->assertStringNotContainsString('<span class="f-item-m">Nivel 3', $html);
        }

        // Y ya no hay un bloque de «Rasgos homebrew» en la vista del personaje
        $this->actingAs($u)->get("/personajes/{$pj->id}")->assertOk()->assertDontSee('Rasgos homebrew');
    }

    public function test_se_descarga_el_pdf_y_un_extrano_no_puede(): void
    {
        $u = Usuario::factory()->create();
        $pj = $this->personaje($u);

        $this->actingAs($u)->get("/personajes/{$pj->id}/exportar/descargar")
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs(Usuario::factory()->create())->get("/personajes/{$pj->id}/exportar/descargar")->assertForbidden();
    }
}
