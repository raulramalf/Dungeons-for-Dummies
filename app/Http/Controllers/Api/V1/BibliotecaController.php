<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Biblioteca del DM (ver la migración): carpetas y elementos guardados desde la app, solo de su cuenta.
 * La lista no trae los datos (pueden pesar megas); se piden de uno en uno al abrirlos.
 */
class BibliotecaController extends Controller
{
    public const TIPOS = ['partida', 'mapa', 'encuentros', 'escenas'];

    /** Vercel corta los cuerpos de más de 4,5 MB: se deja margen para el resto de la petición. */
    public const MAX_DATOS = 4_000_000;

    public const MAX_ELEMENTOS = 300;

    public const MAX_CARPETAS = 100;

    /** Miniatura: una imagen pequeña (≈ 320 px) en data URL. */
    public const MAX_MINIATURA = 120_000;

    private ?bool $conMiniatura = null;

    /** La columna llega con una migración aparte: sin ella, todo sigue funcionando sin miniaturas. */
    private function conMiniatura(): bool
    {
        return $this->conMiniatura ??= Schema::hasColumn('biblioteca_elementos', 'miniatura');
    }

    private function miniaturaValida(mixed $m): bool
    {
        return $m === null || (is_string($m) && preg_match('#^data:image/(webp|jpeg|png);base64,[A-Za-z0-9+/=]+$#', $m) === 1);
    }

    private function carpeta(int $uid, int $id): ?object
    {
        return DB::table('biblioteca_carpetas')->where('usuario_id', $uid)->where('id', $id)->first();
    }

    private function elemento(int $uid, int $id): ?object
    {
        return DB::table('biblioteca_elementos')->where('usuario_id', $uid)->where('id', $id)->first();
    }

    private function noEncontrado(string $que = 'Elemento'): JsonResponse
    {
        return response()->json(['message' => "$que no encontrado."], 404);
    }

    private static function carpetaJson(object $c, array $campanas): array
    {
        return [
            'id' => (int) $c->id,
            'nombre' => $c->nombre,
            'campana_id' => $c->campana_id !== null ? (int) $c->campana_id : null,
            'campana' => $c->campana_id !== null ? ($campanas[(int) $c->campana_id] ?? null) : null,
            'creado' => $c->created_at,
        ];
    }

    private static function elementoJson(object $e): array
    {
        return [
            'id' => (int) $e->id,
            'carpeta_id' => $e->carpeta_id !== null ? (int) $e->carpeta_id : null,
            'tipo' => $e->tipo,
            'nombre' => $e->nombre,
            'resumen' => $e->resumen,
            'tamano' => (int) $e->tamano,
            'creado' => $e->created_at,
            'actualizado' => $e->updated_at,
            'miniatura' => $e->miniatura ?? null,
        ];
    }

    /** Valida que la campaña (si la hay) sea del DM. */
    private function campanaPropia(int $uid, mixed $id): bool
    {
        return $id === null || Campana::where('id', (int) $id)->where('dungeon_master_id', $uid)->exists();
    }

    /** Valida que la carpeta (si la hay) sea del DM. */
    private function carpetaPropia(int $uid, mixed $id): bool
    {
        return $id === null || $this->carpeta($uid, (int) $id) !== null;
    }

    // ------------------------------------------------------------------------------------------ lista

    public function index(Request $request): JsonResponse
    {
        // Si la web se actualizó pero no se migró la base de datos, se dice claramente en vez de dar un error 500.
        if (! Schema::hasTable('biblioteca_elementos') || ! Schema::hasTable('biblioteca_carpetas')) {
            return response()->json(['message' => 'La biblioteca aún no está activada en la web: falta ejecutar «php artisan migrate» en su base de datos.'], 503);
        }
        $uid = $request->user()->id;
        $campanas = Campana::where('dungeon_master_id', $uid)->orderBy('nombre')->get(['id', 'nombre']);
        $nombres = $campanas->mapWithKeys(fn (Campana $c) => [$c->id => $c->nombre])->all();
        $carpetas = DB::table('biblioteca_carpetas')->where('usuario_id', $uid)->orderBy('nombre')->get();
        $columnas = ['id', 'carpeta_id', 'tipo', 'nombre', 'resumen', 'tamano', 'created_at', 'updated_at'];
        if ($this->conMiniatura()) {
            $columnas[] = 'miniatura';
        }
        $elementos = DB::table('biblioteca_elementos')->where('usuario_id', $uid)->orderByDesc('updated_at')->get($columnas);

        return response()->json([
            'carpetas' => $carpetas->map(fn ($c) => self::carpetaJson($c, $nombres))->values(),
            'elementos' => $elementos->map(fn ($e) => self::elementoJson($e))->values(),
            'campanas' => $campanas->map(fn (Campana $c) => ['id' => $c->id, 'nombre' => $c->nombre])->values(),
            'limites' => ['datos' => self::MAX_DATOS, 'elementos' => self::MAX_ELEMENTOS, 'carpetas' => self::MAX_CARPETAS],
        ]);
    }

