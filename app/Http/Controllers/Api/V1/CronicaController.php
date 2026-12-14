<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Campana;
use App\Models\Sesion;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Devuelve a la web la crónica de un combate: como sesión nueva o añadida al resumen de una existente. */
class CronicaController extends Controller
{
    /** Tope del resumen completo: evita que una app con un fallo llene la base de datos. */
    private const MAX_RESUMEN = 60000;

    private function campanaDelDm(Request $request, int $id): Campana
    {
        return Campana::where('id', $id)->where('dungeon_master_id', $request->user()->id)->firstOrFail();
    }

    /** Crea una sesión ya celebrada con la crónica como resumen. */
    public function store(Request $request, int $id): JsonResponse
    {
        $campana = $this->campanaDelDm($request, $id);

        $datos = $request->validate([
            'titulo' => ['nullable', 'string', 'max:255'],
            'resumen' => ['required', 'string', 'max:'.self::MAX_RESUMEN],
            'duracion_minutos' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'fecha_sesion' => ['nullable', 'date'],
        ]);

        $fecha = isset($datos['fecha_sesion']) ? \Carbon\Carbon::parse($datos['fecha_sesion']) : now();

        $sesion = $campana->sesiones()->create([
            'titulo' => $datos['titulo'] ?? 'Combate del '.$fecha->format('d/m/Y'),
            'numero_sesion' => ((int) $campana->sesiones()->max('numero_sesion')) + 1,
            'fecha_sesion' => $fecha,
            'resumen' => $datos['resumen'],
            'duracion_minutos' => $datos['duracion_minutos'] ?? null,
            'estado' => 'completada',
        ]);

        return response()->json(ApiPresenter::sesion($sesion), 201);
    }

    /** Añade la crónica al final del resumen de una sesión existente (o la reemplaza si se pide). */
    public function anexar(Request $request, int $id, int $sesion): JsonResponse
    {
        $campana = $this->campanaDelDm($request, $id);
        $sesion = $campana->sesiones()->findOrFail($sesion);

        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:'.self::MAX_RESUMEN],
            'modo' => ['nullable', 'in:anexar,reemplazar'],
            'duracion_minutos' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        // Por defecto se conserva lo que el DM ya escribió: añadir nunca pisa su resumen.
        $reemplaza = ($datos['modo'] ?? 'anexar') === 'reemplazar';
        $resumen = $reemplaza || blank($sesion->resumen)
            ? $datos['texto']
            : rtrim($sesion->resumen)."\n\n---\n\n".$datos['texto'];

        if (mb_strlen($resumen) > self::MAX_RESUMEN) {
            throw ValidationException::withMessages(['texto' => 'El resumen resultante es demasiado largo.']);
        }

        $sesion->update([
            'resumen' => $resumen,
            'duracion_minutos' => $datos['duracion_minutos'] ?? $sesion->duracion_minutos,
            // Una sesión cancelada se queda cancelada; las demás pasan a completadas.
            'estado' => $sesion->estado === 'cancelada' ? 'cancelada' : 'completada',
        ]);

        return response()->json(ApiPresenter::sesion($sesion->fresh()));
    }
}
