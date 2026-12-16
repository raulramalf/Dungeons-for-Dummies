<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sala de invitación: un enlace que el DM comparte con todos sus jugadores (ver la migración).
 *
 * DM (con sesión): crea la sala, ve quién quiere entrar y lo admite con su oferta WebRTC o lo rechaza.
 * Jugador (sin sesión; el código de la sala es la llave): pide entrar, recoge la oferta y deja su respuesta.
 */
class SalaController extends Controller
{
    private const HORAS = 4;
    private const MAX_SALAS = 3;
    private const MAX_ESPERA = 12;
    private const SOLICITUD_MIN = 10;
    private const MAX_SDP = 30000;
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private function noEncontrada(): JsonResponse
    {
        return response()->json(['message' => 'Enlace no válido o caducado.'], 404);
    }

    private function sala(string $codigo, ?int $usuarioId = null): ?object
    {
        $codigo = strtoupper($codigo);
        if (! preg_match('/^['.self::ALFABETO.']{8}$/', $codigo)) {
            return null;
        }
        $q = DB::table('salas')->where('codigo', $codigo)->where('expira_en', '>', now());
        if ($usuarioId !== null) {
            $q->where('usuario_id', $usuarioId);
        }

        return $q->first();
    }

    private function solicitud(object $sala, string $ticket): ?object
    {
        if (! preg_match('/^[a-f0-9]{16}$/', $ticket)) {
            return null;
        }

        return DB::table('sala_solicitudes')->where('sala_id', $sala->id)->where('ticket', $ticket)->where('expira_en', '>', now())->first();
    }

    // ------------------------------------------------------------------------------------------ DM

