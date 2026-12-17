<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Biblioteca del DM: carpetas y elementos guardados desde la app, cada uno solo para su dueño. */
class ApiBibliotecaTest extends TestCase
{
    use RefreshDatabase;

    private function dm(): array
    {
        $u = Usuario::factory()->create();

        return [$u, ['Authorization' => 'Bearer '.$u->createToken('Tablet')->plainTextToken]];
    }

    private function datos(string $extra = ''): string
    {
        return json_encode(['app' => 'dfd-battle', 'version' => 1, 'scope' => 'all', 'images' => [], 'nota' => $extra]);
    }

    public function test_sin_migrar_avisa_en_vez_de_dar_error_500(): void
    {
        [, $h] = $this->dm();
        Schema::drop('biblioteca_elementos');
        $this->withHeaders($h)->getJson('/api/v1/biblioteca')->assertStatus(503)->assertJsonPath('message', fn ($m) => str_contains($m, 'php artisan migrate'));
    }

    public function test_la_miniatura_se_guarda_se_lista_y_se_valida(): void
    {
        [, $h] = $this->dm();
        $mini = 'data:image/webp;base64,UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=';
        $id = $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'Cueva', 'datos' => $this->datos(), 'miniatura' => $mini])
            ->assertCreated()->assertJsonPath('elemento.miniatura', $mini)->json('elemento.id');
        $this->withHeaders($h)->getJson('/api/v1/biblioteca')->assertOk()->assertJsonPath('elementos.0.miniatura', $mini);
        $this->withHeaders($h)->putJson("/api/v1/biblioteca/elementos/$id", ['miniatura' => null])->assertOk()->assertJsonPath('elemento.miniatura', null);
        // Nada que no sea una imagen en data URL.
        $this->withHeaders($h)->putJson("/api/v1/biblioteca/elementos/$id", ['miniatura' => 'javascript:alert(1)'])->assertStatus(422);
        $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'x', 'datos' => $this->datos(), 'miniatura' => 'data:image/svg+xml;base64,PHN2Zz4='])->assertStatus(422);
    }

    public function test_sin_la_columna_de_miniatura_todo_sigue_funcionando(): void
    {
        [, $h] = $this->dm();
        Schema::table('biblioteca_elementos', fn ($t) => $t->dropColumn('miniatura'));
        $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'Cueva', 'datos' => $this->datos(), 'miniatura' => 'data:image/png;base64,AAAA'])
            ->assertCreated()->assertJsonPath('elemento.miniatura', null);
        $this->withHeaders($h)->getJson('/api/v1/biblioteca')->assertOk()->assertJsonCount(1, 'elementos');
    }

    public function test_sin_sesion_no_hay_biblioteca(): void
    {
        $this->getJson('/api/v1/biblioteca')->assertUnauthorized();
    }

    public function test_flujo_carpeta_guardar_abrir_mover_renombrar_y_borrar(): void
    {
        [$u, $h] = $this->dm();
        $camp = Campana::create(['dungeon_master_id' => $u->id, 'nombre' => 'Barovia', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);

        $this->withHeaders($h)->getJson('/api/v1/biblioteca')->assertOk()
            ->assertJson(['carpetas' => [], 'elementos' => [], 'campanas' => [['id' => $camp->id, 'nombre' => 'Barovia']]]);

        $carpeta = $this->withHeaders($h)->postJson('/api/v1/biblioteca/carpetas', ['nombre' => ' Sesión 1 ', 'campana_id' => $camp->id])
            ->assertCreated()->assertJsonPath('carpeta.nombre', 'Sesión 1')->assertJsonPath('carpeta.campana', 'Barovia')->json('carpeta.id');

        $id = $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', [
            'tipo' => 'partida', 'nombre' => 'La cripta', 'resumen' => '3 combatientes · 1 mapa', 'carpeta_id' => $carpeta, 'datos' => $this->datos(),
        ])->assertCreated()->assertJsonPath('elemento.carpeta_id', $carpeta)->json('elemento.id');

        // La lista no trae los datos; abrir el elemento sí.
        $lista = $this->withHeaders($h)->getJson('/api/v1/biblioteca')->assertOk()->json('elementos');
        $this->assertCount(1, $lista);
        $this->assertArrayNotHasKey('datos', $lista[0]);
        $this->assertSame($this->datos(), $this->withHeaders($h)->getJson("/api/v1/biblioteca/elementos/$id")->assertOk()->json('elemento.datos'));

        // Guardar encima, renombrar y sacar de la carpeta.
        $this->withHeaders($h)->putJson("/api/v1/biblioteca/elementos/$id", ['nombre' => 'La cripta (fin)', 'carpeta_id' => null, 'datos' => $this->datos('v2')])
            ->assertOk()->assertJsonPath('elemento.nombre', 'La cripta (fin)')->assertJsonPath('elemento.carpeta_id', null);
        $this->assertStringContainsString('v2', $this->withHeaders($h)->getJson("/api/v1/biblioteca/elementos/$id")->json('elemento.datos'));

        // Borrar la carpeta no borra lo que había dentro (salvo que se pida).
        $this->withHeaders($h)->putJson("/api/v1/biblioteca/elementos/$id", ['carpeta_id' => $carpeta])->assertOk();
        $this->withHeaders($h)->deleteJson("/api/v1/biblioteca/carpetas/$carpeta")->assertNoContent();
        $this->withHeaders($h)->getJson("/api/v1/biblioteca/elementos/$id")->assertOk()->assertJsonPath('elemento.carpeta_id', null);

        $this->withHeaders($h)->deleteJson("/api/v1/biblioteca/elementos/$id")->assertNoContent();
        $this->withHeaders($h)->getJson("/api/v1/biblioteca/elementos/$id")->assertNotFound();
    }

    public function test_borrar_carpeta_con_contenido(): void
    {
        [, $h] = $this->dm();
        $c = $this->withHeaders($h)->postJson('/api/v1/biblioteca/carpetas', ['nombre' => 'Mapas'])->json('carpeta.id');
        $id = $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'Cueva', 'carpeta_id' => $c, 'datos' => $this->datos()])->json('elemento.id');
        $this->withHeaders($h)->deleteJson("/api/v1/biblioteca/carpetas/$c?con_contenido=1")->assertNoContent();
        $this->withHeaders($h)->getJson("/api/v1/biblioteca/elementos/$id")->assertNotFound();
    }

    public function test_cada_dm_solo_ve_y_toca_lo_suyo(): void
    {
        [$a, $ha] = $this->dm();
        [, $hb] = $this->dm();
        $ajena = Campana::create(['dungeon_master_id' => $a->id, 'nombre' => 'Ajena', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
        $c = $this->withHeaders($ha)->postJson('/api/v1/biblioteca/carpetas', ['nombre' => 'Mía'])->json('carpeta.id');
        $id = $this->withHeaders($ha)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'Cueva', 'datos' => $this->datos()])->json('elemento.id');
        // El guard recuerda al usuario entre peticiones del mismo test: se olvida para que cuente el token de B.
        $this->app['auth']->forgetGuards();

        $this->withHeaders($hb)->getJson('/api/v1/biblioteca')->assertOk()->assertJsonCount(0, 'carpetas')->assertJsonCount(0, 'elementos')->assertJsonCount(0, 'campanas');
        $this->withHeaders($hb)->getJson("/api/v1/biblioteca/elementos/$id")->assertNotFound();
        $this->withHeaders($hb)->putJson("/api/v1/biblioteca/elementos/$id", ['nombre' => 'x'])->assertNotFound();
        $this->withHeaders($hb)->deleteJson("/api/v1/biblioteca/elementos/$id")->assertNotFound();
        $this->withHeaders($hb)->deleteJson("/api/v1/biblioteca/carpetas/$c")->assertNotFound();
        // No puede meter cosas en una carpeta ajena ni ligar su carpeta a una campaña ajena.
        $this->withHeaders($hb)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'x', 'carpeta_id' => $c, 'datos' => $this->datos()])->assertNotFound();
        $this->withHeaders($hb)->postJson('/api/v1/biblioteca/carpetas', ['nombre' => 'x', 'campana_id' => $ajena->id])->assertStatus(422);
    }

    public function test_rechaza_datos_que_no_son_de_la_app_y_tipos_desconocidos(): void
    {
        [, $h] = $this->dm();
        $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'x', 'datos' => '{"app":"otra"}'])->assertStatus(422);
        $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'mapa', 'nombre' => 'x', 'datos' => 'no es json'])->assertStatus(422);
        $this->withHeaders($h)->postJson('/api/v1/biblioteca/elementos', ['tipo' => 'virus', 'nombre' => 'x', 'datos' => $this->datos()])->assertStatus(422);
    }
}
