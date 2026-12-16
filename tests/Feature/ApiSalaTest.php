<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Sala de invitación: un enlace para todos los jugadores; el DM admite a cada uno. */
class ApiSalaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api-login');
    }

    private function dm(): array
    {
        $u = Usuario::factory()->create();

        return [$u, ['Authorization' => 'Bearer '.$u->createToken('Tablet')->plainTextToken]];
    }

    private function sala(array $h): string
    {
        return $this->withHeaders($h)->postJson('/api/v1/room')->assertCreated()->json('code');
    }

    public function test_flujo_completo_pedir_admitir_responder_y_recoger(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{8}$/', $code);

        $ticket = $this->postJson("/api/v1/room/$code/join", ['label' => 'Ana'])->assertCreated()->json('ticket');
        // Sin admitir no hay oferta.
        $this->getJson("/api/v1/room/$code/requests/$ticket/status")->assertOk()->assertJson(['state' => 'espera', 'offer' => null]);
        // Tampoco puede responder.
        $this->postJson("/api/v1/room/$code/requests/$ticket/answer", ['answer' => 'v=0 respuesta'])->assertStatus(409);

        $lista = $this->withHeaders($h)->getJson("/api/v1/room/$code/requests")->assertOk()->json('solicitudes');
        $this->assertSame([['ticket' => $ticket, 'label' => 'Ana', 'state' => 'espera', 'answer' => null]], $lista);

        $this->withHeaders($h)->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => true, 'offer' => 'v=0 oferta'])->assertNoContent();
        $this->getJson("/api/v1/room/$code/requests/$ticket/status")->assertOk()->assertJson(['state' => 'admitida', 'offer' => 'v=0 oferta']);

        $this->postJson("/api/v1/room/$code/requests/$ticket/answer", ['answer' => 'v=0 respuesta'])->assertNoContent();
        // Una sola respuesta, y la oferta se retira.
        $this->postJson("/api/v1/room/$code/requests/$ticket/answer", ['answer' => 'otra'])->assertStatus(409);
        $this->getJson("/api/v1/room/$code/requests/$ticket/status")->assertJson(['offer' => null]);

        $r = $this->withHeaders($h)->getJson("/api/v1/room/$code/requests")->json('solicitudes.0');
        $this->assertSame('v=0 respuesta', $r['answer']);
        $this->withHeaders($h)->deleteJson("/api/v1/room/$code/requests/$ticket")->assertNoContent();
        $this->assertSame([], $this->withHeaders($h)->getJson("/api/v1/room/$code/requests")->json('solicitudes'));
    }

    public function test_el_dm_puede_rechazar_y_el_jugador_no_recibe_oferta(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $ticket = $this->postJson("/api/v1/room/$code/join", ['label' => 'Intruso'])->json('ticket');
        $this->withHeaders($h)->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => false])->assertNoContent();
        $this->getJson("/api/v1/room/$code/requests/$ticket/status")->assertJson(['state' => 'rechazada', 'offer' => null]);
        // Una solicitud ya resuelta no se puede admitir después.
        $this->withHeaders($h)->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => true, 'offer' => 'v=0'])->assertStatus(409);
    }

    public function test_admitir_exige_la_oferta(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $ticket = $this->postJson("/api/v1/room/$code/join", [])->json('ticket');
        $this->withHeaders($h)->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => true])->assertStatus(422);
    }

    public function test_el_dm_necesita_sesion_y_solo_ve_sus_salas(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $ticket = $this->postJson("/api/v1/room/$code/join", [])->json('ticket');
        $this->flushHeaders();                                   // withHeaders() se arrastra a las siguientes peticiones
        $this->app['auth']->forgetGuards();                      // y la guardia recuerda al usuario de la petición anterior
        $this->getJson("/api/v1/room/$code/requests")->assertUnauthorized();
        $this->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => true, 'offer' => 'v=0'])->assertUnauthorized();
        $this->postJson('/api/v1/room')->assertUnauthorized();

        [, $otro] = $this->dm();
        $this->flushHeaders();
        $this->withHeaders($otro)->getJson("/api/v1/room/$code/requests")->assertNotFound();
        $this->withHeaders($otro)->putJson("/api/v1/room/$code/requests/$ticket", ['admit' => true, 'offer' => 'v=0'])->assertNotFound();
        $this->withHeaders($otro)->deleteJson("/api/v1/room/$code")->assertNoContent();   // no borra la de otro
        $this->postJson("/api/v1/room/$code/join", [])->assertCreated();
    }

    public function test_codigos_y_tickets_no_validos_o_caducados(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $this->postJson('/api/v1/room/AAAA1111/join', [])->assertNotFound();
        $this->postJson('/api/v1/room/corto/join', [])->assertNotFound();
        $this->getJson("/api/v1/room/$code/requests/no-es-un-ticket/status")->assertNotFound();
        $this->getJson("/api/v1/room/$code/requests/0123456789abcdef/status")->assertNotFound();

        $ticket = $this->postJson("/api/v1/room/$code/join", [])->json('ticket');
        DB::table('sala_solicitudes')->update(['expira_en' => now()->subMinute()]);
        $this->getJson("/api/v1/room/$code/requests/$ticket/status")->assertNotFound();

        DB::table('salas')->update(['expira_en' => now()->subMinute()]);
        $this->postJson("/api/v1/room/$code/join", [])->assertNotFound();
    }

    public function test_cerrar_la_sala_invalida_el_enlace(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $this->withHeaders($h)->deleteJson("/api/v1/room/$code")->assertNoContent();
        $this->postJson("/api/v1/room/$code/join", [])->assertNotFound();
    }

    public function test_la_etiqueta_se_limpia_y_se_acota(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $this->postJson("/api/v1/room/$code/join", ['label' => "<img src=x onerror=alert(1)>\n\tAna".str_repeat('z', 40)])->assertCreated();
        $label = $this->withHeaders($h)->getJson("/api/v1/room/$code/requests")->json('solicitudes.0.label');
        $this->assertStringNotContainsString('<', $label);
        $this->assertStringNotContainsString("\n", $label);
        $this->assertLessThanOrEqual(40, mb_strlen($label));
        $this->flushHeaders();
        $this->postJson("/api/v1/room/$code/join", [])->assertCreated();
        $this->assertSame('Jugador', $this->withHeaders($h)->getJson("/api/v1/room/$code/requests")->json('solicitudes.1.label'));
    }

    public function test_limita_las_solicitudes_pendientes(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $salaId = DB::table('salas')->where('codigo', $code)->value('id');
        for ($i = 0; $i < 12; $i++) {
            DB::table('sala_solicitudes')->insert(['sala_id' => $salaId, 'ticket' => bin2hex(random_bytes(8)), 'etiqueta' => "J$i", 'estado' => 'espera',
                'expira_en' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->flushHeaders();
        $this->postJson("/api/v1/room/$code/join", [])->assertStatus(429);
    }

    public function test_como_mucho_tres_salas_vivas_por_dm(): void
    {
        [, $h] = $this->dm();
        $primera = $this->sala($h);
        $this->sala($h); $this->sala($h); $this->sala($h);
        $this->assertSame(3, DB::table('salas')->count());
        $this->flushHeaders();
        $this->postJson("/api/v1/room/$primera/join", [])->assertNotFound();   // la más antigua se descartó
    }

    public function test_el_endpoint_de_pedir_entrar_tiene_limite_de_uso(): void
    {
        [, $h] = $this->dm();
        $code = $this->sala($h);
        $this->flushHeaders();
        $estados = [];
        for ($i = 0; $i < 14; $i++) {
            $estados[] = $this->postJson("/api/v1/room/$code/join", [])->status();
        }
        $this->assertContains(429, $estados);
    }

    public function test_el_cors_permite_la_sala_desde_la_app(): void
    {
        config(['cors.allowed_origins' => ['https://app.example']]);
        $this->call('OPTIONS', '/api/v1/room/ABCDEFGH/join', [], [], [], [
            'HTTP_ORIGIN' => 'https://app.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST', 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ])->assertHeader('Access-Control-Allow-Origin', 'https://app.example');
    }

    public function test_el_cors_permite_cerrar_la_sala_y_descartar_solicitudes(): void
    {
        config(['cors.allowed_origins' => ['https://app.example']]);
        $this->call('OPTIONS', '/api/v1/room/ABCDEFGH', [], [], [], [
            'HTTP_ORIGIN' => 'https://app.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'DELETE', 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ])->assertHeader('Access-Control-Allow-Origin', 'https://app.example');
    }
}
