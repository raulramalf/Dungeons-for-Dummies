<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\Enemigo;
use Illuminate\Http\Request;
use App\Models\CarpetaEnemigo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnemigoController extends Controller
{
    public function index()
    {
        $enemigos = Enemigo::where('usuario_id', Auth::id())->with('publicacion')->orderByDesc('es_boss')->orderBy('nombre')->get();
        $carpetas = CarpetaEnemigo::where('usuario_id', Auth::id())->with('boss:id,nombre')->orderBy('nombre')->get();
        // Sugerencias de nombre al crear carpetas: las campañas que diriges
        $campanas = Campana::where('dungeon_master_id', Auth::id())->orderBy('nombre')->pluck('nombre', 'id');
        return view('enemigos', compact('enemigos', 'carpetas', 'campanas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'              => ['required', 'string', 'max:255'],
            'tipo'                => ['required', 'string', 'max:255'],
            'tamaño'              => ['required', 'string', 'max:255'],
            'clase_de_desafio'    => ['required', 'numeric', 'between:0,30'],
            'puntos_de_experiencia' => ['required', 'integer', 'between:0,1000000'],
            'clase_de_armadura'   => ['required', 'integer', 'between:0,99'],
            'puntos_de_golpe'     => ['required', 'string', 'max:255'],
            'velocidad'           => ['required', 'string', 'max:255'],
            'fuerza'              => ['required', 'integer', 'between:1,30'],
            'destreza'            => ['required', 'integer', 'between:1,30'],
            'constitucion'        => ['required', 'integer', 'between:1,30'],
            'inteligencia'        => ['required', 'integer', 'between:1,30'],
            'sabiduria'           => ['required', 'integer', 'between:1,30'],
            'carisma'             => ['required', 'integer', 'between:1,30'],
            ...self::reglasTextoLibre(),
            'carpeta_id'          => ['nullable', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
            'imagen'              => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'encuadre'              => ['nullable', 'array:x,y,zoom'],
            'encuadre.x'            => ['nullable', 'integer', 'between:0,100'],
            'encuadre.y'            => ['nullable', 'integer', 'between:0,100'],
            'encuadre.zoom'         => ['nullable', 'integer', 'between:100,300'],
        ]);

        $imagenPath = null;
        if ($request->hasFile('imagen')) {
            $imagenPath = $request->file('imagen')->store('enemigos', 'public');
        }

        Enemigo::create([
            'usuario_id'            => Auth::id(),
            'carpeta_id'            => $request->carpeta_id ?: null,
            'nombre'                => $request->nombre,
            'descripcion'           => $request->descripcion,
            'tipo'                  => $request->tipo,
            'tamaño'                => $request->tamaño,
            'alineamiento'          => $request->alineamiento,
            'clase_de_desafio'      => $request->clase_de_desafio,
            'puntos_de_experiencia' => $request->puntos_de_experiencia,
            'clase_de_armadura'     => $request->clase_de_armadura,
            'tipo_armadura'         => $request->tipo_armadura,
            'puntos_de_golpe'       => $request->puntos_de_golpe,
            'velocidad'             => $request->velocidad,
            'velocidades_especiales' => $request->velocidades_especiales,
            'fuerza'                => $request->fuerza,
            'destreza'              => $request->destreza,
            'constitucion'          => $request->constitucion,
            'inteligencia'          => $request->inteligencia,
            'sabiduria'             => $request->sabiduria,
            'carisma'               => $request->carisma,
            'tiradas_salvacion'     => $request->tiradas_salvacion,
            'competencias'          => $request->competencias,
            'resistencias'          => $request->resistencias,
            'inmunidades_daño'      => $request->inmunidades_daño,
            'vulnerabilidades'      => $request->vulnerabilidades,
            'inmunidades_condicion' => $request->inmunidades_condicion,
            'sentidos'              => $request->sentidos,
            'idiomas'               => $request->idiomas,
            'rasgos_especiales'     => $request->rasgos_especiales,
            'acciones'              => $request->acciones,
            'acciones_adicionales'  => $request->acciones_adicionales,
            'reacciones'            => $request->reacciones,
            'acciones_legendarias'  => $request->acciones_legendarias,
            'visible_jugadores'     => $request->has('visible_jugadores'),
            'es_boss'               => $request->has('es_boss'),
            'imagen'                => $imagenPath,
            'encuadre'              => $request->input('encuadre'),
        ]);

        return redirect('/enemigos')->with('success', 'Enemigo creado correctamente.');
    }

    /** Copia un enemigo con el siguiente número libre: «Zombi» → «Zombi 2». */
    public function duplicar($id)
    {
        $enemigo = Enemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();

        $base = preg_replace('/\s+\d+$/u', '', $enemigo->nombre);
        $mayor = Enemigo::where('usuario_id', Auth::id())->pluck('nombre')
            ->map(fn ($n) => preg_match('/^' . preg_quote($base, '/') . '\s+(\d+)$/u', $n, $m) ? (int) $m[1] : 1)
            ->max();

        $copia = $enemigo->replicate();
        $copia->nombre = Str::limit($base, 240, '') . ' ' . ($mayor + 1);

        // Copia propia de la imagen: al cambiarla en uno se borra el archivo anterior
        $copia->imagen = null;
        if ($enemigo->imagen && Storage::disk('public')->exists($enemigo->imagen)) {
            $destino = 'enemigos/' . Str::random(40) . '.' . pathinfo($enemigo->imagen, PATHINFO_EXTENSION);
            Storage::disk('public')->copy($enemigo->imagen, $destino);
            $copia->imagen = $destino;
        }
        $copia->save();

        return back()->with('success', "Creado «{$copia->nombre}».");
    }

    public function destroy($id)
    {
        $enemigo = Enemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();
        $enemigo->delete();
        return redirect('/enemigos')->with('success', 'Enemigo eliminado.');
    }

    public function show($id)
    {
        $enemigo = Enemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();
        // La URL depende del disco (local o bucket): el navegador no debe construirla
        return response()->json($enemigo->toArray() + [
            'imagen_url' => $enemigo->imagen ? Storage::disk('public')->url($enemigo->imagen) : null,
        ]);
    }

    public function update(Request $request, $id)
    {
        $enemigo = Enemigo::where('id', $id)->where('usuario_id', Auth::id())->firstOrFail();

        $request->validate([
            'nombre'                => ['required', 'string', 'max:255'],
            'tipo'                  => ['required', 'string', 'max:255'],
            'tamaño'                => ['required', 'string', 'max:255'],
            'clase_de_desafio'      => ['required', 'numeric', 'between:0,30'],
            'puntos_de_experiencia' => ['required', 'integer', 'between:0,1000000'],
            'clase_de_armadura'     => ['required', 'integer', 'between:0,99'],
            'puntos_de_golpe'       => ['required', 'string', 'max:255'],
            'velocidad'             => ['required', 'string', 'max:255'],
            'fuerza'                => ['required', 'integer', 'between:1,30'],
            'destreza'              => ['required', 'integer', 'between:1,30'],
            'constitucion'          => ['required', 'integer', 'between:1,30'],
            'inteligencia'          => ['required', 'integer', 'between:1,30'],
            'sabiduria'             => ['required', 'integer', 'between:1,30'],
            'carisma'               => ['required', 'integer', 'between:1,30'],
            ...self::reglasTextoLibre(),
            'carpeta_id'            => ['nullable', Rule::exists('carpetas_enemigos', 'id')->where('usuario_id', Auth::id())],
            'imagen'                => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
            'encuadre'              => ['nullable', 'array:x,y,zoom'],
            'encuadre.x'            => ['nullable', 'integer', 'between:0,100'],
            'encuadre.y'            => ['nullable', 'integer', 'between:0,100'],
            'encuadre.zoom'         => ['nullable', 'integer', 'between:100,300'],
        ]);

        $imagenPath = $enemigo->imagen;
        if ($request->hasFile('imagen')) {
            if ($enemigo->imagen) {
                \Storage::disk('public')->delete($enemigo->imagen);
            }
            $imagenPath = $request->file('imagen')->store('enemigos', 'public');
        }

        $enemigo->update([
            'carpeta_id'            => $request->carpeta_id ?: null,
            'nombre'                => $request->nombre,
            'descripcion'           => $request->descripcion,
            'tipo'                  => $request->tipo,
            'tamaño'                => $request->tamaño,
            'alineamiento'          => $request->alineamiento,
            'clase_de_desafio'      => $request->clase_de_desafio,
            'puntos_de_experiencia' => $request->puntos_de_experiencia,
            'clase_de_armadura'     => $request->clase_de_armadura,
            'tipo_armadura'         => $request->tipo_armadura,
            'puntos_de_golpe'       => $request->puntos_de_golpe,
            'velocidad'             => $request->velocidad,
            'fuerza'                => $request->fuerza,
            'destreza'              => $request->destreza,
            'constitucion'          => $request->constitucion,
            'inteligencia'          => $request->inteligencia,
            'sabiduria'             => $request->sabiduria,
            'carisma'               => $request->carisma,
            'resistencias'          => $request->resistencias,
            'inmunidades_daño'      => $request->inmunidades_daño,
            'sentidos'              => $request->sentidos,
            'idiomas'               => $request->idiomas,
            'acciones'              => $request->acciones,
            'rasgos_especiales'     => $request->rasgos_especiales,
            // 'visible_jugadores' no se toca: el formulario no tiene ese campo y antes se
            // ponía a false en cada edición, ocultando el enemigo a los jugadores.
            'es_boss'               => $request->has('es_boss'),
            'imagen'                => $imagenPath,
            'encuadre'              => $request->input('encuadre'),
        ]);

        return redirect('/enemigos')->with('success', 'Enemigo actualizado correctamente.');
    }

    /**
     * Campos de texto libre del enemigo que antes no se validaban. Las columnas son longText:
     * sin tope, un formulario manipulado podía guardar megas por campo y llenar la base gratuita.
     */
    private static function reglasTextoLibre(): array
    {
        $cortos = ['alineamiento', 'tipo_armadura'];
        $largos = ['descripcion', 'velocidades_especiales', 'tiradas_salvacion', 'competencias', 'resistencias',
            'inmunidades_daño', 'vulnerabilidades', 'inmunidades_condicion', 'sentidos', 'idiomas',
            'rasgos_especiales', 'acciones', 'acciones_adicionales', 'reacciones', 'acciones_legendarias'];

        return array_fill_keys($cortos, ['nullable', 'string', 'max:255'])
            + array_fill_keys($largos, ['nullable', 'string', 'max:10000']);
    }
}
