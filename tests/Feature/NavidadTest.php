<?php

namespace Tests\Feature;

use App\Support\Navidad;
use Carbon\Carbon;
use Tests\TestCase;

class NavidadTest extends TestCase
{
    public function test_la_temporada_va_del_1_de_diciembre_al_6_de_enero(): void
    {
        $this->assertTrue(Navidad::enTemporada(Carbon::parse('2026-12-01')));
        $this->assertTrue(Navidad::enTemporada(Carbon::parse('2026-12-25')));
        $this->assertTrue(Navidad::enTemporada(Carbon::parse('2027-01-06')));
        $this->assertFalse(Navidad::enTemporada(Carbon::parse('2027-01-07')));
        $this->assertFalse(Navidad::enTemporada(Carbon::parse('2026-11-30')));
    }

    public function test_la_decoracion_se_puede_forzar_o_apagar(): void
    {
        config(['app.navidad' => 'on']);
        $this->get('/login')->assertSee('data-navidad', false)->assertSee('data-invierno-boton', false)->assertSee('Modo Invierno', false);

        config(['app.navidad' => 'off']);
        $this->get('/login')->assertDontSee('data-navidad', false)->assertDontSee('data-nieve', false)->assertDontSee('Modo Invierno', false);
    }

    public function test_el_usuario_puede_apagar_el_modo_invierno_y_se_recuerda(): void
    {
        config(['app.navidad' => 'on']);
        $respuesta = $this->withUnencryptedCookie(Navidad::COOKIE, 'off')->get('/login');
        $respuesta->assertDontSee('data-navidad', false)
            ->assertDontSee('data-nieve', false)
            ->assertSee('data-invierno-boton', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('OFF', false);
    }

    public function test_cuenta_atras_a_la_proxima_sesion_especial(): void
    {
        $navidad = Navidad::proximaSesionEspecial(Carbon::parse('2026-12-17 18:00'));
        $this->assertSame('Navidad', $navidad['nombre']);
        $this->assertSame('2026-12-24', $navidad['fecha']->toDateString());

        $reyes = Navidad::proximaSesionEspecial(Carbon::parse('2026-12-28'));
        $this->assertSame('Reyes', $reyes['nombre']);
        $this->assertSame('2027-01-06', $reyes['fecha']->toDateString());

        $this->assertSame('Reyes', Navidad::proximaSesionEspecial(Carbon::parse('2027-01-06'))['nombre']);
        $this->assertNull(Navidad::proximaSesionEspecial(Carbon::parse('2027-01-07')));
    }
}
