<?php

namespace Tests\Feature\Auth;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetSmtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_si_el_correo_no_se_puede_enviar_no_da_error_500(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 2,
        ]);
        $usuario = Usuario::factory()->create();

        $this->post('/forgot-password', ['email' => $usuario->email])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }
}
