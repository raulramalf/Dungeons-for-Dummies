<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Support\ImagenRemota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** Imágenes externas (avatares de personajes) que la app pide al servidor porque su dominio no permite CORS. */
class ApiImagenTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = "\x89PNG\r\n\x1a\n\0\0\0\rIHDR";

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api-login');
        ImagenRemota::$resolutor = fn (string $host) => match ($host) {
            'privado.test' => ['10.0.0.5'],
            'local.test' => ['127.0.0.1'],
            'mixto.test' => ['93.184.216.34', '192.168.1.10'],
            default => ['93.184.216.34'],
        };
    }

    protected function tearDown(): void
    {
        ImagenRemota::$resolutor = null;
        parent::tearDown();
    }

    private function pedir(string $url, bool $conSesion = true)
    {
        $usuario = Usuario::factory()->create();
        $token = $conSesion ? $usuario->createToken('Tablet')->plainTextToken : null;

        return $this->withHeaders($token ? ['Authorization' => "Bearer $token"] : [])
            ->getJson('/api/v1/imagen?url=' . urlencode($url));
    }

    public function test_exige_sesion(): void
    {
        $this->pedir('https://img.example/a.png', false)->assertUnauthorized();
    }

    public function test_devuelve_una_imagen_externa_con_su_tipo(): void
    {
        Http::fake(['*' => Http::response(self::PNG, 200, ['Content-Type' => 'image/png'])]);

        $r = $this->pedir('https://img.example/a.png')->assertOk();
        $this->assertSame('image/png', $r->headers->get('Content-Type'));
        $this->assertSame(self::PNG, $r->getContent());
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
    }

    public function test_rechaza_destinos_privados_o_locales_sin_hacer_ninguna_peticion(): void
    {
        Http::fake();
        foreach (['https://privado.test/a.png', 'http://local.test/a.png', 'https://mixto.test/a.png', 'http://127.0.0.1/a.png', 'http://[::1]/a.png', 'http://169.254.169.254/latest/meta-data'] as $url) {
            $this->pedir($url)->assertStatus(422);
        }
        Http::assertNothingSent();
    }

    public function test_rechaza_esquemas_credenciales_y_puertos_raros(): void
    {
        Http::fake();
        foreach (['file:///etc/passwd', 'ftp://img.example/a.png', 'javascript:alert(1)', 'https://u:p@img.example/a.png', 'https://img.example:8080/a.png', 'sin-esquema.png'] as $url) {
            $this->pedir($url)->assertStatus(422);
        }
        Http::assertNothingSent();
    }

    public function test_no_acepta_svg_ni_html_ni_redirecciones(): void
    {
        Http::fake([
            'img.example/svg' => Http::response('<svg/>', 200, ['Content-Type' => 'image/svg+xml']),
            'img.example/html' => Http::response('<html>', 200, ['Content-Type' => 'text/html']),
            'img.example/red' => Http::response('', 302, ['Location' => 'http://127.0.0.1/']),
            'img.example/falta' => Http::response('no', 404),
        ]);
        $this->pedir('https://img.example/svg')->assertStatus(415);
        $this->pedir('https://img.example/html')->assertStatus(415);
        $this->pedir('https://img.example/red')->assertStatus(502);
        $this->pedir('https://img.example/falta')->assertStatus(502);
    }

    public function test_limita_el_tamano(): void
    {
        Http::fake(['*' => Http::response(str_repeat('a', ImagenRemota::MAX_BYTES + 10), 200, ['Content-Type' => 'image/png'])]);
        $this->pedir('https://img.example/enorme.png')->assertStatus(413);
    }

    public function test_el_cors_permite_pedirla_desde_la_app(): void
    {
        config(['cors.allowed_origins' => ['https://app.example']]);
        $this->call('OPTIONS', '/api/v1/imagen', [], [], [], [
            'HTTP_ORIGIN' => 'https://app.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ])->assertHeader('Access-Control-Allow-Origin', 'https://app.example');
    }
}