    // ------------------------------------------------------------------------------------------ carpetas

    public function crearCarpeta(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $v = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'campana_id' => ['nullable', 'integer'],
        ]);
        if (! $this->campanaPropia($uid, $v['campana_id'] ?? null)) {
            return response()->json(['message' => 'Esa campaña no es tuya.'], 422);
        }
        if (DB::table('biblioteca_carpetas')->where('usuario_id', $uid)->count() >= self::MAX_CARPETAS) {
            return response()->json(['message' => 'Has llegado al máximo de '.self::MAX_CARPETAS.' carpetas.'], 422);
        }
        $id = DB::table('biblioteca_carpetas')->insertGetId([
            'usuario_id' => $uid,
            'nombre' => trim($v['nombre']),
            'campana_id' => $v['campana_id'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $nombres = Campana::where('dungeon_master_id', $uid)->pluck('nombre', 'id')->all();

        return response()->json(['carpeta' => self::carpetaJson($this->carpeta($uid, $id), $nombres)], 201);
    }

    public function editarCarpeta(Request $request, int $id): JsonResponse
    {
        $uid = $request->user()->id;
        if (! $this->carpeta($uid, $id)) {
            return $this->noEncontrado('Carpeta');
        }
        $v = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:80'],
            'campana_id' => ['sometimes', 'nullable', 'integer'],
        ]);
        if (array_key_exists('campana_id', $v) && ! $this->campanaPropia($uid, $v['campana_id'])) {
            return response()->json(['message' => 'Esa campaña no es tuya.'], 422);
        }
        $cambios = ['updated_at' => now()];
        if (array_key_exists('nombre', $v)) {
            $cambios['nombre'] = trim($v['nombre']);
        }
        if (array_key_exists('campana_id', $v)) {
            $cambios['campana_id'] = $v['campana_id'];
        }
        DB::table('biblioteca_carpetas')->where('id', $id)->update($cambios);
        $nombres = Campana::where('dungeon_master_id', $uid)->pluck('nombre', 'id')->all();

        return response()->json(['carpeta' => self::carpetaJson($this->carpeta($uid, $id), $nombres)]);
    }

    /** Borra la carpeta. Lo que tenía dentro pasa a «Sin carpeta», salvo que se pida borrarlo también. */
    public function borrarCarpeta(Request $request, int $id): Response|JsonResponse
    {
        $uid = $request->user()->id;
        if (! $this->carpeta($uid, $id)) {
            return $this->noEncontrado('Carpeta');
        }
        DB::transaction(function () use ($uid, $id, $request) {
            $q = DB::table('biblioteca_elementos')->where('usuario_id', $uid)->where('carpeta_id', $id);
            $request->boolean('con_contenido') ? $q->delete() : $q->update(['carpeta_id' => null]);
            DB::table('biblioteca_carpetas')->where('id', $id)->delete();
        });

        return response()->noContent();
    }

    // ------------------------------------------------------------------------------------------ elementos

    public function guardar(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        $v = $request->validate([
            'tipo' => ['required', Rule::in(self::TIPOS)],
            'nombre' => ['required', 'string', 'max:120'],
            'resumen' => ['nullable', 'string', 'max:200'],
            'carpeta_id' => ['nullable', 'integer'],
            'datos' => ['required', 'string', 'max:'.self::MAX_DATOS],
            'miniatura' => ['nullable', 'string', 'max:'.self::MAX_MINIATURA],
        ]);
        if (! $this->miniaturaValida($v['miniatura'] ?? null)) {
            return response()->json(['message' => 'La miniatura no es una imagen válida.'], 422);
        }
        if (! $this->carpetaPropia($uid, $v['carpeta_id'] ?? null)) {
            return $this->noEncontrado('Carpeta');
        }
        if (! $this->datosValidos($v['datos'])) {
            return response()->json(['message' => 'Los datos no son un archivo de la app.'], 422);
        }
        if (DB::table('biblioteca_elementos')->where('usuario_id', $uid)->count() >= self::MAX_ELEMENTOS) {
            return response()->json(['message' => 'Has llegado al máximo de '.self::MAX_ELEMENTOS.' elementos. Borra alguno.'], 422);
        }
        $fila = [
            'usuario_id' => $uid,
            'carpeta_id' => $v['carpeta_id'] ?? null,
            'tipo' => $v['tipo'],
            'nombre' => trim($v['nombre']),
            'resumen' => $v['resumen'] ?? null,
            'tamano' => strlen($v['datos']),
            'datos' => $v['datos'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($this->conMiniatura()) {
            $fila['miniatura'] = $v['miniatura'] ?? null;
        }
        $id = DB::table('biblioteca_elementos')->insertGetId($fila);

        return response()->json(['elemento' => self::elementoJson($this->elemento($uid, $id))], 201);
    }

    public function mostrar(Request $request, int $id): JsonResponse
    {
        $e = $this->elemento($request->user()->id, $id);
        if (! $e) {
            return $this->noEncontrado();
        }

        return response()->json(['elemento' => self::elementoJson($e) + ['datos' => $e->datos]]);
    }

    /** Renombrar, mover a otra carpeta o sobrescribir los datos (guardar encima). */
    public function editar(Request $request, int $id): JsonResponse
    {
        $uid = $request->user()->id;
        if (! $this->elemento($uid, $id)) {
            return $this->noEncontrado();
        }
        $v = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:120'],
            'resumen' => ['sometimes', 'nullable', 'string', 'max:200'],
            'carpeta_id' => ['sometimes', 'nullable', 'integer'],
            'datos' => ['sometimes', 'required', 'string', 'max:'.self::MAX_DATOS],
            'miniatura' => ['sometimes', 'nullable', 'string', 'max:'.self::MAX_MINIATURA],
        ]);
        if (array_key_exists('miniatura', $v) && ! $this->miniaturaValida($v['miniatura'])) {
            return response()->json(['message' => 'La miniatura no es una imagen válida.'], 422);
        }
        if (array_key_exists('carpeta_id', $v) && ! $this->carpetaPropia($uid, $v['carpeta_id'])) {
            return $this->noEncontrado('Carpeta');
        }
        if (array_key_exists('datos', $v) && ! $this->datosValidos($v['datos'])) {
            return response()->json(['message' => 'Los datos no son un archivo de la app.'], 422);
        }
        $cambios = ['updated_at' => now()];
        foreach (['nombre', 'resumen', 'carpeta_id'] as $k) {
            if (array_key_exists($k, $v)) {
                $cambios[$k] = is_string($v[$k]) ? trim($v[$k]) : $v[$k];
            }
        }
        if (array_key_exists('miniatura', $v) && $this->conMiniatura()) {
            $cambios['miniatura'] = $v['miniatura'];
        }
        if (array_key_exists('datos', $v)) {
            $cambios['datos'] = $v['datos'];
            $cambios['tamano'] = strlen($v['datos']);
        }
        DB::table('biblioteca_elementos')->where('id', $id)->update($cambios);

        return response()->json(['elemento' => self::elementoJson($this->elemento($uid, $id))]);
    }

    public function borrar(Request $request, int $id): Response|JsonResponse
    {
        $n = DB::table('biblioteca_elementos')->where('usuario_id', $request->user()->id)->where('id', $id)->delete();

        return $n ? response()->noContent() : $this->noEncontrado();
    }

    /** Solo se guarda lo que la app exporta: un objeto JSON con app = "dfd-battle". */
    private function datosValidos(string $datos): bool
    {
        $j = json_decode($datos, true, 64);

        return is_array($j) && ($j['app'] ?? null) === 'dfd-battle';
    }
}
