<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** S-09: reglas de contraseña y cierre de sesiones/tokens al cambiarla. */
class CambioContrasenaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_registro_exige_10_caracteres(): void
    {
        $this->post('/register', [
            'nombre' => 'Corta', 'email' => 'corta@ejemplo.com',
            'password' => 'abcdefgh1', 'password_confirmation' => 'abcdefgh1',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('usuarios', ['email' => 'corta@ejemplo.com']);
    }

    public function test_cambiar_la_contrasena_revoca_los_tokens_de_la_api_y_mantiene_la_sesion(): void
    {
        $usuario = Usuario::factory()->create(['password' => Hash::make('antigua-12345')]);
        $usuario->createToken('app-batalla');
        $recordarme = $usuario->remember_token;

        $this->actingAs($usuario)->patch('/perfil/password', [
            'current_password' => 'antigua-12345',
            'password' => 'nueva-segura-123',
            'password_confirmation' => 'nueva-segura-123',
        ])->assertRedirect('/perfil')->assertSessionHas('success');

        $usuario->refresh();
        $this->assertSame(0, $usuario->tokens()->count());
        $this->assertNotSame($recordarme, $usuario->remember_token);
        $this->assertTrue(Hash::check('nueva-segura-123', $usuario->password));

        // La sesión que hizo el cambio sigue dentro.
        $this->get('/perfil')->assertOk();
    }

    public function test_otra_sesion_con_la_contrasena_antigua_se_cierra(): void
    {
        $usuario = Usuario::factory()->create(['password' => Hash::make('antigua-12345')]);
        $hashAntiguo = $usuario->password;

        // Otro dispositivo: su sesión guardó el hash de la contraseña antigua.
        $this->actingAs($usuario)->withSession(['password_hash_web' => $hashAntiguo])->get('/perfil')->assertOk();

        $usuario->forceFill(['password' => Hash::make('nueva-segura-123')])->save();

        $this->get('/perfil')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_restablecer_la_contrasena_revoca_los_tokens(): void
    {
        $usuario = Usuario::factory()->create();
        $usuario->createToken('app-batalla');
        $token = app('auth.password.broker')->createToken($usuario);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $usuario->email,
            'password' => 'nueva-segura-123', 'password_confirmation' => 'nueva-segura-123',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $usuario->tokens()->count());
    }
}
