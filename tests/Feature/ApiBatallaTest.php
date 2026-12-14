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
        foreach (['me', 'bestiario', 'campanas'] as $ruta) {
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
}
