<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Códigos de emparejamiento: mostrar la batalla en otro dispositivo (la tele, un portátil). */
class ApiEmparejamientoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api-login');
    }

    private function dm(string $email = 'dm@example.com'): string
    {
        $u = Usuario::factory()->create(['email' => $email, 'password' => 'secreto-largo-123']);

        return $this->postJson('/api/v1/login', ['email' => $u->email, 'password' => 'secreto-largo-123', 'device_name' => 'Tablet'])
            ->assertOk()->json('token');
    }

    private function con(string $token)
    {
        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_crear_un_codigo_exige_sesion(): void
    {
        $this->postJson('/api/v1/pair', ['offer' => 'x'])->assertUnauthorized();
        $this->getJson('/api/v1/pair/ABCD2345/answer')->assertUnauthorized();
    }

    public function test_flujo_completo_oferta_respuesta(): void
    {
        $t = $this->dm();
        $r = $this->con($t)->postJson('/api/v1/pair', ['offer' => 'OFERTA-SDP'])->assertCreated();
        $codigo = $r->json('code');
        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{8}$/', $codigo);
        $this->assertSame(600, $r->json('expires_in'));

        // El otro dispositivo (sin sesión) recoge la oferta, también si teclea el código en minúsculas.
        $this->getJson('/api/v1/pair/'.strtolower($codigo))->assertOk()->assertJson(['offer' => 'OFERTA-SDP']);
        // Aún no hay respuesta.
        $this->con($t)->getJson("/api/v1/pair/$codigo/answer")->assertOk()->assertJson(['answer' => null]);
        // Deja su respuesta.
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => 'RESPUESTA-SDP'])->assertNoContent();
        // El DM la recoge y el código se borra.
        $this->con($t)->getJson("/api/v1/pair/$codigo/answer")->assertOk()->assertJson(['answer' => 'RESPUESTA-SDP']);
        $this->con($t)->getJson("/api/v1/pair/$codigo/answer")->assertNotFound();
        $this->assertDatabaseCount('emparejamientos', 0);
    }

    public function test_un_codigo_es_de_un_solo_uso(): void
    {
        $t = $this->dm();
        $codigo = $this->con($t)->postJson('/api/v1/pair', ['offer' => 'O'])->json('code');
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => 'A1'])->assertNoContent();
        // Ya respondido: no se puede volver a leer la oferta ni responder otra vez.
        $this->getJson("/api/v1/pair/$codigo")->assertNotFound();
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => 'A2'])->assertNotFound();
        $this->con($t)->getJson("/api/v1/pair/$codigo/answer")->assertJson(['answer' => 'A1']);
    }

    public function test_caduca_a_los_diez_minutos(): void
    {
        $t = $this->dm();
        $codigo = $this->con($t)->postJson('/api/v1/pair', ['offer' => 'O'])->json('code');
        $this->travel(11)->minutes();
        $this->getJson("/api/v1/pair/$codigo")->assertNotFound()->assertJson(['message' => 'Código no válido o caducado.']);
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => 'A'])->assertNotFound();
        $this->con($t)->getJson("/api/v1/pair/$codigo/answer")->assertNotFound();
    }

    public function test_codigos_inventados_o_mal_formados_dan_404(): void
    {
        $this->getJson('/api/v1/pair/ZZZZZZZZ')->assertNotFound();
        $this->getJson('/api/v1/pair/corto')->assertNotFound();
        $this->getJson('/api/v1/pair/'.str_repeat('A', 40))->assertNotFound();
        $this->getJson('/api/v1/pair/ABCD0O1I')->assertNotFound(); // caracteres que no se usan (0, O, 1, I)
        $this->postJson('/api/v1/pair/ZZZZZZZZ/answer', ['answer' => 'x'])->assertNotFound();
    }

    public function test_solo_el_creador_recoge_la_respuesta(): void
    {
        $a = $this->dm('a@example.com');
        $b = $this->dm('b@example.com');
        $codigo = $this->con($a)->postJson('/api/v1/pair', ['offer' => 'O'])->json('code');
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => 'A'])->assertNoContent();
        $this->app['auth']->forgetGuards(); // el guard recuerda al usuario entre peticiones de un mismo test
        $this->con($b)->getJson("/api/v1/pair/$codigo/answer")->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->con($a)->getJson("/api/v1/pair/$codigo/answer")->assertOk()->assertJson(['answer' => 'A']);
    }

    public function test_validacion_de_tamano_y_campos(): void
    {
        $t = $this->dm();
        $this->con($t)->postJson('/api/v1/pair', [])->assertUnprocessable();
        $this->con($t)->postJson('/api/v1/pair', ['offer' => str_repeat('x', 30001)])->assertUnprocessable();
        $this->con($t)->postJson('/api/v1/pair', ['offer' => ['no' => 'texto']])->assertUnprocessable();
        $codigo = $this->con($t)->postJson('/api/v1/pair', ['offer' => 'O'])->json('code');
        $this->postJson("/api/v1/pair/$codigo/answer", [])->assertUnprocessable();
        $this->postJson("/api/v1/pair/$codigo/answer", ['answer' => str_repeat('x', 30001)])->assertUnprocessable();
    }

    public function test_limite_de_codigos_vivos_por_usuario_y_limpieza(): void
    {
        $t = $this->dm();
        $primero = $this->con($t)->postJson('/api/v1/pair', ['offer' => 'O0'])->json('code');
        for ($i = 1; $i < 7; $i++) {
            $this->con($t)->postJson('/api/v1/pair', ['offer' => "O$i"])->assertCreated();
        }
        $this->assertSame(5, DB::table('emparejamientos')->count());
        $this->getJson("/api/v1/pair/$primero")->assertNotFound(); // el más antiguo se descartó
        // Los caducados se limpian al crear uno nuevo.
        $this->travel(11)->minutes();
        $this->con($t)->postJson('/api/v1/pair', ['offer' => 'nuevo'])->assertCreated();
        $this->assertSame(1, DB::table('emparejamientos')->count());
    }

    public function test_limite_de_intentos_sin_sesion(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->getJson('/api/v1/pair/ZZZZZZZZ')->assertNotFound();
        }
        $this->getJson('/api/v1/pair/ZZZZZZZZ')->assertStatus(429);
    }

    public function test_cors_permite_la_app_configurada(): void
    {
        config(['cors.allowed_origins' => ['https://batalla.ejemplo.com']]);
        $this->call('OPTIONS', '/api/v1/pair/ABCD2345', [], [], [], [
            'HTTP_ORIGIN' => 'https://batalla.ejemplo.com', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertHeader('Access-Control-Allow-Origin', 'https://batalla.ejemplo.com');
    }
}
