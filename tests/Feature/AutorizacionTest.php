<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Enemigo;
use App\Models\Equipo;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Auditoría de autorización (IDOR): campañas, fichas JSON y recursos del personaje.
 */
class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $dm;
    private Usuario $jugador;
    private Usuario $ajeno;
    private Campana $campana;
    private Personaje $personaje; // del jugador, dentro de la campaña

    protected function setUp(): void
    {
        parent::setUp();

        $this->dm = Usuario::factory()->create();
        $this->jugador = Usuario::factory()->create();
        $this->ajeno = Usuario::factory()->create();

        $this->campana = Campana::create([
            'dungeon_master_id' => $this->dm->id,
            'nombre' => 'Campaña de prueba',
            'estado' => 'activa',
            'nivel_inicial' => 1,
            'codigo_invitacion' => 'ABC123',
        ]);
        $this->campana->usuarios()->attach($this->jugador->id, ['rol' => 'jugador']);

        $this->personaje = $this->crearPersonaje($this->jugador, 'Historia secreta');
        $this->campana->personajes()->attach($this->personaje->id, [
            'estado' => 'activo',
            'historia_visible' => false,
        ]);
    }

    private function crearPersonaje(Usuario $dueno, string $historia = 'Historia'): Personaje
    {
        $raza = Raza::first() ?? Raza::create(['nombre' => 'Humano']);
        $clase = Clase::first() ?? Clase::create([
            'nombre' => 'Guerrero',
            'dado_golpe' => 'd10',
            'puntos_golpe_nivel_1' => 10,
        ]);

        return Personaje::create([
            'usuario_id' => $dueno->id,
            'raza_id' => $raza->id,
            'clase_id' => $clase->id,
            'nombre' => 'Personaje de ' . $dueno->nombre,
            'historia' => $historia,
        ]);
    }

    // ---------- CampanaController@show ----------

    public function test_usuario_ajeno_no_puede_ver_la_campana(): void
    {
        $this->actingAs($this->ajeno)
            ->get("/campanyas/{$this->campana->id}")
            ->assertForbidden();
    }

    public function test_dm_y_miembro_pueden_ver_la_campana(): void
    {
        $this->actingAs($this->dm)->get("/campanyas/{$this->campana->id}")->assertOk();
        $this->actingAs($this->jugador)->get("/campanyas/{$this->campana->id}")->assertOk();
    }

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get("/campanyas/{$this->campana->id}")->assertRedirect('/login');
    }

    // ---------- PersonajeController@json ----------

    public function test_json_prohibido_para_usuario_ajeno_con_y_sin_campana_id(): void
    {
        $this->actingAs($this->ajeno);

        $this->getJson("/personajes/{$this->personaje->id}/json")->assertForbidden();
        $this->getJson("/personajes/{$this->personaje->id}/json?campana_id={$this->campana->id}")
            ->assertForbidden();
    }

    public function test_json_prohibido_si_el_campana_id_no_es_de_un_contexto_compartido(): void
    {
        // El DM de otra campaña no puede usar su propio campana_id para ver un personaje ajeno
        $otraCampana = Campana::create([
            'dungeon_master_id' => $this->ajeno->id,
            'nombre' => 'Otra',
            'estado' => 'activa',
            'nivel_inicial' => 1,
            'codigo_invitacion' => 'ZZZ999',
        ]);

        $this->actingAs($this->ajeno)
            ->getJson("/personajes/{$this->personaje->id}/json?campana_id={$otraCampana->id}")
            ->assertForbidden();
    }

    public function test_json_dueno_ve_su_historia(): void
    {
        $this->actingAs($this->jugador)
            ->getJson("/personajes/{$this->personaje->id}/json")
            ->assertOk()
            ->assertJsonPath('historia', 'Historia secreta');
    }

    public function test_json_dm_ve_la_historia_aunque_no_sea_visible(): void
    {
        $this->actingAs($this->dm)
            ->getJson("/personajes/{$this->personaje->id}/json?campana_id={$this->campana->id}")
            ->assertOk()
            ->assertJsonPath('historia', 'Historia secreta');

        $this->actingAs($this->dm)
            ->getJson("/personajes/{$this->personaje->id}/json")
            ->assertOk()
            ->assertJsonPath('historia', 'Historia secreta');
    }

    public function test_json_miembro_respeta_historia_visible(): void
    {
        $companero = Usuario::factory()->create();
        $this->campana->usuarios()->attach($companero->id, ['rol' => 'jugador']);

        // Oculta (por defecto en el setUp), con y sin campana_id
        $this->actingAs($companero)
            ->getJson("/personajes/{$this->personaje->id}/json")
            ->assertOk()
            ->assertJsonPath('historia', null);
        $this->actingAs($companero)
            ->getJson("/personajes/{$this->personaje->id}/json?campana_id={$this->campana->id}")
            ->assertOk()
            ->assertJsonPath('historia', null);

        // Visible
        $this->campana->personajes()->updateExistingPivot($this->personaje->id, ['historia_visible' => true]);

        $this->actingAs($companero)
            ->getJson("/personajes/{$this->personaje->id}/json")
            ->assertOk()
            ->assertJsonPath('historia', 'Historia secreta');
    }

    // ---------- Otras rutas con {id} ----------

    public function test_equipo_solo_lo_gestiona_el_dueno(): void
    {
        $datos = ['nombre' => 'Espada', 'tipo' => 'arma'];

        $this->actingAs($this->ajeno)
            ->post("/personajes/{$this->personaje->id}/equipo", $datos)
            ->assertForbidden();
        $this->assertSame(0, $this->personaje->equipo()->count());

        $this->actingAs($this->jugador)
            ->post("/personajes/{$this->personaje->id}/equipo", $datos)
            ->assertRedirect();
        $this->assertSame(1, $this->personaje->equipo()->count());

        $equipo = $this->personaje->equipo()->first();
        $this->actingAs($this->ajeno)
            ->delete("/personajes/{$this->personaje->id}/equipo/{$equipo->id}")
            ->assertForbidden();
        $this->assertNotNull(Equipo::find($equipo->id));
    }

    public function test_equipo_de_otro_personaje_no_se_borra_via_personaje_propio(): void
    {
        $propio = $this->crearPersonaje($this->ajeno);
        $ajeno = Equipo::create([
            'personaje_id' => $this->personaje->id,
            'nombre' => 'Escudo',
            'tipo' => 'armadura',
        ]);

        $this->actingAs($this->ajeno)
            ->delete("/personajes/{$propio->id}/equipo/{$ajeno->id}")
            ->assertForbidden();
        $this->assertNotNull(Equipo::find($ajeno->id));
    }

    public function test_enemigos_son_privados_de_su_dueno(): void
    {
        $enemigo = Enemigo::create(['usuario_id' => $this->dm->id, 'nombre' => 'Goblin']);

        $this->actingAs($this->ajeno)->getJson("/enemigos/{$enemigo->id}")->assertNotFound();
        $this->actingAs($this->ajeno)->delete("/enemigos/{$enemigo->id}")->assertNotFound();
        $this->actingAs($this->dm)->getJson("/enemigos/{$enemigo->id}")->assertOk();
    }

    public function test_solo_se_pueden_anadir_personajes_propios_a_una_campana(): void
    {
        $ajeno = $this->crearPersonaje($this->ajeno);

        // Un miembro no puede colar el personaje de otro usuario
        $this->actingAs($this->jugador)
            ->post("/campanyas/{$this->campana->id}/personaje", ['personaje_id' => $ajeno->id])
            ->assertSessionHasErrors('personaje_id');
        $this->assertFalse($this->campana->personajes()->where('personajes.id', $ajeno->id)->exists());

        // Un usuario ajeno a la campaña no puede añadir ni siquiera el suyo
        $this->actingAs($this->ajeno)
            ->post("/campanyas/{$this->campana->id}/personaje", ['personaje_id' => $ajeno->id])
            ->assertForbidden();
    }

    public function test_solo_el_dm_puede_anadir_sus_propios_enemigos(): void
    {
        $ajeno = Enemigo::create(['usuario_id' => $this->ajeno->id, 'nombre' => 'Dragón']);

        $this->actingAs($this->dm)
            ->post("/campanyas/{$this->campana->id}/enemigos", ['enemigo_id' => $ajeno->id])
            ->assertSessionHasErrors('enemigo_id');
        $this->assertSame(0, $this->campana->enemigos()->count());
    }
}
