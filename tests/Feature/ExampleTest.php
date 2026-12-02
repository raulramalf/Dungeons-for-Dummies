<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_la_portada_es_la_cubierta_y_lleva_al_acceso_si_no_hay_sesion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Dungeons')
            ->assertSee(route('login'), false);
    }

    public function test_la_portada_con_sesion_lleva_al_capitulo_uno(): void
    {
        $usuario = \App\Models\Usuario::factory()->create(['nombre' => 'Aventurero']);

        $this->actingAs($usuario)->get('/')
            ->assertOk()
            ->assertSee('Grimorio de Aventurero')
            ->assertSee(url('/inicio'), false);
    }

    public function test_el_capitulo_uno_requiere_sesion(): void
    {
        $this->get('/inicio')->assertRedirect('/login');

        $usuario = \App\Models\Usuario::factory()->create();
        $this->actingAs($usuario)->get('/inicio')->assertOk()->assertSee('Capítulo I');
    }
}
