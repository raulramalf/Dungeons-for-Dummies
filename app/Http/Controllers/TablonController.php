<?php

namespace App\Http\Controllers;

use App\Models\Like;
use App\Models\Publicacion;
use App\Support\GuardarPublicacion;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** El Tablón: lo que la gente comparte (homebrew, enemigos y personajes) para verlo, darle «me gusta» o guardarlo. */
class TablonController extends Controller
{
    public function index(Request $request)
    {
        $tipo = array_key_exists((string) $request->query('tipo'), Publicacion::TIPOS) ? $request->query('tipo') : null;
        $modelos = $tipo ? [Publicacion::TIPOS[$tipo][0]] : array_column(Publicacion::TIPOS, 0);

        $publicaciones = Publicacion::query()
            ->whereHasMorph('publicable', $modelos)
            ->with(['usuario', 'publicable' => fn (MorphTo $m) => $m->morphWith([
                \App\Models\Clase::class => ['subclases'],
                \App\Models\Subclase::class => ['clase'],
                \App\Models\Personaje::class => ['raza', 'clase', 'subclase', 'estadisticas'],
            ])])
            ->withCount('likes')
            ->withExists(['likes as me_gusta' => fn ($q) => $q->where('user_id', Auth::id())])
            ->latest()->latest('id')
            ->simplePaginate(12)
            ->withQueryString();

        return view('tablon', ['publicaciones' => $publicaciones, 'tipo' => $tipo]);
    }

    /** Publicar algo propio. Vale aunque sea un borrador o no esté aprobado. */
    public function publicar(Request $request)
    {
        $v = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Publicacion::TIPOS))],
            'id' => ['required', 'integer'],
        ]);

        $modelo = Publicacion::TIPOS[$v['tipo']][0];
        $columna = in_array($v['tipo'], ['raza', 'clase', 'subclase', 'conjuro'], true) ? 'creada_por' : 'usuario_id';
        $cosa = $modelo::where($columna, Auth::id())->findOrFail($v['id']);

        $cosa->publicacion()->firstOrCreate([], ['usuario_id' => Auth::id()]);

        return back()->with('success', "«{$cosa->nombre}» está en el Tablón.");
    }

    public function destroy(Publicacion $publicacion)
    {
        abort_unless($publicacion->usuario_id === Auth::id() || Auth::user()->esAdmin(), 403);
        $publicacion->delete();

        return back()->with('success', 'Quitado del Tablón.');
    }

    public function like(Request $request, Publicacion $publicacion)
    {
        $mio = $publicacion->likes()->where('user_id', Auth::id())->first();
        $mio ? $mio->delete() : Like::create([
            'user_id' => Auth::id(),
            'likeable_id' => $publicacion->id,
            'likeable_type' => Publicacion::class,
        ]);

        return $request->expectsJson()
            ? response()->json(['liked' => ! $mio, 'count' => $publicacion->likes()->count()])
            : back();
    }

    public function guardar(Publicacion $publicacion)
    {
        $original = $publicacion->publicable;
        abort_unless($original, 404);

        GuardarPublicacion::para($original, Auth::id());

        $donde = match ($publicacion->tipo) {
            'enemigo' => 'tu bestiario', 'personaje' => 'tus personajes', default => 'tu homebrew',
        };

        return back()->with('success', "Copia de «{$original->nombre}» guardada en {$donde}.");
    }
}
