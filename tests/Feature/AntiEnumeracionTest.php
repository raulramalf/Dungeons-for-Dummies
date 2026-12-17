<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** S-10: recuperar contraseña no revela qué correos tienen cuenta. */
class AntiEnumeracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_respuesta_es_igual_exista_o_no_el_correo(): void
    {
        Notification::fake();
        $usuario = Usuario::factory()->create();

        $existe = $this->post('/forgot-password', ['email' => $usuario->email]);
        $noExiste = $this->post('/forgot-password', ['email' => 'nadie-'.uniqid().'@ejemplo.com']);
        // Segundo intento seguido con el correo existente: Laravel lo marca "throttled".
        $repetido = $this->post('/forgot-password', ['email' => $usuario->email]);

        foreach ([$existe, $noExiste, $repetido] as $r) {
            $r->assertRedirect()->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Si ese correo tiene una cuenta, te hemos enviado un enlace para restablecer la contraseña.');
        }
    }
}
