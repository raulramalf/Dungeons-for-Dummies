<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Enemigo;
use App\Models\Estadistica;
use App\Models\Objeto;
use App\Models\Personaje;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TablonTest extends TestCase
{
    use RefreshDatabase;

    private function objeto(Usuario $de, array $extra = []): Objeto
    {
        $objeto = new Objeto($extra + ['nombre' => 'Filo del alba', 'tipo' => 'arma', 'rareza' => 'raro', 'dano' => '1d8', 'magico' => true]);
        $objeto->usuario_id = $de->id;
        $objeto->save();

        return $objeto;
    }

    private function raza(Usuario $de, string $estado = 'borrador'): Raza
    {
        $raza = new Raza();
        $raza->forceFill(['nombre' => 'Goblin', 'tamaño' => 'Pequeño', 'velocidad' => 9, 'estado' => $estado, 'creada_por' => $de->id])->save();

        return $raza;
    }

    private function campana(Usuario $dm): Campana
    {
        return Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Cielo roto', 'estado' => 'activa', 'nivel_inicial' => 1]);
    }

    public function test_solo_se_publica_lo_propio_y_vale_un_borrador(): void
    {
        [$autor, $otro] = Usuario::factory()->count(2)->create();
        $raza = $this->raza($autor);

        $this->actingAs($otro)->post('/tablon', ['tipo' => 'raza', 'id' => $raza->id])->assertNotFound();
        $this->actingAs($autor)->post('/tablon', ['tipo' => 'raza', 'id' => $raza->id])->assertRedirect();
        $this->actingAs($autor)->post('/tablon', ['tipo' => 'raza', 'id' => $raza->id])->assertRedirect();
        $this->assertSame(1, Publicacion::count());

        $this->actingAs($otro)->get('/tablon')->assertOk()->assertSee('Goblin')->assertSee('Guardar para mí');
        $this->actingAs($otro)->get('/tablon?tipo=enemigo')->assertOk()->assertDontSee('Goblin');
        $this->actingAs($otro)->delete('/tablon/' . Publicacion::first()->id)->assertForbidden();
    }

    public function test_me_gusta_se_pone_y_se_quita(): void
    {
        [$autor, $otro] = Usuario::factory()->count(2)->create();
        $p = $this->objeto($autor)->publicacion()->create(['usuario_id' => $autor->id]);

        $this->actingAs($otro)->postJson("/tablon/{$p->id}/like")->assertJson(['liked' => true, 'count' => 1]);
        $this->actingAs($otro)->postJson("/tablon/{$p->id}/like")->assertJson(['liked' => false, 'count' => 0]);
    }

    public function test_guardar_crea_una_copia_independiente_sin_aprobaciones(): void
    {
        [$autor, $otro] = Usuario::factory()->count(2)->create();
        $raza = $this->raza($autor, 'global');
        $enemigo = Enemigo::create([
            'usuario_id' => $autor->id, 'nombre' => 'Ogro', 'tipo' => 'Gigante', 'tamaño' => 'Grande', 'clase_de_desafio' => 2,
            'puntos_de_experiencia' => 450, 'clase_de_armadura' => 11, 'puntos_de_golpe' => '59', 'velocidad' => '9 m',
            'fuerza' => 19, 'destreza' => 8, 'constitucion' => 16, 'inteligencia' => 5, 'sabiduria' => 7, 'carisma' => 7,
        ]);

        foreach ([$raza, $enemigo] as $cosa) {
            $p = $cosa->publicacion()->create(['usuario_id' => $autor->id]);
            $this->actingAs($otro)->post("/tablon/{$p->id}/guardar")->assertRedirect()->assertSessionHas('success');
        }

        $copia = Raza::where('creada_por', $otro->id)->sole();
        $this->assertSame('privada', $copia->estado);
        $this->assertSame('Ogro', Enemigo::where('usuario_id', $otro->id)->sole()->nombre);

        // Al borrar el original desaparece su publicación; la copia se queda
        $enemigo->delete();
        $this->assertSame(1, Publicacion::count());
        $this->assertSame(1, Enemigo::where('usuario_id', $otro->id)->count());
    }

    public function test_guardar_un_personaje_se_lleva_su_homebrew_privado(): void
    {
        [$autor, $otro] = Usuario::factory()->count(2)->create();
        $raza = $this->raza($autor, 'privada');
        $clase = new Clase();
        $clase->forceFill(['nombre' => 'Pícaro', 'dado_golpe' => 'd8', 'puntos_golpe_nivel_1' => 8])->save();
        $pj = Personaje::create(['usuario_id' => $autor->id, 'nombre' => 'Nix', 'nivel' => 3, 'raza_id' => $raza->id, 'clase_id' => $clase->id]);
        Estadistica::create(['personaje_id' => $pj->id, 'fuerza' => 10, 'destreza' => 16, 'constitucion' => 12, 'inteligencia' => 10,
            'sabiduria' => 10, 'carisma' => 10, 'pg_maximos' => 20, 'pg_actuales' => 3, 'clase_de_armadura' => 13]);
        $pj->equipo()->create(['nombre' => 'Daga', 'tipo' => 'arma']);
        $p = $pj->publicacion()->create(['usuario_id' => $autor->id]);

        $this->actingAs($otro)->get('/tablon')->assertOk()->assertSee('Nix');
        $this->actingAs($otro)->post("/tablon/{$p->id}/guardar")->assertRedirect();

        $copia = Personaje::where('usuario_id', $otro->id)->sole();
        $this->assertNotSame($raza->id, $copia->raza_id);
        $this->assertSame($otro->id, (int) $copia->raza->creada_por);
        $this->assertSame($clase->id, $copia->clase_id);
        $this->assertSame(20, (int) $copia->estadisticas->pg_actuales);
        $this->assertSame(['Daga'], $copia->equipo->pluck('nombre')->all());
    }

    public function test_carpetas_de_personajes_e_iniciativa(): void
    {
        [$yo, $otro] = Usuario::factory()->count(2)->create();
        $clase = new Clase();
        $clase->forceFill(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10])->save();
        $pj = Personaje::create(['usuario_id' => $yo->id, 'nombre' => 'Bruna', 'nivel' => 1, 'raza_id' => $this->raza($yo)->id, 'clase_id' => $clase->id]);

        $this->actingAs($yo)->get("/personajes/{$pj->id}/json")->assertJson(['iniciativa' => 0]);

        $this->actingAs($yo)->get('/personajes')->assertOk()->assertSee('Bruna')->assertDontSee('Sin carpeta');
        $this->actingAs($yo)->post('/personajes/carpetas', ['nombre' => 'Mesa del jueves', 'color' => 'azul'])->assertRedirect();
        $carpeta = \App\Models\CarpetaPersonaje::sole();

        $this->actingAs($otro)->patch('/personajes/mover', ['ids' => [$pj->id], 'carpeta_id' => $carpeta->id])->assertSessionHasErrors();
        $this->actingAs($otro)->delete("/personajes/carpetas/{$carpeta->id}")->assertNotFound();

        $this->actingAs($yo)->patch('/personajes/mover', ['ids' => [$pj->id], 'carpeta_id' => $carpeta->id])->assertSessionHasNoErrors();
        $this->assertSame($carpeta->id, $pj->fresh()->carpeta_id);
        $this->actingAs($yo)->get('/personajes')->assertOk()->assertSee('Mesa del jueves')->assertSee('1 dentro')->assertSee('Todos tus personajes están guardados en carpetas');

        $this->actingAs($yo)->delete("/personajes/carpetas/{$carpeta->id}")->assertRedirect();
        $this->assertNull($pj->fresh()->carpeta_id);
    }

    public function test_el_master_usa_sus_objetos_sin_aprobacion_y_solo_en_su_campana(): void
    {
        [$dm, $jugador, $ajeno] = Usuario::factory()->count(3)->create();
        $campana = $this->campana($dm);
        $campana->usuarios()->attach($jugador->id, ['rol' => 'jugador']);
        $clase = new Clase();
        $clase->forceFill(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10])->save();
        $pj = Personaje::create(['usuario_id' => $jugador->id, 'nombre' => 'Bruna', 'nivel' => 1, 'raza_id' => $this->raza($dm)->id, 'clase_id' => $clase->id]);
        $campana->personajes()->attach($pj->id);

        $this->actingAs($dm)->post('/homebrew/objeto', [
            'nombre' => 'Martillo de trueno', 'tipo' => 'arma', 'rareza' => 'legendario', 'dano' => '2d6', 'campana_id' => $campana->id,
        ])->assertRedirect('/homebrew');
        $objeto = Objeto::sole();
        $this->assertSame([$objeto->id], $campana->objetos()->pluck('objetos.id')->all());

        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")->assertOk()->assertSee('Martillo de trueno');
        $this->actingAs($ajeno)->get("/campanyas/{$campana->id}")->assertDontSee('Martillo de trueno');
        $this->actingAs($jugador)->post("/campanyas/{$campana->id}/objetos", ['objeto_id' => $objeto->id])->assertNotFound();
        $this->actingAs($jugador)->post("/campanyas/{$campana->id}/objetos/{$objeto->id}/entregar", ['personaje_id' => $pj->id])->assertNotFound();

        $this->actingAs($dm)->post("/campanyas/{$campana->id}/objetos/{$objeto->id}/entregar", ['personaje_id' => $pj->id])->assertRedirect();
        $this->assertSame('Martillo de trueno', $pj->equipo()->sole()->nombre);

        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")->assertOk()->assertSee('Armas y objetos')->assertSee($objeto->nombre)->assertDontSee('Ocultar a jugadores');
        $this->actingAs($dm)->patch("/campanyas/{$campana->id}/objetos/{$objeto->id}/visibilidad");
        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")->assertOk()->assertDontSee('Armas y objetos');
        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")->assertDontSee('Martillo de trueno');

        // No puede meter objetos de otra persona en su campaña
        $ajenoObjeto = $this->objeto($ajeno);
        $this->actingAs($dm)->post("/campanyas/{$campana->id}/objetos", ['objeto_id' => $ajenoObjeto->id])->assertNotFound();
    }

    public function test_las_paginas_propias_ofrecen_publicar(): void
    {
        $yo = Usuario::factory()->create();
        $this->objeto($yo);
        $this->raza($yo);

        $this->actingAs($yo)->get('/homebrew')->assertOk()->assertSee('Mis objetos y armas')->assertSee('Publicar');
        $this->actingAs($yo)->get('/homebrew/objeto/crear')->assertOk()->assertSee('Rareza');
        $this->actingAs($yo)->get('/homebrew/objeto/' . Objeto::sole()->id)->assertOk()->assertSee('Filo del alba');
        $this->actingAs($yo)->get('/feed')->assertRedirect('/tablon');
    }

    public function test_una_raza_puede_llevar_imagen_y_al_guardarla_se_copia(): void
    {
        Storage::fake('public');
        [$autor, $otro] = Usuario::factory()->count(2)->create();

        $this->actingAs($autor)->post('/homebrew/raza', [
            'nombre' => 'Sátiro', 'tamano' => 'Mediano', 'velocidad' => 9,
            'imagen' => UploadedFile::fake()->image('satiro.jpg'),
        ])->assertRedirect();
        $raza = Raza::where('creada_por', $autor->id)->sole();
        Storage::disk('public')->assertExists($raza->imagen);

        $p = $raza->publicacion()->create(['usuario_id' => $autor->id]);
        $this->actingAs($otro)->get('/tablon')->assertOk()->assertSee($raza->imagen)->assertDontSee('>Editar</a>', false);
        $this->actingAs($autor)->get('/tablon')->assertSee("/homebrew/raza/{$raza->id}");

        $this->actingAs($otro)->post("/tablon/{$p->id}/guardar");
        $copia = Raza::where('creada_por', $otro->id)->sole();
        $this->assertNotSame($raza->imagen, $copia->imagen);
        Storage::disk('public')->assertExists($copia->imagen);

        $this->actingAs($autor)->put("/homebrew/raza/{$raza->id}", [
            'nombre' => 'Sátiro', 'tamano' => 'Mediano', 'velocidad' => 9, 'quitar_imagen' => 1,
        ]);
        $this->assertNull($raza->fresh()->imagen);
        Storage::disk('public')->assertExists($copia->imagen);
    }

    public function test_una_clase_sale_como_publicacion_escrita(): void
    {
        $autor = Usuario::factory()->create();
        $clase = new Clase();
        $clase->forceFill(['nombre' => 'Artífice', 'dado_golpe' => 'd8', 'puntos_golpe_nivel_1' => 8, 'estado' => 'privada', 'creada_por' => $autor->id,
            'rasgos' => [['nivel' => 1, 'nombre' => 'Chispa', 'descripcion' => '']]])->save();
        $clase->publicacion()->create(['usuario_id' => $autor->id]);

        $this->actingAs($autor)->get('/tablon?tipo=clase')->assertOk()
            ->assertSee('tb-post', false)->assertSee('Nivel 1 · Chispa')->assertSee("/homebrew/clase/{$clase->id}");
    }

    public function test_un_arma_puede_llevar_foto_y_al_guardarla_se_copia(): void
    {
        Storage::fake('public');
        [$autor, $otro] = Usuario::factory()->count(2)->create();
        $datos = ['nombre' => 'Arco largo', 'tipo' => 'arma', 'rareza' => 'común'];

        $this->actingAs($autor)->post('/homebrew/objeto', $datos + ['imagen' => UploadedFile::fake()->image('arco.jpg')])->assertRedirect();
        $objeto = Objeto::sole();
        Storage::disk('public')->assertExists($objeto->imagen);

        $p = $objeto->publicacion()->create(['usuario_id' => $autor->id]);
        $this->actingAs($otro)->get('/tablon')->assertOk()->assertSee($objeto->imagen);
        $this->actingAs($otro)->post("/tablon/{$p->id}/guardar");
        $copia = Objeto::where('usuario_id', $otro->id)->sole();
        $this->assertNotSame($objeto->imagen, $copia->imagen);
        Storage::disk('public')->assertExists($copia->imagen);

        $this->actingAs($autor)->delete("/homebrew/objeto/{$objeto->id}");
        Storage::disk('public')->assertMissing($objeto->imagen);
        Storage::disk('public')->assertExists($copia->imagen);
    }

    public function test_un_admin_edita_lo_global_de_otros_y_el_autor_no(): void
    {
        Storage::fake('public');
        $autor = Usuario::factory()->create();
        $admin = Usuario::factory()->create(['rol' => 'admin']);
        $raza = $this->raza($autor, 'global');
        $clase = new Clase();
        $clase->forceFill(['nombre' => 'Artífice', 'dado_golpe' => 'd8', 'puntos_golpe_nivel_1' => 8, 'estado' => 'global', 'creada_por' => $autor->id,
            'tiradas_salvacion' => ['Inteligencia']])->save();
        $raza->publicacion()->create(['usuario_id' => $autor->id]);

        $this->actingAs($admin)->get('/admin/clases')->assertOk()->assertSee('Artífice')->assertSee("/homebrew/clase/{$clase->id}");
        $this->actingAs($admin)->get('/homebrew')->assertSee("/homebrew/raza/{$raza->id}");
        $this->actingAs($admin)->get('/tablon')->assertSee("/homebrew/raza/{$raza->id}");
        $this->actingAs($admin)->put("/homebrew/raza/{$raza->id}", [
            'nombre' => 'Goblin', 'tamano' => 'Pequeño', 'velocidad' => 9, 'imagen' => UploadedFile::fake()->image('g.jpg'),
        ])->assertRedirect();
        $this->assertNotNull($raza->fresh()->imagen);
        $this->assertSame('global', $raza->fresh()->estado);
        $this->assertSame($autor->id, (int) $raza->fresh()->creada_por);

        $this->actingAs($autor)->get("/homebrew/raza/{$raza->id}")->assertNotFound();
    }

    public function test_la_administracion_separa_lo_aceptado_de_lo_pendiente(): void
    {
        $admin = Usuario::factory()->create(['rol' => 'admin']);
        $this->raza($admin, 'global');

        $this->actingAs($admin)->get('/homebrew')->assertOk()->assertSeeInOrder(['Sin aceptar', 'No hay nada aquí.', 'Aceptado', 'Goblin']);
    }
}
