<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hallazgo S-06: cabeceras de seguridad en las respuestas dinámicas. */
class CabecerasSeguridadTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_llevan_las_cabeceras(): void
    {
        foreach (['/login', '/register'] as $url) {
            $r = $this->get($url)->assertOk();

            $r->assertHeader('X-Content-Type-Options', 'nosniff');
            $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $r->assertHeader('X-Frame-Options', 'DENY');
            $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
            $this->assertStringContainsString("object-src 'none'", $r->headers->get('Content-Security-Policy'));
            $this->assertStringNotContainsString("'unsafe-eval'", $r->headers->get('Content-Security-Policy'));
            $this->assertStringNotContainsString("'unsafe-inline'", explode(';', $r->headers->get('Content-Security-Policy-Report-Only'))[1]);
            $this->assertFalse($r->headers->has('X-Powered-By'));
            // HSTS lo pone Vercel: aquí no se duplica
            $this->assertFalse($r->headers->has('Strict-Transport-Security'));
        }
    }

    public function test_la_api_y_los_errores_tambien(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/no-existe-esta-ruta')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_un_error_no_muestra_la_traza(): void
    {
        config(['app.debug' => false]);
        $u = Usuario::factory()->create();

        $r = $this->actingAs($u)->get('/campanyas/999999');

        $r->assertNotFound();
        $this->assertStringNotContainsString('vendor/laravel', $r->getContent());
        $this->assertStringNotContainsString('Stack trace', $r->getContent());
    }
}
