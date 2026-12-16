<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Raza;
use App\Models\Enemigo;
use App\Models\Estadistica;
use App\Models\Personaje;
use App\Models\Sesion;
use App\Models\Usuario;
use App\Support\ApiPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** API v1 que consume la app «Gestor de batalla» (token Bearer con Sanctum). */
class ApiBatallaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api-login');
    }

    private function dm(string $email = 'dm@example.com'): Usuario
    {
        return Usuario::factory()->create(['email' => $email, 'password' => 'secreto-largo-123']);
    }

    private function token(Usuario $u): string
    {
        return $this->postJson('/api/v1/login', ['email' => $u->email, 'password' => 'secreto-largo-123', 'device_name' => 'Tablet'])
            ->assertOk()->json('token');
    }

    private function con(string $token)
    {
        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function campana(Usuario $dm): Campana
    {
        return Campana::create(['dungeon_master_id' => $dm->id, 'nombre' => 'Barovia', 'estado' => 'activa', 'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo()]);
    }

    private function enemigo(Usuario $u, array $extra = []): Enemigo
    {
        return Enemigo::create($extra + [
            'usuario_id' => $u->id, 'nombre' => 'Zombi', 'tipo' => 'No muerto', 'tamaño' => 'Mediano',
            'clase_de_desafio' => 0.25, 'puntos_de_experiencia' => 50, 'clase_de_armadura' => 8, 'puntos_de_golpe' => '22 (3d8 + 9)',
            'velocidad' => '6 m', 'fuerza' => 13, 'destreza' => 6, 'constitucion' => 16, 'inteligencia' => 3, 'sabiduria' => 6, 'carisma' => 5,
        ]);
    }

    // ---------- autenticación ----------

    public function test_login_devuelve_un_token_con_caducidad_y_sin_datos_sensibles(): void
    {
        $dm = $this->dm();
        $r = $this->postJson('/api/v1/login', ['email' => $dm->email, 'password' => 'secreto-largo-123'])->assertOk();

        $this->assertNotEmpty($r->json('token'));
        $this->assertSame(['id' => $dm->id, 'nombre' => $dm->nombre], $r->json('usuario'));
        $this->assertStringNotContainsString('password', $r->getContent());
        $this->assertStringNotContainsString($dm->email, $r->getContent());
        $this->assertTrue(\Carbon\Carbon::parse($r->json('expira'))->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_credenciales_incorrectas_dan_401_sin_distinguir_si_el_correo_existe(): void
    {
        $dm = $this->dm();
        $malPass = $this->postJson('/api/v1/login', ['email' => $dm->email, 'password' => 'nope'])->assertStatus(401);
        $noExiste = $this->postJson('/api/v1/login', ['email' => 'nadie@example.com', 'password' => 'nope'])->assertStatus(401);
        $this->assertSame($malPass->json(), $noExiste->json());
    }

    public function test_el_login_se_limita_a_cinco_intentos_por_minuto(): void
    {
        $dm = $this->dm();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => $dm->email, 'password' => 'mal'])->assertStatus(401);
        }
        $this->postJson('/api/v1/login', ['email' => $dm->email, 'password' => 'secreto-largo-123'])->assertStatus(429);
    }

    public function test_sin_token_o_con_token_falso_no_se_accede(): void
    {
        foreach (['me', 'bestiario', 'personajes', 'campanas'] as $ruta) {
            $this->getJson("/api/v1/{$ruta}")->assertUnauthorized();
        }
        $this->con('1|inventado')->getJson('/api/v1/bestiario')->assertUnauthorized();
    }

    public function test_la_sesion_por_cookie_de_la_web_no_vale_para_la_api(): void
    {
        $dm = $this->dm();
        $this->actingAs($dm)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_logout_revoca_solo_ese_token(): void
    {
        $dm = $this->dm();
        $a = $this->token($dm);
        $b = $this->token($dm);

        $this->con($a)->postJson('/api/v1/logout')->assertOk();
        $this->assertSame(1, $dm->tokens()->count());

        // La guardia de Sanctum guarda en memoria al usuario ya autenticado: se olvida entre peticiones.
        $this->app['auth']->forgetGuards();
        $this->con($a)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->con($b)->getJson('/api/v1/me')->assertOk()->assertJson(['id' => $dm->id]);
    }

    public function test_un_token_caducado_no_sirve(): void
    {
        $dm = $this->dm();
        $this->token($dm);
        $dm->tokens()->update(['expires_at' => now()->subMinute()]);
        $plain = $dm->createToken('x', ['dm-battle'], now()->subMinute())->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->con($plain)->getJson('/api/v1/me')->assertUnauthorized();
    }

    // ---------- datos ----------

    public function test_personajes_incluye_los_propios_y_los_de_mis_campanas_y_no_los_ajenos(): void
    {
        $dm = $this->dm();
        $otro = $this->dm('otro@example.com');
        $camp = $this->campana($dm);
        $base = [
            'raza_id' => Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano'])->id,
            'clase_id' => Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10])->id,
        ];
        Personaje::create($base + ['usuario_id' => $dm->id, 'nombre' => 'Mercader Orlo', 'nivel' => 1]);
        $deJugador = Personaje::create($base + ['usuario_id' => $otro->id, 'nombre' => 'Thordak', 'nivel' => 3]);
        $camp->personajes()->attach($deJugador->id);
        Personaje::create($base + ['usuario_id' => $otro->id, 'nombre' => 'Ajeno', 'nivel' => 1]);

        $json = $this->con($this->token($dm))->getJson('/api/v1/personajes')->assertOk()->json('personajes');

        $this->assertSame(['Mercader Orlo', 'Thordak'], array_column($json, 'nombre'));
        $porNombre = array_column($json, null, 'nombre');
        $this->assertNull($porNombre['Mercader Orlo']['campana_id']);
        $this->assertSame($camp->id, $porNombre['Thordak']['campana_id']);
    }

    public function test_el_bestiario_solo_incluye_enemigos_propios_con_pg_numericos(): void
    {
        $dm = $this->dm();
        $this->enemigo($dm);
        $this->enemigo($dm, ['nombre' => 'Dragón', 'puntos_de_golpe' => '5d8+10', 'clase_de_desafio' => 10, 'es_boss' => true]);
        $this->enemigo($this->dm('otro@example.com'), ['nombre' => 'Ajeno']);

        $json = $this->con($this->token($dm))->getJson('/api/v1/bestiario')->assertOk()->json();
        $porNombre = collect($json['enemigos'])->keyBy('nombre');

        $this->assertEqualsCanonicalizing(['Zombi', 'Dragón'], $porNombre->keys()->all());
        $this->assertSame(22, $porNombre['Zombi']['pg']);
        $this->assertSame('22 (3d8 + 9)', $porNombre['Zombi']['pg_texto']);
        $this->assertSame(8, $porNombre['Zombi']['ca']);
        $this->assertSame(-2, $porNombre['Zombi']['iniciativa']);
        $this->assertSame('1/4', $porNombre['Zombi']['cr']);
        $this->assertSame(32, $porNombre['Dragón']['pg']);      // 5d8 de media (22) + 10
        $this->assertTrue($porNombre['Dragón']['es_boss']);
        $this->assertNull($porNombre['Zombi']['imagen_url']);
        $this->assertArrayNotHasKey('usuario_id', $porNombre['Zombi']);
    }

    public function test_la_ficha_de_una_campana_trae_personajes_enemigos_y_sesiones(): void
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']);
        $clase = Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]);
        $pj = Personaje::create(['usuario_id' => $dm->id, 'nombre' => 'Thordak', 'nivel' => 3, 'raza_id' => $raza->id, 'clase_id' => $clase->id,
            'historia' => 'Secreto del jugador']);
        Estadistica::create(['personaje_id' => $pj->id, 'pg_maximos' => 34, 'pg_actuales' => 20, 'pg_temporales' => 3, 'clase_de_armadura' => 17, 'destreza' => 14]);
        $camp->personajes()->attach($pj->id);
        $camp->enemigos()->attach($this->enemigo($dm)->id, ['visible_jugadores' => true, 'notas_dm' => 'Sale por la puerta norte']);
        $camp->sesiones()->create(['titulo' => 'Sesión 1', 'numero_sesion' => 1, 'estado' => 'completada', 'resumen' => 'Texto']);

        $json = $this->con($this->token($dm))->getJson("/api/v1/campanas/{$camp->id}")->assertOk()->json();

        $this->assertSame('Thordak', $json['personajes'][0]['nombre']);
        $this->assertSame(['pg_actuales' => 20, 'pg_maximos' => 34, 'pg_temporales' => 3, 'ca' => 17, 'iniciativa' => 2],
            collect($json['personajes'][0])->only(['pg_actuales', 'pg_maximos', 'pg_temporales', 'ca', 'iniciativa'])->all());
        $this->assertSame('Sale por la puerta norte', $json['enemigos'][0]['notas_dm']);
        $this->assertTrue($json['enemigos'][0]['visible_jugadores']);
        $this->assertTrue($json['sesiones'][0]['tiene_resumen']);
        $this->assertArrayNotHasKey('resumen', $json['sesiones'][0]);   // el texto no viaja en la ficha
        $this->assertStringNotContainsString('Secreto del jugador', json_encode($json));   // la historia no viaja
        $this->assertSame(['Guerrero', 'Enano', 3], [$json['personajes'][0]['clase'], $json['personajes'][0]['raza'], $json['personajes'][0]['nivel']]);
    }

    public function test_una_campana_ajena_responde_404_y_no_se_puede_escribir_en_ella(): void
    {
        $dm = $this->dm();
        $ajena = $this->campana($this->dm('otro@example.com'));
        $sesion = $ajena->sesiones()->create(['titulo' => 'S1', 'numero_sesion' => 1, 'estado' => 'planificada', 'resumen' => 'Privado']);
        $t = $this->token($dm);

        $this->con($t)->getJson("/api/v1/campanas/{$ajena->id}")->assertNotFound();
        $this->con($t)->postJson("/api/v1/campanas/{$ajena->id}/sesiones", ['resumen' => 'x'])->assertNotFound();
        $this->con($t)->postJson("/api/v1/campanas/{$ajena->id}/sesiones/{$sesion->id}/cronica", ['texto' => 'x'])->assertNotFound();
        $this->assertSame('Privado', $sesion->fresh()->resumen);
        $this->assertSame(1, $ajena->sesiones()->count());
        $this->assertCount(0, $this->con($t)->getJson('/api/v1/campanas')->json('campanas'));
    }

    // ---------- crónica → sesiones ----------

    public function test_la_cronica_crea_una_sesion_completada_con_el_siguiente_numero(): void
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $camp->sesiones()->create(['titulo' => 'S4', 'numero_sesion' => 4, 'estado' => 'completada']);

        $r = $this->con($this->token($dm))->postJson("/api/v1/campanas/{$camp->id}/sesiones", [
            'resumen' => "Ronda 1: Thordak ataca.\nRonda 2: cae el goblin.", 'duracion_minutos' => 45,
        ])->assertCreated();

        $this->assertSame(5, $r->json('numero_sesion'));
        $this->assertSame('completada', $r->json('estado'));
        $this->assertSame(45, $r->json('duracion_minutos'));
        $this->assertStringStartsWith('Combate del ', $r->json('titulo'));
        $this->assertSame("Ronda 1: Thordak ataca.\nRonda 2: cae el goblin.", Sesion::find($r->json('id'))->resumen);
    }

    public function test_anexar_conserva_el_resumen_del_dm_y_reemplazar_lo_sustituye(): void
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $s = $camp->sesiones()->create(['titulo' => 'S1', 'numero_sesion' => 1, 'estado' => 'planificada', 'resumen' => 'Notas del DM.']);
        $t = $this->token($dm);

        $this->con($t)->postJson("/api/v1/campanas/{$camp->id}/sesiones/{$s->id}/cronica", ['texto' => 'Crónica del combate.'])->assertOk();
        $s->refresh();
        $this->assertSame("Notas del DM.\n\n---\n\nCrónica del combate.", $s->resumen);
        $this->assertSame('completada', $s->estado);

        $this->con($t)->postJson("/api/v1/campanas/{$camp->id}/sesiones/{$s->id}/cronica", ['texto' => 'Nueva.', 'modo' => 'reemplazar'])->assertOk();
        $this->assertSame('Nueva.', $s->fresh()->resumen);
    }

    public function test_una_sesion_cancelada_sigue_cancelada(): void
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $s = $camp->sesiones()->create(['titulo' => 'S1', 'numero_sesion' => 1, 'estado' => 'cancelada']);

        $this->con($this->token($dm))->postJson("/api/v1/campanas/{$camp->id}/sesiones/{$s->id}/cronica", ['texto' => 'x'])->assertOk();
        $this->assertSame('cancelada', $s->fresh()->estado);
    }

    public function test_la_validacion_rechaza_resumenes_vacios_enormes_y_duraciones_absurdas(): void
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $t = $this->token($dm);
        $url = "/api/v1/campanas/{$camp->id}/sesiones";

        $this->con($t)->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('resumen');
        $this->con($t)->postJson($url, ['resumen' => str_repeat('a', 60001)])->assertUnprocessable();
        $this->con($t)->postJson($url, ['resumen' => 'ok', 'duracion_minutos' => 99999])->assertUnprocessable();
        $this->assertSame(0, $camp->sesiones()->count());

        // Anexar no puede superar el tope del resumen completo.
        $s = $camp->sesiones()->create(['titulo' => 'S1', 'numero_sesion' => 1, 'estado' => 'planificada', 'resumen' => str_repeat('a', 59990)]);
        $this->con($t)->postJson("$url/{$s->id}/cronica", ['texto' => str_repeat('b', 100)])->assertUnprocessable()->assertJsonValidationErrors('texto');
        $this->assertSame(59990, mb_strlen($s->fresh()->resumen));
    }

    // ---------- CORS ----------

    public function test_cors_sin_configurar_no_permite_ningun_origen(): void
    {
        config(['cors.allowed_origins' => []]);
        $r = $this->call('OPTIONS', '/api/v1/bestiario', [], [], [], [
            'HTTP_ORIGIN' => 'https://cualquiera.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $this->assertNull($r->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_cors_solo_permite_los_origenes_configurados(): void
    {
        config(['cors.allowed_origins' => ['https://batalla.ejemplo.com']]);

        $ok = $this->call('OPTIONS', '/api/v1/bestiario', [], [], [], [
            'HTTP_ORIGIN' => 'https://batalla.ejemplo.com', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ]);
        $this->assertSame('https://batalla.ejemplo.com', $ok->headers->get('Access-Control-Allow-Origin'));

        // El preflight del PUT de los PG finales tiene que pasar: sin PUT en allowed_methods el navegador lo bloquearía.
        $put = $this->call('OPTIONS', '/api/v1/campanas/1/personajes/pg', [], [], [], [
            'HTTP_ORIGIN' => 'https://batalla.ejemplo.com', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'PUT',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);
        $this->assertContains('PUT', array_map('trim', explode(',', (string) $put->headers->get('Access-Control-Allow-Methods'))));

        $mal = $this->call('OPTIONS', '/api/v1/bestiario', [], [], [], [
            'HTTP_ORIGIN' => 'https://malo.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        // Con un único origen permitido la cabecera lleva siempre ese origen: el navegador rechaza al que no coincide.
        $this->assertNotSame('https://malo.example', $mal->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotContains('*', [$mal->headers->get('Access-Control-Allow-Origin')]);
    }

    // ---------- presentador ----------

    public function test_pg_medios_interpreta_los_formatos_del_bestiario(): void
    {
        $this->assertSame(22, ApiPresenter::pgMedios('22 (3d8 + 9)'));
        $this->assertSame(7, ApiPresenter::pgMedios('7'));
        $this->assertSame(32, ApiPresenter::pgMedios('5d8+10'));
        $this->assertSame(9, ApiPresenter::pgMedios('2d8 + 0'));     // 2·9/2 = 9
        $this->assertSame(8, ApiPresenter::pgMedios('4d6 - 6'));     // 14 − 6
        $this->assertSame(1, ApiPresenter::pgMedios('1d4 - 9'));     // nunca menos de 1
        $this->assertSame(1, ApiPresenter::pgMedios('texto raro'));
        $this->assertSame(1, ApiPresenter::pgMedios(null));
    }

    // ---------- PG finales → ficha ----------

    /** @return array{0: Usuario, 1: Campana, 2: Personaje, 3: string} */
    private function campanaConPj(array $est = []): array
    {
        $dm = $this->dm();
        $camp = $this->campana($dm);
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']);
        $clase = Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]);
        $pj = Personaje::create(['usuario_id' => $dm->id, 'nombre' => 'Thordak', 'nivel' => 3, 'raza_id' => $raza->id, 'clase_id' => $clase->id]);
        Estadistica::create($est + ['personaje_id' => $pj->id, 'pg_maximos' => 34, 'pg_actuales' => 34, 'pg_temporales' => 0, 'clase_de_armadura' => 17, 'destreza' => 14]);
        $camp->personajes()->attach($pj->id);

        return [$dm, $camp, $pj, $this->token($dm)];
    }

    public function test_guarda_los_pg_finales_en_la_ficha_y_devuelve_antes_y_despues(): void
    {
        [, $camp, $pj, $t] = $this->campanaConPj();

        $r = $this->con($t)->putJson("/api/v1/campanas/{$camp->id}/personajes/pg", ['personajes' => [['id' => $pj->id, 'pg_actuales' => 12, 'pg_temporales' => 4]]])->assertOk();

        $this->assertSame(['pg_actuales' => 34, 'pg_temporales' => 0], $r->json('cambios.0.antes'));
        $this->assertSame(['pg_actuales' => 12, 'pg_temporales' => 4], $r->json('cambios.0.despues'));
        $e = $pj->fresh()->estadisticas;
        $this->assertSame([12, 4, 34], [$e->pg_actuales, $e->pg_temporales, $e->pg_maximos]);
    }

    public function test_no_sube_los_pg_por_encima_del_maximo_ni_toca_otros_campos(): void
    {
        [, $camp, $pj, $t] = $this->campanaConPj();

        $this->con($t)->putJson("/api/v1/campanas/{$camp->id}/personajes/pg", ['personajes' => [['id' => $pj->id, 'pg_actuales' => 500]]])->assertOk();

        $e = $pj->fresh()->estadisticas;
        $this->assertSame(34, $e->pg_actuales);
        $this->assertSame(17, $e->clase_de_armadura);
        $this->assertSame(0, $e->pg_temporales); // sin temporales en la petición se conservan
    }

    public function test_un_personaje_ajeno_a_la_campana_rechaza_todo_sin_guardar_nada(): void
    {
        [$dm, $camp, $pj, $t] = $this->campanaConPj();
        $otro = Personaje::create(['usuario_id' => $dm->id, 'nombre' => 'Fuera', 'nivel' => 1, 'raza_id' => $pj->raza_id, 'clase_id' => $pj->clase_id]);
        Estadistica::create(['personaje_id' => $otro->id, 'pg_maximos' => 10, 'pg_actuales' => 10, 'pg_temporales' => 0, 'clase_de_armadura' => 10]);

        $this->con($t)->putJson("/api/v1/campanas/{$camp->id}/personajes/pg", ['personajes' => [
            ['id' => $pj->id, 'pg_actuales' => 1], ['id' => $otro->id, 'pg_actuales' => 1],
        ]])->assertStatus(422);

        $this->assertSame(34, $pj->fresh()->estadisticas->pg_actuales);
        $this->assertSame(10, $otro->fresh()->estadisticas->pg_actuales);
    }

    public function test_solo_el_dm_de_la_campana_puede_escribir_pg(): void
    {
        [, $camp, $pj] = $this->campanaConPj();
        $intruso = $this->token($this->dm('otro@example.com'));

        $this->con($intruso)->putJson("/api/v1/campanas/{$camp->id}/personajes/pg", ['personajes' => [['id' => $pj->id, 'pg_actuales' => 1]]])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withoutHeader('Authorization')->putJson("/api/v1/campanas/{$camp->id}/personajes/pg", ['personajes' => []])->assertUnauthorized();
        $this->assertSame(34, $pj->fresh()->estadisticas->pg_actuales);
    }

    public function test_valida_la_entrada_y_avisa_de_personajes_sin_estadisticas(): void
    {
        [$dm, $camp, $pj, $t] = $this->campanaConPj();
        $url = "/api/v1/campanas/{$camp->id}/personajes/pg";

        $this->con($t)->putJson($url, ['personajes' => [['id' => $pj->id, 'pg_actuales' => -1]]])->assertStatus(422);
        $this->con($t)->putJson($url, ['personajes' => [['id' => $pj->id, 'pg_actuales' => 'mucho']]])->assertStatus(422);
        $this->con($t)->putJson($url, ['personajes' => [['id' => $pj->id, 'pg_actuales' => 1], ['id' => $pj->id, 'pg_actuales' => 2]]])->assertStatus(422);
        $this->con($t)->putJson($url, ['personajes' => []])->assertStatus(422);

        $sin = Personaje::create(['usuario_id' => $dm->id, 'nombre' => 'Sin hoja', 'nivel' => 1, 'raza_id' => $pj->raza_id, 'clase_id' => $pj->clase_id]);
        $camp->personajes()->attach($sin->id);
        $r = $this->con($t)->putJson($url, ['personajes' => [['id' => $sin->id, 'pg_actuales' => 3]]])->assertOk();
        $this->assertSame([$sin->id], $r->json('sin_ficha'));
        $this->assertSame([], $r->json('cambios'));
    }

    public function test_la_ficha_trae_ataques_y_rasgos_aunque_se_guarden_de_formas_distintas(): void
    {
        $dm = $this->dm();
        $this->enemigo($dm, [
            'nombre' => 'Ogro',
            'rasgos_especiales' => json_encode('Olfato agudo.'),
            'acciones' => json_encode([['nombre' => 'Maza', 'descripcion' => '+6 al ataque, 2d8+4 contundente']]),
            'reacciones' => json_encode(''),
        ]);

        $e = $this->con($this->token($dm))->getJson('/api/v1/bestiario')->assertOk()->json('enemigos.0');
        $secciones = array_column($e['ficha'], 'x', 't');
        $this->assertSame('Olfato agudo.', $secciones['Rasgos especiales']);
        $this->assertSame('Maza. +6 al ataque, 2d8+4 contundente', $secciones['Acciones']);
        $this->assertArrayNotHasKey('Reacciones', $secciones);
    }

    public function test_la_ficha_del_personaje_trae_todas_sus_estadisticas_con_los_bonificadores_sumados(): void
    {
        $dm = $this->dm();
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']);
        $clase = Clase::create(['nombre' => 'Bárbaro', 'dado_golpe' => 'd12', 'puntos_golpe_nivel_1' => 12]);
        // Nivel 4: competencia +2. FUE 17 (+3), DES 12 (+1), CON 15 (+2), INT 8 (-1), SAB 12 (+1), CAR 10 (+0).
        $pj = Personaje::create(['usuario_id' => $dm->id, 'nombre' => 'Okombo', 'nivel' => 4, 'raza_id' => $raza->id, 'clase_id' => $clase->id,
            'competencias_salvaciones' => json_encode(['fuerza', 'constitucion']),
            'competencias_habilidades' => json_encode(['Atletismo', 'Percepción']),
            'idiomas' => 'Común, Enano']);
        Estadistica::create(['personaje_id' => $pj->id, 'pg_maximos' => 40, 'pg_actuales' => 40, 'pg_temporales' => 0, 'clase_de_armadura' => 15,
            'fuerza' => 17, 'destreza' => 12, 'constitucion' => 15, 'inteligencia' => 8, 'sabiduria' => 12, 'carisma' => 10, 'bonus_competencia' => 2]);

        $p = $this->con($this->token($dm))->getJson('/api/v1/personajes')->assertOk()->json('personajes.0');
        $s = array_column($p['ficha'], 'x', 't');

        $this->assertSame('FUE 17 (+3) · DES 12 (+1) · CON 15 (+2) · INT 8 (-1) · SAB 12 (+1) · CAR 10 (+0)', $s['Características']);
        // Competente = modificador + competencia: FUE +3+2 = +5, CON +2+2 = +4; el resto, solo el modificador.
        $this->assertSame('Fue +5* · Des +1 · Con +4* · Int -1 · Sab +1 · Car +0', $s['Salvaciones (* competente)']);
        $this->assertStringContainsString('Atletismo +5*', $s['Habilidades (* competente)']);
        $this->assertStringContainsString('Percepción +3*', $s['Habilidades (* competente)']);
        $this->assertStringContainsString('Sigilo +1', $s['Habilidades (* competente)']);
        $this->assertStringContainsString('Arcana -1', $s['Habilidades (* competente)']);
        $this->assertStringContainsString('CA 15', $s['Combate']);
        $this->assertStringContainsString('Competencia +2', $s['Combate']);
        $this->assertSame('Común, Enano', $s['Idiomas']);
    }

    public function test_el_texto_se_normaliza_y_se_acota(): void
    {
        $this->assertNull(ApiPresenter::texto(null));
        $this->assertNull(ApiPresenter::texto('   '));
        $this->assertSame("a\nb", ApiPresenter::texto(json_encode(['a', 'b'])));
        $this->assertSame(10, mb_strlen(ApiPresenter::texto(str_repeat('x', 50), 10)));
        $this->assertSame("Espada +5 · 1d8", ApiPresenter::ataques(json_encode([['nombre' => 'Espada', 'bonificador' => '+5', 'daño' => '1d8'], ['nombre' => '']])));
    }

    public function test_login_con_datos_de_tipo_raro_da_422_y_no_error_de_servidor(): void
    {
        foreach ([['email' => ['x'], 'password' => 'a'], ['email' => (object) ['a' => 1], 'password' => 'a'], ['email' => 'a@b.es', 'password' => ['x']]] as $datos) {
            $this->postJson('/api/v1/login', $datos)->assertStatus(422);
        }
    }
}
