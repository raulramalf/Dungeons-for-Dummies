<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Subidas de imágenes y /archivos (auditoría, bloque 1.4). */
class SubidasTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_avatar_rechaza_svg_aunque_se_llame_jpg(): void
    {
        Storage::fake('public');
        $u = Usuario::factory()->create();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs($u)->post('/perfil/avatar', ['avatar' => UploadedFile::fake()->createWithContent('a.svg', $svg)])
            ->assertSessionHasErrors('avatar');
        // Un archivo real (no fake: el fake toma el MIME de la extensión) con contenido SVG y nombre .jpg
        $ruta = tempnam(sys_get_temp_dir(), 'svg');
        file_put_contents($ruta, $svg);
        $this->actingAs($u)->post('/perfil/avatar', ['avatar' => new UploadedFile($ruta, 'a.jpg', 'image/jpeg', null, true)])
            ->assertSessionHasErrors('avatar');
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_el_avatar_rechaza_imagenes_demasiado_grandes(): void
    {
        Storage::fake('public');
        $u = Usuario::factory()->create();

        $this->actingAs($u)->post('/perfil/avatar', ['avatar' => UploadedFile::fake()->image('a.png')->size(3000)])
            ->assertSessionHasErrors('avatar');
    }

    public function test_un_avatar_valido_se_guarda_con_nombre_aleatorio(): void
    {
        Storage::fake('public');
        $u = Usuario::factory()->create();

        $this->actingAs($u)->post('/perfil/avatar', ['avatar' => UploadedFile::fake()->image('mi-cara.png', 64, 64)])
            ->assertSessionHasNoErrors();

        $ruta = $u->fresh()->avatar;
        $this->assertStringStartsWith('avatares/', $ruta);
        $this->assertStringNotContainsString('mi-cara', $ruta);
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_archivos_no_sale_del_disco(): void
    {
        foreach (['../.env', 'avatares/../../.env', 'a%00b.png', 'avatares/<x>.png'] as $ruta) {
            $this->get('/archivos/'.$ruta)->assertNotFound();
        }
    }

    public function test_archivos_sirve_con_nosniff(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatares/x.png', UploadedFile::fake()->image('x.png')->getContent());

        $this->get('/archivos/avatares/x.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        // Un archivo que no existe devuelve la silueta, también con nosniff
        $this->get('/archivos/avatares/no-existe.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