    /** Crea una sala nueva y devuelve su código. */
    public function store(Request $request): JsonResponse
    {
        $uid = $request->user()->id;
        DB::table('salas')->where('expira_en', '<', now())->delete();
        $vivas = DB::table('salas')->where('usuario_id', $uid)->orderByDesc('id')->pluck('id');
        if ($vivas->count() >= self::MAX_SALAS) {
            DB::table('salas')->whereIn('id', $vivas->slice(self::MAX_SALAS - 1))->delete();
        }
        do {
            $c = '';
            for ($i = 0; $i < 8; $i++) {
                $c .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (DB::table('salas')->where('codigo', $c)->exists());

        DB::table('salas')->insert(['usuario_id' => $uid, 'codigo' => $c, 'expira_en' => now()->addHours(self::HORAS), 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['code' => $c, 'expires_in' => self::HORAS * 3600], 201);
    }

    /** Cierra la sala: el enlace deja de funcionar. */
    public function destroy(Request $request, string $codigo): JsonResponse
    {
        $sala = $this->sala($codigo, $request->user()->id);
        if ($sala) {
            DB::table('salas')->where('id', $sala->id)->delete();
        }

        return response()->json(null, 204);
    }

    /** Quién quiere entrar y qué respuestas hay por recoger. Consultarla mantiene viva la sala. */
    public function solicitudes(Request $request, string $codigo): JsonResponse
    {
        $sala = $this->sala($codigo, $request->user()->id);
        if (! $sala) {
            return $this->noEncontrada();
        }
        DB::table('salas')->where('id', $sala->id)->update(['expira_en' => now()->addHours(self::HORAS), 'updated_at' => now()]);
        DB::table('sala_solicitudes')->where('sala_id', $sala->id)->where('expira_en', '<', now())->delete();

        $filas = DB::table('sala_solicitudes')->where('sala_id', $sala->id)->orderBy('id')->limit(50)->get();

        return response()->json(['solicitudes' => $filas->map(fn ($f) => [
            'ticket' => $f->ticket,
            'label' => $f->etiqueta,
            'state' => $f->estado,
            'answer' => $f->respuesta,
        ])->values()]);
    }

    /** Admite (con la oferta de conexión) o rechaza una solicitud. */
    public function decidir(Request $request, string $codigo, string $ticket): JsonResponse
    {
        $sala = $this->sala($codigo, $request->user()->id);
        $sol = $sala ? $this->solicitud($sala, $ticket) : null;
        if (! $sol) {
            return $this->noEncontrada();
        }
        $datos = $request->validate(['admit' => ['required', 'boolean'], 'offer' => ['nullable', 'string', 'max:'.self::MAX_SDP]]);
        if ($sol->estado !== 'espera') {
            return response()->json(['message' => 'Esa solicitud ya se resolvió.'], 409);
        }
        if (! $datos['admit']) {
            DB::table('sala_solicitudes')->where('id', $sol->id)->update(['estado' => 'rechazada', 'updated_at' => now()]);

            return response()->json(null, 204);
        }
        if (empty($datos['offer'])) {
            return response()->json(['message' => 'Falta la oferta de conexión.'], 422);
        }
        DB::table('sala_solicitudes')->where('id', $sol->id)->update(['estado' => 'admitida', 'oferta' => $datos['offer'], 'updated_at' => now()]);

        return response()->json(null, 204);
    }

    /** El DM ya recogió la respuesta (o descarta la solicitud): se borra. */
    public function descartar(Request $request, string $codigo, string $ticket): JsonResponse
    {
        $sala = $this->sala($codigo, $request->user()->id);
        $sol = $sala ? $this->solicitud($sala, $ticket) : null;
        if ($sol) {
            DB::table('sala_solicitudes')->where('id', $sol->id)->delete();
        }

        return response()->json(null, 204);
    }

    // ------------------------------------------------------------------------------------------ jugador

    /** Pide entrar a la sala. Devuelve el ticket con el que seguir la solicitud. */
    public function unirse(Request $request, string $codigo): JsonResponse
    {
        $datos = $request->validate(['label' => ['nullable', 'string', 'max:80']]);
        $sala = $this->sala($codigo);
        if (! $sala) {
            return $this->noEncontrada();
        }
        DB::table('sala_solicitudes')->where('sala_id', $sala->id)->where('expira_en', '<', now())->delete();
        $espera = DB::table('sala_solicitudes')->where('sala_id', $sala->id)->where('estado', 'espera')->count();
        if ($espera >= self::MAX_ESPERA) {
            return response()->json(['message' => 'Hay demasiadas solicitudes pendientes. Avisa al DM.'], 429);
        }
        // Solo texto: sin caracteres de control ni marcas, y con un tope de longitud.
        $etiqueta = trim(mb_substr(preg_replace('/[\p{C}<>]+/u', '', (string) ($datos['label'] ?? '')), 0, 40)) ?: 'Jugador';
        $ticket = bin2hex(random_bytes(8));
        DB::table('sala_solicitudes')->insert([
            'sala_id' => $sala->id, 'ticket' => $ticket, 'etiqueta' => $etiqueta, 'estado' => 'espera',
            'expira_en' => now()->addMinutes(self::SOLICITUD_MIN), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return response()->json(['ticket' => $ticket, 'expires_in' => self::SOLICITUD_MIN * 60], 201);
    }

    /** El jugador pregunta si ya lo admitieron: devuelve la oferta cuando la hay. */
    public function estado(string $codigo, string $ticket): JsonResponse
    {
        $sala = $this->sala($codigo);
        $sol = $sala ? $this->solicitud($sala, $ticket) : null;
        if (! $sol) {
            return $this->noEncontrada();
        }

        return response()->json(['state' => $sol->estado, 'offer' => $sol->estado === 'admitida' && $sol->respuesta === null ? $sol->oferta : null]);
    }

    /** El jugador deja su respuesta de conexión (solo una, y solo si fue admitido). */
    public function responder(Request $request, string $codigo, string $ticket): JsonResponse
    {
        $datos = $request->validate(['answer' => ['required', 'string', 'max:'.self::MAX_SDP]]);
        $sala = $this->sala($codigo);
        $sol = $sala ? $this->solicitud($sala, $ticket) : null;
        if (! $sol) {
            return $this->noEncontrada();
        }
        $tocadas = DB::table('sala_solicitudes')->where('id', $sol->id)->where('estado', 'admitida')->whereNull('respuesta')->whereNotNull('oferta')
            ->update(['respuesta' => $datos['answer'], 'oferta' => null, 'updated_at' => now()]);

        return $tocadas ? response()->json(null, 204) : response()->json(['message' => 'Todavía no te han admitido.'], 409);
    }
}
