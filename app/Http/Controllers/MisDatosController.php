<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Derecho de acceso y portabilidad (RGPD arts. 15 y 20): descarga en JSON de todo lo que la cuenta ha creado.
 * Recorre las tablas con columna de usuario, así una tabla nueva entra sola; se omiten contraseñas y tokens.
 */
class MisDatosController extends Controller
{
    /** Columnas que identifican al dueño de la fila. */
    private const COLUMNAS_DUENO = ['usuario_id', 'user_id', 'dungeon_master_id'];

    /** Tablas con datos de la cuenta que no deben salir (secretos) o que no son de la persona. */
    private const EXCLUIDAS = ['sessions', 'personal_access_tokens', 'password_reset_tokens', 'cache', 'cache_locks', 'users'];

    /** Datos que cuelgan de un personaje o de una campaña propios. */
    private const HIJAS = [
        'personajes' => ['equipo', 'estadisticas', 'trucos', 'personaje_dote', 'personaje_campana'],
        'campanas' => ['sesiones', 'notas_campana', 'campana_enemigo', 'campana_objeto', 'campana_usuario', 'carpetas_campana'],
    ];

    public function __invoke(Request $request)
    {
        $usuario = $request->user();
        $id = $usuario->getKey();

        $datos = [
            'generado' => now()->toIso8601String(),
            'cuenta' => [
                'id' => $id,
                'nombre' => $usuario->nombre,
                'email' => $usuario->email,
                'rol' => $usuario->rol,
                'avatar' => $usuario->avatar,
                'marco_perfil' => $usuario->marco_perfil,
                'creada' => optional($usuario->created_at)->toIso8601String(),
                'ultimo_acceso' => $usuario->ultimo_acceso,
                'privacidad_version' => $usuario->privacidad_version,
                'privacidad_aceptada_at' => optional($usuario->privacidad_aceptada_at)->toIso8601String(),
            ],
            'tokens_api' => $usuario->tokens()->get(['name', 'created_at', 'last_used_at', 'expires_at']),
            'tablas' => [],
        ];

        foreach (Schema::getTableListing(schemaQualified: false) as $tabla) {
            if (in_array($tabla, self::EXCLUIDAS, true) || $tabla === 'usuarios' || $tabla === 'migrations') {
                continue;
            }
            $columnas = Schema::getColumnListing($tabla);
            $dueno = array_values(array_intersect(self::COLUMNAS_DUENO, $columnas));
            if (! $dueno) {
                continue;
            }
            $filas = DB::table($tabla)->where(function ($q) use ($dueno, $id) {
                foreach ($dueno as $c) {
                    $q->orWhere($c, $id);
                }
            })->get();
            if ($filas->isNotEmpty()) {
                $datos['tablas'][$tabla] = $filas;
            }
        }

        foreach (self::HIJAS as $madre => $hijas) {
            $ids = collect($datos['tablas'][$madre] ?? [])->pluck('id');
            if ($ids->isEmpty()) {
                continue;
            }
            $fk = $madre === 'personajes' ? 'personaje_id' : 'campana_id';
            foreach ($hijas as $hija) {
                if (Schema::hasTable($hija) && Schema::hasColumn($hija, $fk)) {
                    $datos['tablas'][$hija] = DB::table($hija)->whereIn($fk, $ids)->get();
                }
            }
        }

        $nombre = 'dungeons-for-dummies-mis-datos-'.now()->format('Y-m-d').'.json';

        return response()->json($datos, 200, [
            'Content-Disposition' => 'attachment; filename="'.$nombre.'"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
