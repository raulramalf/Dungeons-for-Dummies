<?php

namespace Tests\Feature;

use App\Models\Campana;
use App\Models\CarpetaEnemigo;
use App\Models\Clase;
use App\Models\Enemigo;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\Sesion;
use App\Models\Usuario;
use App\Support\Avatar;
use App\Support\VersionRecurso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NuevasFuncionesTest extends TestCase
{
    use RefreshDatabase;

    private function campana(Usuario $dm): Campana
    {
        return Campana::create([
            'dungeon_master_id' => $dm->id, 'nombre' => 'Test', 'estado' => 'activa',
            'nivel_inicial' => 1, 'codigo_invitacion' => Campana::generarCodigo(),
        ]);
    }

    private function datosClase(array $extra = []): array
    {
        return $extra + ['nombre' => 'Artífice', 'dado_golpe' => 'd8', 'habilidad_principal' => 'Inteligencia',
            'tiradas_salvacion' => ['Constitucion', 'Inteligencia'], 'competencias_armadura' => ['Medias'],
            'competencias_armas' => 'Armas simples, Ballestas'];
    }

    /* ---------- Clases personalizadas: solo admin ---------- */

    public function test_un_jugador_no_puede_gestionar_clases(): void
    {
        $jugador = Usuario::factory()->create(['rol' => 'jugador']);
        $dm = Usuario::factory()->create(['rol' => 'dungeon_master']);

        $this->actingAs($jugador)->get('/admin/clases')->assertForbidden();
        $this->actingAs($dm)->post('/admin/clases', $this->datosClase())->assertForbidden();
        $this->assertDatabaseMissing('clases', ['nombre' => 'Artífice']);
    }

    public function test_el_admin_crea_edita_y_borra_una_clase_personalizada(): void
    {
        $admin = Usuario::factory()->create(['rol' => 'admin']);

        $this->actingAs($admin)->post('/admin/clases', $this->datosClase())->assertRedirect('/admin/clases');
        $clase = Clase::where('nombre', 'Artífice')->firstOrFail();
        $this->assertTrue($clase->personalizada);
        // Para los jugadores es de la comunidad, no oficial
        $this->assertSame('Comunidad', $clase->origenPara(0));
        $this->assertSame(8, $clase->puntos_golpe_nivel_1);
        $this->assertSame(['Armas simples', 'Ballestas'], $clase->competencias_armas);

        $this->actingAs($admin)->put("/admin/clases/{$clase->id}", $this->datosClase(['dado_golpe' => 'd10']))->assertRedirect();
        $this->assertSame('d10', $clase->fresh()->dado_golpe);

        $this->actingAs($admin)->delete("/admin/clases/{$clase->id}")->assertRedirect();
        $this->assertDatabaseMissing('clases', ['id' => $clase->id]);
    }

    public function test_las_clases_oficiales_no_se_tocan_desde_la_web(): void
    {
        $admin = Usuario::factory()->create(['rol' => 'admin']);
        $oficial = Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]);

        $this->actingAs($admin)->get("/admin/clases/{$oficial->id}/edit")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/clases/{$oficial->id}")->assertForbidden();
        $this->assertDatabaseHas('clases', ['id' => $oficial->id]);
    }

    /* ---------- Sesiones: estado según la fecha ---------- */

    public function test_una_sesion_con_fecha_futura_queda_planificada_y_pasada_finalizada(): void
    {
        $dm = Usuario::factory()->create();
        $campana = $this->campana($dm);

        $this->actingAs($dm)->post("/campanyas/{$campana->id}/sesiones", [
            'titulo' => 'Futura', 'numero_sesion' => 1, 'fecha_sesion' => now()->addDays(5)->format('Y-m-d'), 'hora_sesion' => '19:00',
        ])->assertRedirect();
        $this->actingAs($dm)->post("/campanyas/{$campana->id}/sesiones", [
            'titulo' => 'Pasada', 'numero_sesion' => 2, 'fecha_sesion' => now()->subDays(5)->format('Y-m-d'),
        ])->assertRedirect();

        $futura = Sesion::where('titulo', 'Futura')->first();
        $pasada = Sesion::where('titulo', 'Pasada')->first();
        $this->assertSame('planificada', $futura->estado);
        $this->assertFalse($futura->finalizada);
        $this->assertSame('19:00', $futura->fecha_sesion->format('H:i'));
        $this->assertSame('completada', $pasada->estado);
        $this->assertTrue($pasada->finalizada);
    }

    public function test_una_sesion_de_hoy_sin_hora_no_cuenta_como_pasada(): void
    {
        $dm = Usuario::factory()->create();
        $campana = $this->campana($dm);
        $sesion = $campana->sesiones()->create([
            'titulo' => 'Hoy', 'numero_sesion' => 1, 'fecha_sesion' => now()->format('Y-m-d').' 00:00:00', 'estado' => 'planificada',
        ]);

        $this->assertFalse($sesion->finalizada);
    }

    /* ---------- Calendario: asignar un día a una campaña ---------- */

    public function test_el_dm_asigna_un_dia_futuro_y_se_numera_sola(): void
    {
        $dm = Usuario::factory()->create();
        $campana = $this->campana($dm);
        $campana->sesiones()->create(['titulo' => 'Anterior', 'numero_sesion' => 4, 'estado' => 'completada']);
        $dia = now()->addDays(2)->format('Y-m-d');

        $this->actingAs($dm)->post('/calendario/asignar-dia', ['campana_id' => $campana->id, 'fecha' => $dia, 'hora' => '20:00'])
            ->assertRedirect('/')->assertSessionHas('success');

        $nueva = $campana->sesiones()->where('numero_sesion', 5)->firstOrFail();
        $this->assertSame('Sesión 5', $nueva->titulo);
        $this->assertSame('planificada', $nueva->estado);
        $this->assertSame("$dia 20:00", $nueva->fecha_sesion->format('Y-m-d H:i'));
    }

    public function test_no_se_puede_asignar_un_dia_pasado_ni_a_campana_ajena(): void
    {
        $dm = Usuario::factory()->create();
        $otro = Usuario::factory()->create();
        $campana = $this->campana($dm);

        $this->actingAs($dm)->post('/calendario/asignar-dia', ['campana_id' => $campana->id, 'fecha' => now()->subDay()->format('Y-m-d')])
            ->assertSessionHasErrors('fecha');
        $this->actingAs($otro)->post('/calendario/asignar-dia', ['campana_id' => $campana->id, 'fecha' => now()->addDay()->format('Y-m-d')])
            ->assertNotFound();
        $this->assertSame(0, Sesion::count());
    }

    public function test_inicio_marca_como_finalizadas_las_sesiones_pasadas(): void
    {
        $dm = Usuario::factory()->create();
        $campana = $this->campana($dm);
        $campana->sesiones()->create(['titulo' => 'Vieja', 'numero_sesion' => 1, 'fecha_sesion' => now()->subDays(9), 'estado' => 'completada']);
        $campana->sesiones()->create(['titulo' => 'Nueva', 'numero_sesion' => 2, 'fecha_sesion' => now()->addDays(9), 'estado' => 'planificada']);

        $resp = $this->actingAs($dm)->get('/')->assertOk();
        $json = html_entity_decode($resp->getContent());
        $this->assertStringContainsString('"finalizada":true', $json);
        $this->assertStringContainsString('"finalizada":false', $json);
        $resp->assertSee('Nueva'); // próxima mesa
    }

    /* ---------- Bestiario: carpetas ---------- */

    private function enemigo(Usuario $u, array $extra = []): Enemigo
    {
        return Enemigo::create($extra + [
            'usuario_id' => $u->id, 'nombre' => 'Orco', 'tipo' => 'Humanoide', 'tamaño' => 'Mediano',
            'clase_de_desafio' => 1, 'puntos_de_experiencia' => 10, 'clase_de_armadura' => 12, 'puntos_de_golpe' => '15',
            'velocidad' => '9 m.', 'fuerza' => 10, 'destreza' => 10, 'constitucion' => 10, 'inteligencia' => 10, 'sabiduria' => 10, 'carisma' => 10,
        ]);
    }

    public function test_carpeta_de_boss_agrupa_enemigos_y_borrarla_no_borra_enemigos(): void
    {
        $dm = Usuario::factory()->create();
        $boss = $this->enemigo($dm, ['nombre' => 'Strahd', 'es_boss' => 1]);
        $esbirro = $this->enemigo($dm, ['nombre' => 'Murciélago']);

        $this->actingAs($dm)->post('/enemigos/carpetas', ['nombre' => 'Guarida', 'boss_id' => $boss->id])->assertRedirect('/enemigos');
        $carpeta = CarpetaEnemigo::firstOrFail();

        $this->actingAs($dm)->patch("/enemigos/{$esbirro->id}/carpeta", ['carpeta_id' => $carpeta->id])->assertRedirect();
        $this->assertSame($carpeta->id, $esbirro->fresh()->carpeta_id);
        $this->actingAs($dm)->get('/enemigos')->assertOk()->assertSee('Guarida')->assertSee('Strahd');

        $this->actingAs($dm)->delete("/enemigos/carpetas/{$carpeta->id}")->assertRedirect('/enemigos');
        $this->assertNull($esbirro->fresh()->carpeta_id);
        $this->assertNotNull(Enemigo::find($esbirro->id));
    }

    public function test_no_se_puede_usar_la_carpeta_ni_el_boss_de_otro_usuario(): void
    {
        $dm = Usuario::factory()->create();
        $otro = Usuario::factory()->create();
        $bossAjeno = $this->enemigo($otro, ['es_boss' => 1]);
        $carpetaAjena = CarpetaEnemigo::create(['usuario_id' => $otro->id, 'nombre' => 'Ajena']);
        $mio = $this->enemigo($dm);

        $this->actingAs($dm)->post('/enemigos/carpetas', ['nombre' => 'X', 'boss_id' => $bossAjeno->id])->assertSessionHasErrors('boss_id');
        $this->actingAs($dm)->patch("/enemigos/{$mio->id}/carpeta", ['carpeta_id' => $carpetaAjena->id])->assertSessionHasErrors('carpeta_id');
        $this->actingAs($dm)->delete("/enemigos/carpetas/{$carpetaAjena->id}")->assertNotFound();
    }

    /* ---------- Campaña: modo Ver / Editar y Reto Diario eliminado ---------- */

    public function test_el_dm_ve_el_selector_de_modo_y_el_jugador_no(): void
    {
        $dm = Usuario::factory()->create();
        $jugador = Usuario::factory()->create();
        $campana = $this->campana($dm);
        $campana->usuarios()->attach($jugador->id, ['rol' => 'jugador']);

        $this->actingAs($dm)->get("/campanyas/{$campana->id}")->assertOk()->assertSee('data-modo-btn="editar"', false);
        $this->actingAs($jugador)->get("/campanyas/{$campana->id}")->assertOk()->assertDontSee('data-modo-btn', false);
    }

    public function test_el_reto_diario_ya_no_existe(): void
    {
        $this->actingAs(Usuario::factory()->create())->get('/minijuego')->assertNotFound();
    }

    /* ---------- Asistente de personaje: valores derivados en servidor ---------- */

    public function test_al_crear_un_personaje_se_calculan_pg_ca_y_velocidad(): void
    {
        $u = Usuario::factory()->create();
        $clase = Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]);
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 7.5, 'tamaño' => 'Mediano']);

        $this->actingAs($u)->get('/personajes/crear')->assertOk()->assertSee('pc-catalogo', false);

        $this->actingAs($u)->post('/personajes', [
            'nombre' => 'Thorin', 'nivel' => 3, 'raza_id' => $raza->id, 'clase_id' => $clase->id,
            'fuerza' => 15, 'destreza' => 14, 'constitucion' => 14, 'inteligencia' => 8, 'sabiduria' => 12, 'carisma' => 10,
        ])->assertRedirect(route('personajes.index'));

        $est = Personaje::where('nombre', 'Thorin')->firstOrFail()->estadisticas;
        // nivel 1: 10 + 2 (CON); niveles 2-3: 2 × (5 + 1 + 2) = 16  → 28
        $this->assertSame(28, $est->pg_maximos);
        $this->assertSame(12, $est->clase_de_armadura); // 10 + mod DES (+2)
        $this->assertSame(7.5, $est->velocidad);
        $this->assertSame(2, $est->bonus_competencia);
    }

    public function test_el_avatar_subido_que_ya_no_existe_cae_al_marcador(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatares/existe.png', 'x');

        $this->assertStringStartsWith('data:image/svg+xml', Avatar::url('avatares/perdido.png', 'Ana'));
        $this->assertStringContainsString('avatares/existe.png', Avatar::url('avatares/existe.png', 'Ana'));
        $this->assertSame('https://x.test/a.png', Avatar::url('https://x.test/a.png', 'Ana'));
    }

    public function test_la_ruta_de_archivos_sirve_subidas_y_rechaza_rutas_raras(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatares/a.png', 'contenido');

        $this->get('/archivos/avatares/a.png')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/archivos/avatares/no-existe.png')->assertOk()->assertHeader('X-Archivo-Perdido', '1')
            ->assertHeader('Content-Type', 'image/svg+xml');
        $this->get('/archivos/..%2F.env')->assertNotFound();
    }

    public function test_el_comando_sube_las_imagenes_conservando_las_rutas(): void
    {
        Storage::fake('public');
        $dir = sys_get_temp_dir().'/subida-'.uniqid();
        mkdir($dir.'/avatares', 0777, true);
        file_put_contents($dir.'/avatares/a.png', 'x');
        file_put_contents($dir.'/avatares/notas.txt', 'x');

        $this->artisan('archivos:subir', ['carpeta' => $dir])->assertSuccessful();

        Storage::disk('public')->assertExists('avatares/a.png');
        Storage::disk('public')->assertMissing('avatares/notas.txt');

        unlink($dir.'/avatares/a.png');
        unlink($dir.'/avatares/notas.txt');
        rmdir($dir.'/avatares');
        rmdir($dir);
    }

    public function test_personajes_ofrece_el_carrusel_solo_con_dos_o_mas_heroes(): void
    {
        $usuario = Usuario::factory()->create();
        $raza = Raza::create(['nombre' => 'Enano', 'velocidad' => 25, 'tamaño' => 'Mediano']);
        $clase = Clase::create(['nombre' => 'Guerrero', 'dado_golpe' => 'd10', 'puntos_golpe_nivel_1' => 10]);
        $nuevo = fn (string $n) => Personaje::create([
            'usuario_id' => $usuario->id, 'nombre' => $n, 'raza_id' => $raza->id, 'clase_id' => $clase->id, 'nivel' => 1,
        ]);

        $nuevo('Uno');
        $this->actingAs($usuario)->get('/personajes')->assertOk()->assertDontSee('data-pj-carrusel', false);

        $nuevo('Dos');
        $this->actingAs($usuario)->get('/personajes')->assertOk()->assertSee('data-pj-carrusel', false)->assertSee('data-pj-vistas', false);
    }

    public function test_los_recursos_de_vite_llevan_version_para_evitar_cache_antigua(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $html = $this->get('/personajes')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#/build/assets/[^"\']+\.css\?v=[0-9a-f]{12}#', $html);
    }

    public function test_la_version_de_los_recursos_cambia_con_el_contenido_y_no_con_la_fecha(): void
    {
        // En Vercel todos los archivos tienen la misma fecha: la versión debe salir del contenido
        $dir = public_path('build/prueba-version');
        @mkdir($dir, 0777, true);
        $a = "$dir/a.js";
        $b = "$dir/b.js";
        file_put_contents($a, 'uno');
        file_put_contents($b, 'dos');
        touch($a, 1540000000);
        touch($b, 1540000000);

        $vA = VersionRecurso::url('build/prueba-version/a.js');
        $vB = VersionRecurso::url('build/prueba-version/b.js');
        @unlink($a);
        @unlink($b);
        @rmdir($dir);

        $this->assertNotSame(explode('?v=', $vA)[1] ?? null, explode('?v=', $vB)[1] ?? null);
    }

    public function test_en_navidad_el_tema_por_defecto_es_navidad_salvo_que_se_elija_otro(): void
    {
        config(['app.navidad' => 'on']);
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->get('/perfil')->assertSee('data-theme="navidad"', false);
        $this->actingAs($usuario)->withCookie('tema', 'taberna')->get('/perfil')->assertSee('data-theme="taberna"', false);
    }

    public function test_sin_elegir_paleta_se_marca_para_la_deteccion_automatica_claro_oscuro(): void
    {
        $usuario = Usuario::factory()->create();

        config(['app.navidad' => 'off']);
        $this->actingAs($usuario)->get('/perfil')->assertSee('data-tema-auto', false);
        $this->actingAs($usuario)->withCookie('tema', 'taberna')->get('/perfil')->assertDontSee('data-tema-auto', false);

        // En Navidad manda el tema navideño, no el del sistema
        config(['app.navidad' => 'on']);
        $this->actingAs($usuario)->get('/perfil')->assertDontSee('data-tema-auto', false);
    }

    public function test_el_tema_por_defecto_es_burdeos_y_se_puede_cambiar_desde_el_perfil(): void
    {
        config(['app.navidad' => 'off']);
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->get('/perfil')
            ->assertOk()
            ->assertSee('data-theme="burdeos"', false)
            ->assertSee('Piedra y lumbre')
            ->assertSee('Noche arcana');

        $this->actingAs($usuario)->post('/perfil/tema', ['tema' => 'arcano'])
            ->assertRedirect('/perfil')
            ->assertCookie('tema', 'arcano');

        // El cliente de pruebas cifra las cookies como el navegador real: la siguiente página usa ese tema
        $this->actingAs($usuario)->withCookie('tema', 'arcano')->get('/perfil')
            ->assertSee('data-theme="arcano"', false);
    }

    public function test_un_tema_desconocido_se_rechaza_y_una_cookie_manipulada_usa_burdeos(): void
    {
        config(['app.navidad' => 'off']);
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->from('/perfil')->post('/perfil/tema', ['tema' => 'rosa-chicle'])
            ->assertSessionHasErrors('tema')
            ->assertCookieMissing('tema');

        $this->actingAs($usuario)->withCookie('tema', '"><script>')->get('/perfil')
            ->assertSee('data-theme="burdeos"', false);
    }
}
