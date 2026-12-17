<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * S-08: los límites de intentos se guardan en la base de datos (cache.limiter), no en la caché
 * general, que en Vercel es "array" y se vacía en cada petición.
 */
class LimitesIntentosTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_limitadores_usan_la_base_de_datos_aunque_la_cache_sea_array(): void
    {
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('database', config('cache.limiter'));

        $this->postJson('/api/v1/login', ['email' => 'nadie@ejemplo.com', 'password' => 'x', 'device_name' => 't']);

        $this->assertGreaterThan(0, DB::table('cache')->count(), 'El contador del limitador debe quedar en la tabla cache');
    }

    public function test_el_login_api_bloquea_el_sexto_intento(): void
    {
        $datos = ['email' => 'nadie@ejemplo.com', 'password' => 'mala', 'device_name' => 't'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', $datos)->assertStatus(401);
        }
        $this->postJson('/api/v1/login', $datos)->assertStatus(429);
    }

    public function test_recuperar_contrasena_limita_a_tres_por_minuto(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => "a$i@ejemplo.com"])->assertStatus(302);
        }
        $this->post('/forgot-password', ['email' => 'otro@ejemplo.com'])->assertStatus(429);
    }

    public function test_el_registro_limita_por_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', ['nombre' => '', 'email' => 'x'])->assertStatus(302);
        }
        $this->post('/register', ['nombre' => '', 'email' => 'x'])->assertStatus(429);
    }

    public function test_probar_codigos_de_invitacion_tiene_limite_por_usuario(): void
    {
        $usuario = Usuario::factory()->create();
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($usuario)->post('/unirse-campana', ['codigo_invitacion' => 'ZZZZZ'.$i])->assertStatus(302);
        }
        $this->actingAs($usuario)->post('/unirse-campana', ['codigo_invitacion' => 'ZZZZZZ'])->assertStatus(429);
    }

    public function test_los_codigos_nuevos_tienen_8_caracteres_sin_ambiguos(): void
    {
        $codigo = \App\Models\Campana::generarCodigo();
        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{8}$/', $codigo);
    }
}
