<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hallazgo S-01: nadie puede darse el rol de admin ni datos internos con un formulario. */
class AsignacionMasivaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrarse_con_rol_admin_no_da_el_rol(): void
    {
        $this->post('/register', [
            'nombre' => 'Pícaro', 'email' => 'picaro@example.com',
            'password' => 'Una-clave-larga-123', 'password_confirmation' => 'Una-clave-larga-123',
            'acepto_privacidad' => '1', 'edad_minima' => '1',
            'rol' => 'admin', 'email_verified_at' => now()->toDateTimeString(),
        ]);

        $u = Usuario::where('email', 'picaro@example.com')->firstOrFail();
        $this->assertNotSame('admin', $u->rol);
        $this->assertFalse($u->esAdmin());
    }

    public function test_editar_el_perfil_con_rol_admin_no_lo_cambia(): void
    {
        $u = Usuario::factory()->create();

        $this->actingAs($u)->patch('/profile', ['nombre' => 'Nuevo', 'email' => $u->email, 'rol' => 'admin']);
        $this->actingAs($u)->patch('/perfil/actualizar', ['nombre' => 'Nuevo', 'email' => $u->email, 'rol' => 'admin']);

        $this->assertFalse($u->fresh()->esAdmin());
    }

    public function test_rol_no_es_asignable_en_masa(): void
    {
        $u = new Usuario(['nombre' => 'X', 'rol' => 'admin', 'remember_token' => 'x']);

        $this->assertNull($u->rol);
        $this->assertNull($u->remember_token);
    }

    public function test_un_usuario_serializado_no_lleva_datos_privados(): void
    {
        $datos = Usuario::factory()->create()->toArray();

        foreach (['password', 'remember_token', 'email', 'rol'] as $campo) {
            $this->assertArrayNotHasKey($campo, $datos);
        }
    }
}
