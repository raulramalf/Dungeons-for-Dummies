<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Equipo;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\Truco;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matriz de autorización de campañas y personajes (auditoría, hallazgos A-01 a A-07).
 * Papeles: máster de la campaña, jugador unido a ella y extraño (usuario registrado sin relación).
 */
class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $dm;
    private Usuario $jugador;
    private Usuario $extrano;
    private Campana $campana;
    private Personaje $pjJugador;
    private Personaje $pjExtrano;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dm = Usuario::factory()->create();
        $this->jugador = Usuario::factory()->create();
        $this->extrano = Usuario::factory()->create();

        $this->campana = Campana::create([
            'dungeon_master_id' => $this->dm->id, 'nombre' => 'Barovia', 'estado' => 'activa',
            'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo(),
        ]);
        $this->campana->usuarios()->attach($this->jugador->id, ['rol' => 'jugador']);
        $this->campana->notas()->create(['titulo' => 'Secreto', 'contenido' => 'El conde es un vampiro', 'visible_jugadores' => false]);

        $base = [
            'nivel' => 1,
            'raza_id' => Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano'])->id,
            'clase_id' => Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10])->id,
        ];
        $this->pjJugador = Personaje::create($base + ['usuario_id' => $this->jugador->id, 'nombre' => 'Thordak', 'historia' => 'Historia secreta']);
        $this->pjExtrano = Personaje::create($base + ['usuario_id' => $this->extrano->id, 'nombre' => 'Ajeno', 'historia' => 'Otra historia']);
        $this->campana->personajes()->attach($this->pjJugador->id, ['estado' => 'activo', 'historia_visible' => false]);
    }

    // ----- A-01: ver una campaña -----

    public function test_un_invitado_va_al_login(): void
    {
        $this->get("/campanyas/{$this->campana->id}")->assertRedirect('/login');
        $this->get("/personajes/{$this->pjJugador->id}/json")->assertRedirect("/login");
    }

    public function test_solo_el_master_y_los_jugadores_ven_la_campana(): void
    {
        $this->actingAs($this->dm)->get("/campanyas/{$this->campana->id}")->assertOk();
        $this->actingAs($this->jugador)->get("/campanyas/{$this->campana->id}")->assertOk()->assertDontSee('El conde es un vampiro');
        $this->actingAs($this->extrano)->get("/campanyas/{$this->campana->id}")->assertNotFound();
    }

    public function test_el_dueno_de_un_personaje_de_la_campana_la_sigue_viendo(): void
    {
        // Datos antiguos: el personaje está en la campaña pero su dueño no figura como jugador
        $antiguo = Usuario::factory()->create();
        $pj = Personaje::create(['usuario_id' => $antiguo->id, 'nombre' => 'Veterano', 'nivel' => 1,
            'raza_id' => $this->pjJugador->raza_id, 'clase_id' => $this->pjJugador->clase_id]);
        $this->campana->personajes()->attach($pj->id, ['estado' => 'activo']);

        $this->actingAs($antiguo)->get("/campanyas/{$this->campana->id}")->assertOk();
    }

    // ----- A-02: ficha JSON de un personaje -----

    public function test_el_json_de_un_personaje_solo_lo_ven_su_dueno_y_su_campana(): void
    {
        $url = "/personajes/{$this->pjJugador->id}/json";

        $this->actingAs($this->jugador)->getJson($url)->assertOk()->assertJsonPath('historia', 'Historia secreta');
        $this->actingAs($this->extrano)->getJson($url)->assertNotFound();
        $this->actingAs($this->extrano)->getJson("$url?campana_id={$this->campana->id}")->assertNotFound();
        // El máster lo ve con la historia; sin indicar la campaña, no
        $this->actingAs($this->dm)->getJson("$url?campana_id={$this->campana->id}")->assertOk()->assertJsonPath('historia', 'Historia secreta');
        $this->actingAs($this->dm)->getJson($url)->assertNotFound();
    }

    public function test_un_companero_ve_la_ficha_pero_no_la_historia_oculta(): void
    {
        $otroJugador = Usuario::factory()->create();
        $this->campana->usuarios()->attach($otroJugador->id, ['rol' => 'jugador']);
        $url = "/personajes/{$this->pjJugador->id}/json?campana_id={$this->campana->id}";

        $this->actingAs($otroJugador)->getJson($url)->assertOk()->assertJsonPath('historia', null);

        $this->campana->personajes()->updateExistingPivot($this->pjJugador->id, ['historia_visible' => true]);
        $this->actingAs($otroJugador)->getJson($url)->assertOk()->assertJsonPath('historia', 'Historia secreta');
    }

    public function test_un_personaje_fuera_de_la_campana_no_se_ve_aunque_se_indique(): void
    {
        $this->actingAs($this->dm)
            ->getJson("/personajes/{$this->pjExtrano->id}/json?campana_id={$this->campana->id}")
            ->assertNotFound();
    }

    // ----- A-03 y A-04: equipo -----

    public function test_no_se_puede_anadir_ni_borrar_equipo_de_un_personaje_ajeno(): void
    {
        $this->actingAs($this->extrano)
            ->post("/personajes/{$this->pjJugador->id}/equipo", ['nombre' => 'Espada', 'tipo' => 'arma'])
            ->assertForbidden();
        $this->assertSame(0, $this->pjJugador->equipo()->count());

        $equipo = Equipo::create(['personaje_id' => $this->pjJugador->id, 'nombre' => 'Hacha', 'tipo' => 'arma', 'cantidad' => 1]);
        $this->actingAs($this->extrano)->delete("/personajes/{$this->pjJugador->id}/equipo/{$equipo->id}")->assertForbidden();
        // Con un personaje propio en la URL tampoco: el objeto no es suyo
        $this->actingAs($this->extrano)->delete("/personajes/{$this->pjExtrano->id}/equipo/{$equipo->id}")->assertNotFound();
        $this->assertModelExists($equipo);
    }

    public function test_el_dueno_anade_y_borra_su_equipo(): void
    {
        $this->actingAs($this->jugador)
            ->post("/personajes/{$this->pjJugador->id}/equipo", ['nombre' => 'Espada', 'tipo' => 'arma'])
            ->assertRedirect();
        $equipo = $this->pjJugador->equipo()->firstOrFail();
        $this->actingAs($this->jugador)->delete("/personajes/{$this->pjJugador->id}/equipo/{$equipo->id}")->assertRedirect();
        $this->assertModelMissing($equipo);
    }

    public function test_el_equipo_no_acepta_cifras_negativas(): void
    {
        $this->actingAs($this->jugador)
            ->post("/personajes/{$this->pjJugador->id}/equipo", ['nombre' => 'Espada', 'tipo' => 'arma', 'peso' => -5, 'valor_po' => -1])
            ->assertSessionHasErrors(['peso', 'valor_po']);
    }

    // ----- A-05: conjuros -----

    public function test_no_se_puede_borrar_un_conjuro_de_otro_personaje_por_su_id(): void
    {
        $truco = Truco::create(['personaje_id' => $this->pjJugador->id, 'nombre' => 'Luz']);

        $this->actingAs($this->extrano)->delete("/personajes/{$this->pjExtrano->id}/trucos/{$truco->id}")->assertNotFound();
        $this->assertModelExists($truco);
    }

    // ----- A-06: meter personajes en campañas -----

    public function test_no_se_puede_meter_un_personaje_ajeno_en_una_campana(): void
    {
        // Un jugador de la campaña, con el personaje de otro
        $this->actingAs($this->jugador)
            ->post("/campanyas/{$this->campana->id}/personaje", ['personaje_id' => $this->pjExtrano->id])
            ->assertSessionHasErrors('personaje_id');
        // Un extraño, en una campaña que no es suya
        $this->actingAs($this->extrano)
            ->post("/campanyas/{$this->campana->id}/personaje", ['personaje_id' => $this->pjExtrano->id])
            ->assertNotFound();
        // Al unirse con el código, tampoco con un personaje ajeno
        $nuevo = Usuario::factory()->create();
        $this->actingAs($nuevo)
            ->post('/unirse-campana', ['codigo_invitacion' => $this->campana->codigo_invitacion, 'personaje_id' => $this->pjExtrano->id])
            ->assertSessionHasErrors('personaje_id');

        $this->assertFalse($this->campana->personajes()->where('personajes.id', $this->pjExtrano->id)->exists());
    }

    // ----- A-07: expulsar saca también sus personajes -----

    public function test_expulsar_a_un_jugador_saca_sus_personajes(): void
    {
        $this->actingAs($this->dm)->delete("/campanyas/{$this->campana->id}/usuarios/{$this->jugador->id}")->assertRedirect();

        $this->assertFalse($this->campana->usuarios()->where('usuarios.id', $this->jugador->id)->exists());
        $this->assertFalse($this->campana->personajes()->where('personajes.id', $this->pjJugador->id)->exists());
        $this->actingAs($this->jugador)->get("/campanyas/{$this->campana->id}")->assertNotFound();
    }

    // ----- Gestión: solo el máster -----

    /** @return array<string, array{string, string}> */
    public static function rutasDeMaster(): array
    {
        return [
            'editar' => ['patch', ''],
            'borrar' => ['delete', ''],
            'sesión' => ['post', '/sesiones'],
            'nota' => ['post', '/notas'],
            'enemigo' => ['post', '/enemigos'],
            'carpeta' => ['post', '/carpetas'],
            'objeto' => ['post', '/objetos'],
        ];
    }

    #[DataProvider('rutasDeMaster')]
    public function test_un_jugador_no_puede_gestionar_la_campana(string $metodo, string $sufijo): void
    {
        $respuesta = $this->actingAs($this->jugador)->{$metodo}("/campanyas/{$this->campana->id}{$sufijo}", [
            'nombre' => 'X', 'titulo' => 'X', 'contenido' => 'X', 'numero_sesion' => 1,
            'nivel_inicial' => 1, 'estado' => 'activa', 'objeto_id' => 1, 'enemigo_id' => 1,
        ]);

        $this->assertContains($respuesta->status(), [403, 404], "$metodo $sufijo dejó pasar a un jugador");
        $this->assertModelExists($this->campana);
        $this->assertSame('Barovia', $this->campana->fresh()->nombre);
    }
}
