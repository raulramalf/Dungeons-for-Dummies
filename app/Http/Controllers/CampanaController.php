<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\Enemigo;
use App\Models\Sesion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CampanaController extends Controller
{
    public function index()
    {
        $campanasDM = Campana::where('dungeon_master_id', Auth::id())
                            ->withCount('sesiones')
                            ->orderBy('created_at', 'desc')
                            ->get();

        $campanasJugador = Campana::whereHas('usuarios', function($q) {
                                        $q->where('usuario_id', Auth::id());
                                })
                                ->with('dungeonMaster:id,nombre') // evita una consulta por campaña en la vista
                                ->withCount('sesiones')
                                ->orderBy('created_at', 'desc')
                                ->get();

        $misPersonajes = \App\Models\Personaje::where('usuario_id', Auth::id())
                                            ->where('activo', 1)
                                            ->get();

        return view('campanyas', compact('campanasDM', 'campanasJugador', 'misPersonajes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'       => ['required', 'string', 'max:255'],
            'descripcion'  => ['nullable', 'string', 'max:5000'],
            'ambientacion' => ['nullable', 'string', 'max:255'],
            'nivel_inicial'=> ['required', 'integer', 'min:1', 'max:20'],
            'nivel_maximo' => ['nullable', 'integer', 'min:1', 'max:20'],
            'estado'       => ['required', 'in:activa,pausada,finalizada'],
            'tema'         => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\Tema::claves())],
        ]);

        Campana::create([
            'tema'              => $request->tema ?: null,
            'dungeon_master_id' => Auth::id(),
            'nombre'            => $request->nombre,
            'descripcion'       => $request->descripcion,
            'ambientacion'      => $request->ambientacion,
            'estado'            => $request->estado,
            'nivel_inicial'     => $request->nivel_inicial,
            'nivel_maximo'      => $request->nivel_maximo,
            'codigo_invitacion' => Campana::generarCodigo(),
        ]);

        return redirect('/campanyas')->with('success', 'Campaña creada correctamente.');
    }

   public function show($id)
    {
        $campana = Campana::where('id', $id)
            ->with([
                'sesiones',
                'enemigos',
                'carpetas',
                'personajes' => function($q) {
                    $q->withPivot('estado', 'historia_visible')->with(['usuario', 'clase', 'raza']);
                },
                'usuarios',
                'notas',
                'dungeonMaster',
            ])
            ->firstOrFail();

        // Solo su máster y sus jugadores. 404 y no 403: no se revela qué campañas existen.
        abort_unless(Auth::user()->can('view', $campana), 404);

        // La paleta de la campaña manda sobre la de cada persona mientras se está dentro de ella
        if ($campana->tema) {
            request()->attributes->set('tema_campana', $campana->tema);
        }

        $esDM = $campana->dungeon_master_id === Auth::id();
        $enemigos = $esDM ? Enemigo::where('usuario_id', Auth::id())->get() : collect();
        
        // Personajes agrupados por usuario
        $personajesPorUsuario = $campana->personajes->groupBy('usuario_id');
        
        // Mis personajes disponibles para añadir (si soy jugador)
        $misPersonajes = !$esDM ? \App\Models\Personaje::where('usuario_id', Auth::id())
                                                        ->where('activo', 1)
                                                        ->get() : collect();

        return view('campana-detalle', compact('campana', 'enemigos', 'esDM', 'personajesPorUsuario', 'misPersonajes'));
    }

    public function update(Request $request, $id)
    {
        $campana = Campana::where('id', $id)
                          ->where('dungeon_master_id', Auth::id())
                          ->firstOrFail();

        $request->validate([
            'nombre'       => ['required', 'string', 'max:255'],
            'descripcion'  => ['nullable', 'string', 'max:5000'],
            'ambientacion' => ['nullable', 'string', 'max:255'],
            'nivel_inicial'=> ['required', 'integer', 'min:1', 'max:20'],
            'nivel_maximo' => ['nullable', 'integer', 'min:1', 'max:20'],
            'estado'       => ['required', 'in:activa,pausada,finalizada'],
            'tema'         => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\Tema::claves())],
        ]);

        $campana->update($request->only([
            'nombre', 'descripcion', 'ambientacion',
            'estado', 'nivel_inicial', 'nivel_maximo',
        ]) + ['tema' => $request->tema ?: null]);

        return redirect('/campanyas')->with('success', 'Campaña actualizada correctamente.');
    }

    public function destroy($id)
    {
        $campana = Campana::where('id', $id)
                          ->where('dungeon_master_id', Auth::id())
                          ->firstOrFail();
        $campana->delete();

        return redirect('/campanyas')->with('success', 'Campaña eliminada.');
    }

    public function unirse(Request $request)
    {
        $request->validate([
            'codigo_invitacion' => ['required', 'string', 'max:8'],
            // Solo un personaje propio
            'personaje_id'      => ['nullable', \Illuminate\Validation\Rule::exists('personajes', 'id')->where('usuario_id', Auth::id())],
        ]);

        $campana = Campana::where('codigo_invitacion', strtoupper(trim($request->codigo_invitacion)))
                        ->whereIn('estado', ['activa', 'pausada'])
                        ->first();

        if (!$campana) {
            return back()->withErrors(['codigo_invitacion' => 'Código inválido o campaña finalizada.']);
        }

        if ($campana->dungeon_master_id === Auth::id()) {
            return back()->withErrors(['codigo_invitacion' => 'Ya eres el Dungeon Master de esta campaña.']);
        }

        $campana->usuarios()->syncWithoutDetaching([
            Auth::id() => ['rol' => 'jugador']
        ]);

        // Vincular personaje si se seleccionó uno
        if ($request->personaje_id) {
            $campana->personajes()->syncWithoutDetaching([
                $request->personaje_id => ['estado' => 'activo']
            ]);
        }

        return redirect('/campanyas/' . $campana->id)->with('success', 'Te has unido a la campaña.');
    }

    public function añadirEnemigo(Request $request, $id)
    {
        $campana = Campana::where('id', $id)
                          ->where('dungeon_master_id', Auth::id())
                          ->firstOrFail();

        $request->validate([
            // Solo de tu propio bestiario
            'enemigo_id' => ['required', \Illuminate\Validation\Rule::exists('enemigos', 'id')->where('usuario_id', Auth::id())],
            'carpeta_campana_id' => ['nullable', \Illuminate\Validation\Rule::exists('carpetas_campana', 'id')->where('campana_id', $campana->id)],
        ]);

        $campana->enemigos()->syncWithoutDetaching([
            $request->enemigo_id => [
                'visible_jugadores' => $request->has('visible_jugadores'),
                'carpeta_campana_id' => $request->input('carpeta_campana_id') ?: null,
            ]
        ]);

        return back()->with('success', 'Enemigo añadido a la campaña.');
    }

    public function quitarEnemigo($campana_id, $enemigo_id)
    {
        $campana = Campana::where('id', $campana_id)
                          ->where('dungeon_master_id', Auth::id())
                          ->firstOrFail();

        $campana->enemigos()->detach($enemigo_id);

        return back()->with('success', 'Enemigo eliminado de la campaña.');
    }

    public function añadirSesion(Request $request, $id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $request->validate([
            'titulo'        => ['required', 'string', 'max:255'],
            'numero_sesion' => ['required', 'integer', 'min:1'],
            'fecha_sesion'  => ['nullable', 'date_format:Y-m-d'],
            'hora_sesion'   => ['nullable', 'date_format:H:i'],
            'duracion_minutos' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'resumen'       => ['nullable', 'string', 'max:60000'],
        ]);

        $fecha = Sesion::combinarFechaHora($request->fecha_sesion, $request->hora_sesion);

        $campana->sesiones()->create([
            'titulo'            => $request->titulo,
            'numero_sesion'     => $request->numero_sesion,
            'fecha_sesion'      => $fecha,
            'resumen'           => $request->resumen,
            'duracion_minutos'  => $request->duracion_minutos,
            'estado'            => Sesion::estadoParaFecha($fecha),
        ]);

        return back()->with('success', 'Sesión añadida correctamente.');
    }

    public function editarSesion(Request $request, $id, $sesion_id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $sesion = $campana->sesiones()->findOrFail($sesion_id);

        $request->validate([
            'titulo'        => ['required', 'string', 'max:255'],
            'numero_sesion' => ['required', 'integer', 'min:1'],
            'fecha_sesion'  => ['nullable', 'date_format:Y-m-d'],
            'hora_sesion'   => ['nullable', 'date_format:H:i'],
            'duracion_minutos' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'resumen'       => ['nullable', 'string', 'max:60000'],
        ]);

        $fecha = Sesion::combinarFechaHora($request->fecha_sesion, $request->hora_sesion);

        $sesion->update([
            'titulo'           => $request->titulo,
            'numero_sesion'    => $request->numero_sesion,
            'fecha_sesion'     => $fecha,
            'resumen'          => $request->resumen,
            'duracion_minutos' => $request->duracion_minutos,
            // Una sesión cancelada se queda cancelada; el resto sigue a la fecha
            'estado'           => $sesion->estado === 'cancelada' ? 'cancelada' : Sesion::estadoParaFecha($fecha),
        ]);

        return back()->with('success', 'Sesión actualizada correctamente.');
    }

    /**
     * Desde el calendario de Inicio: reserva un día (y hora opcional) para una campaña
     * que diriges. El número de sesión se calcula solo.
     */
    public function asignarDia(Request $request)
    {
        $datos = $request->validate([
            'campana_id' => ['required', 'integer'],
            'fecha'      => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'hora'       => ['nullable', 'date_format:H:i'],
            'titulo'     => ['nullable', 'string', 'max:255'],
        ]);

        $campana = Campana::where('id', $datos['campana_id'])
                          ->where('dungeon_master_id', Auth::id())
                          ->firstOrFail();

        $numero = (int) $campana->sesiones()->max('numero_sesion') + 1;
        $fecha  = Sesion::combinarFechaHora($datos['fecha'], $datos['hora'] ?? null);

        $campana->sesiones()->create([
            'titulo'        => trim($datos['titulo'] ?? '') ?: 'Sesión '.$numero,
            'numero_sesion' => $numero,
            'fecha_sesion'  => $fecha,
            'estado'        => 'planificada',
        ]);

        return redirect('/')->with('success', 'Día asignado a «'.$campana->nombre.'».');
    }

    public function eliminarSesion($id, $sesion_id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $campana->sesiones()->findOrFail($sesion_id)->delete();

        return back()->with('success', 'Sesión eliminada.');
    }

    public function expulsarJugador($id, $usuario_id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $campana->usuarios()->detach($usuario_id);
        // Sus personajes salen también: si no, seguirían en la campaña sin que su dueño pudiera verla
        $campana->personajes()->detach(
            \App\Models\Personaje::where('usuario_id', $usuario_id)->pluck('id')
        );

        return back()->with('success', 'Jugador expulsado de la campaña.');
    }

    public function añadirPersonaje(Request $request, $id)
    {
        $campana = Campana::findOrFail($id);

        // Solo un jugador de la campaña, y solo con un personaje propio
        abort_unless(Auth::user()->can('view', $campana), 404);

        $request->validate([
            'personaje_id' => ['required', \Illuminate\Validation\Rule::exists('personajes', 'id')->where('usuario_id', Auth::id())],
        ]);

        $campana->personajes()->syncWithoutDetaching([
            $request->personaje_id => ['estado' => 'activo']
        ]);

        return back()->with('success', 'Personaje añadido a la campaña.');
    }

    public function guardarNotas(Request $request, $id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $campana->update(['notas_dm' => $request->notas_dm]);

        return back()->with('success', 'Notas guardadas correctamente.');
    }

    public function crearNota(Request $request, $id)
{
    $campana = Campana::where('id', $id)
                      ->where('dungeon_master_id', Auth::id())
                      ->firstOrFail();

    $request->validate([
        'titulo'    => ['required', 'string', 'max:255'],
        'contenido' => ['required', 'string', 'max:20000'],
    ]);

    $campana->notas()->create([
            'titulo'             => $request->titulo,
            'contenido'          => $request->contenido,
            'visible_jugadores'  => $request->has('visible_jugadores'),
        ]);

        return back()->with('success', 'Nota añadida correctamente.');
    }

    public function eliminarNota($id, $nota_id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $campana->notas()->findOrFail($nota_id)->delete();

        return back()->with('success', 'Nota eliminada.');
    }

    public function editarNota(Request $request, $id, $nota_id)
    {
        $campana = Campana::where('id', $id)
                        ->where('dungeon_master_id', Auth::id())
                        ->firstOrFail();

        $request->validate([
            'titulo'    => ['required', 'string', 'max:255'],
            'contenido' => ['required', 'string', 'max:20000'],
        ]);

        $campana->notas()->findOrFail($nota_id)->update([
            'titulo'            => $request->titulo,
            'contenido'         => $request->contenido,
            'visible_jugadores' => $request->has('visible_jugadores'),
        ]);

        return back()->with('success', 'Nota actualizada correctamente.');
    }

    public function toggleHistoriaVisible(Request $request, $id)
    {
        $campana = Campana::findOrFail($id);
        
        $misPersonajesIds = \App\Models\Personaje::where('usuario_id', auth()->id())
            ->pluck('id');

        $personaje = $campana->personajes()
            ->withPivot('historia_visible', 'estado')
            ->whereIn('personaje_campana.personaje_id', $misPersonajesIds)
            ->first();

        if (!$personaje) abort(403);

        $actual = $personaje->pivot->historia_visible;
        $campana->personajes()->updateExistingPivot($personaje->id, [
            'historia_visible' => !$actual,
        ]);

        return back()->with('success', $actual ? 'Historia ocultada.' : 'Historia visible para todos.');
    }
}