<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use App\Models\Clase;
use App\Models\Personaje;
use App\Models\Raza;
use App\Models\Subclase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Razas y clases creadas por los jugadores. Sin lo obligatorio quedan en borrador;
 * completas son privadas; con el visto bueno del máster las usa toda la campaña.
 */
class HomebrewController extends Controller
{
    public const TAMANOS = ['Pequeño', 'Mediano', 'Grande'];
    public const DADOS = ['d6', 'd8', 'd10', 'd12'];
    public const SIGLAS = ['Fuerza' => 'STR', 'Destreza' => 'DEX', 'Constitucion' => 'CON', 'Inteligencia' => 'INT', 'Sabiduria' => 'WIS', 'Carisma' => 'CHA'];

    public function index()
    {
        $yo = Auth::id();
        $mias = fn (string $modelo) => $modelo::where('creada_por', $yo)->whereNotNull('estado')->with(['campana', 'publicacion'])->orderBy('nombre')->get();
        $dirijo = Campana::where('dungeon_master_id', $yo)->pluck('id');
        $pendientes = fn (string $modelo) => $modelo::where('estado', 'pendiente')->whereIn('campana_id', $dirijo)->with('campana')->get();

        // Los administradores ven todo el homebrew para poder publicarlo a toda la web
        $todos = fn (string $modelo) => Auth::user()->esAdmin()
            ? $modelo::whereNotNull('estado')->with('campana')->orderBy('nombre')->get()
            : collect();

        return view('homebrew.index', [
            'todos' => ['raza' => $todos(Raza::class), 'clase' => $todos(Clase::class)],
            'objetos' => \App\Models\Objeto::where('usuario_id', $yo)->with(['campanas', 'publicacion'])->orderBy('nombre')->get(),
            'dirijo' => Campana::where('dungeon_master_id', $yo)->orderBy('nombre')->pluck('nombre', 'id'),
            'autores' => \App\Models\Usuario::pluck('nombre', 'id'),
            'grupos' => ['raza' => $mias(Raza::class), 'clase' => $mias(Clase::class)],
            'pendientes' => ['raza' => $pendientes(Raza::class), 'clase' => $pendientes(Clase::class)],
            'campanas' => Raza::campanasDe($yo)->orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    public function create(Request $request, string $tipo)
    {
        $modelo = $this->modelo($tipo);
        $item = new $modelo();

        // «Partir de una existente»: copia todo menos la identidad
        if ($base = $modelo::visiblesPara(Auth::id())->find($request->integer('desde'))) {
            $item = $base->replicate(['estado', 'campana_id', 'creada_por', 'personalizada', 'imagen']);
            $item->nombre = $base->nombre . ' (variante)';
        }

        return $this->formulario($tipo, $item);
    }

    public function store(Request $request, string $tipo)
    {
        $modelo = $this->modelo($tipo);
        $item = new $modelo();
        $item->forceFill($this->datos($request, $tipo));
        $item->creada_por = Auth::id();
        $this->ponerEstado($item, $tipo);
        $this->ponerImagen($request, $item, $tipo);
        $item->save();

        return redirect()->route('homebrew.edit', [$tipo, $item->id])->with('success', $this->aviso($item));
    }

    public function edit(Request $request, string $tipo, int $id)
    {
        return $this->formulario($tipo, $this->propio($tipo, $id), $request->integer('subclase'));
    }

    public function update(Request $request, string $tipo, int $id)
    {
        $item = $this->propio($tipo, $id);
        $item->forceFill($this->datos($request, $tipo));
        $this->ponerEstado($item, $tipo);
        $this->ponerImagen($request, $item, $tipo);
        $item->save();

        return redirect()->route('homebrew.edit', [$tipo, $item->id])->with('success', $this->aviso($item));
    }

    public function destroy(string $tipo, int $id)
    {
        $item = $this->propio($tipo, $id);
        if ($item->personajes()->exists()) {
            return back()->withErrors(['homebrew' => 'Hay personajes que la usan: no se puede eliminar.']);
        }
        if ($tipo === 'clase') {
            $item->subclases()->delete();
        }
        $item->delete();
        if ($tipo === 'raza' && $item->imagen) {
            Storage::disk('public')->delete($item->imagen);
        }

        return redirect()->route('homebrew.index')->with('success', 'Eliminada.');
    }

    /** El autor la propone para una campaña; si él es el máster, queda aprobada. */
    public function proponer(Request $request, string $tipo, int $id)
    {
        $item = $this->propio($tipo, $id);
        abort_if($item->estado === 'borrador', 422, 'Completa lo obligatorio antes de compartirla.');

        $campana = $item::campanasDe(Auth::id())->findOrFail($request->integer('campana_id'));
        $item->campana_id = $campana->id;
        $item->estado = $campana->dungeon_master_id === Auth::id() ? 'campana' : 'pendiente';
        $item->save();

        return back()->with('success', $item->estado === 'campana'
            ? "Disponible en «{$campana->nombre}»."
            : "Enviada al máster de «{$campana->nombre}».");
    }

    public function retirar(string $tipo, int $id)
    {
        $item = $this->propio($tipo, $id);
        if ($item->estado !== 'borrador') {
            $item->estado = 'privada';
            $item->campana_id = null;
            $item->save();
        }

        return back()->with('success', 'Ahora solo la ves tú.');
    }

    /** Aprobar o rechazar: solo el máster de la campaña a la que se propuso. */
    public function resolver(Request $request, string $tipo, int $id)
    {
        $item = $this->modelo($tipo)::where('estado', 'pendiente')->findOrFail($id);
        abort_unless($item->campana?->dungeon_master_id === Auth::id(), 403);

        $aprobar = $request->input('decision') === 'aprobar';
        $item->estado = $aprobar ? 'campana' : 'privada';
        if (! $aprobar) {
            $item->campana_id = null;
        }
        $item->save();

        return back()->with('success', $aprobar ? 'Aprobada para la campaña.' : 'Rechazada.');
    }

    /** Solo admin: publicar para todo el mundo, o retirarlo (vuelve a ser solo del autor). */
    public function publicar(Request $request, string $tipo, int $id)
    {
        abort_unless(Auth::user()->esAdmin(), 403);
        $item = $this->modelo($tipo)::whereNotNull('estado')->findOrFail($id);
        abort_if($item->estado === 'borrador', 422, 'Está sin completar.');

        $global = $request->input('decision') === 'global';
        $item->estado = $global ? 'global' : 'privada';
        $item->campana_id = null;
        $item->save();

        return back()->with('success', $global
            ? "«{$item->nombre}» ya está disponible para todo el mundo."
            : "«{$item->nombre}» ha dejado de ser global.");
    }

    public function guardarSubclase(Request $request, int $id)
    {
        $clase = $this->propio('clase', $id);
        $v = $request->validate([
            'subclase_id' => ['nullable', 'integer'],
            'sub_nombre' => ['required', 'string', 'max:100'],
            'sub_descripcion' => ['nullable', 'string', 'max:5000'],
            'sub_nivel' => ['required', 'integer', 'min:1', 'max:20'],
        ] + $this->reglasRasgos());

        $sub = ($v['subclase_id'] ?? null) ? $clase->subclases()->findOrFail($v['subclase_id']) : new Subclase();
        $sub->forceFill([
            'clase_id' => $clase->id,
            'nombre' => $v['sub_nombre'],
            'descripcion' => $v['sub_descripcion'] ?? null,
            'nivel_disponible' => $v['sub_nivel'],
            'rasgos' => $this->rasgos($request),
        ])->save();

        // Cambiar las subclases de un jugador en una campaña vuelve a revisión
        $this->ponerEstado($clase, 'clase');
        $clase->save();

        return redirect()->route('homebrew.edit', ['clase', $clase->id])->with('success', 'Subclase guardada.');
    }

    public function borrarSubclase(int $id, int $subclase)
    {
        $sub = $this->propio('clase', $id)->subclases()->findOrFail($subclase);
        if (Personaje::where('subclase_id', $sub->id)->exists()) {
            return back()->withErrors(['homebrew' => 'Hay personajes con esa subclase.']);
        }
        $sub->delete();

        return back()->with('success', 'Subclase eliminada.');
    }

    private function modelo(string $tipo): string
    {
        return $tipo === 'raza' ? Raza::class : Clase::class;
    }

    /** Lo tuyo. Lo publicado como global solo lo cambia un admin (afecta a todo el mundo). */
    private function propio(string $tipo, int $id)
    {
        $consulta = $this->modelo($tipo)::whereNotNull('estado');
        if (! Auth::user()->esAdmin()) {
            $consulta->where('creada_por', Auth::id())->where('estado', '!=', 'global');
        } else {
            $consulta->where(fn ($q) => $q->where('creada_por', Auth::id())->orWhere('estado', 'global'));
        }

        return $consulta->findOrFail($id);
    }

    private function formulario(string $tipo, $item, int $subclaseId = 0)
    {
        $modelo = $this->modelo($tipo);
        $conSubclases = $tipo === 'clase' && $item->exists;

        return view('homebrew.form', [
            'tipo' => $tipo,
            'item' => $item,
            'siglas' => self::SIGLAS,
            'bases' => $item->exists ? collect() : $modelo::visiblesPara(Auth::id())->orderBy('nombre')->pluck('nombre', 'id'),
            'subclases' => $conSubclases ? $item->subclases()->orderBy('nombre')->get() : collect(),
            'subclase' => $conSubclases && $subclaseId ? $item->subclases()->find($subclaseId) : null,
        ]);
    }

    /** Solo las razas llevan ilustración. */
    private function ponerImagen(Request $request, $item, string $tipo): void
    {
        if ($tipo !== 'raza') {
            return;
        }
        $request->validate(['imagen' => ['nullable', 'image', 'max:2048']]);
        if (! $request->hasFile('imagen') && ! $request->boolean('quitar_imagen')) {
            return;
        }
        if ($item->imagen) {
            Storage::disk('public')->delete($item->imagen);
        }
        $item->imagen = $request->hasFile('imagen') ? $request->file('imagen')->store('razas', 'public') : null;
    }

    /** Completa → privada (o sigue compartida); incompleta → borrador. */
    private function ponerEstado($item, string $tipo): void
    {
        $completa = $tipo === 'raza'
            ? $item->{'tamaño'} && $item->velocidad > 0
            : $item->dado_golpe && ! empty($item->tiradas_salvacion);

        if ($item->estado === 'global' && $completa) {
            return; // lo está editando un admin
        }
        if (! $completa) {
            $item->estado = 'borrador';
            $item->campana_id = null;
        } elseif (in_array($item->estado, [null, 'borrador'], true)) {
            $item->estado = 'privada';
        } elseif ($item->estado === 'campana' && $item->campana?->dungeon_master_id !== Auth::id()) {
            $item->estado = 'pendiente'; // los cambios de un jugador vuelven a revisión
        }
    }

    private function aviso($item): string
    {
        return match ($item->estado) {
            'borrador' => 'Guardada como borrador: faltan datos obligatorios.',
            'pendiente' => 'Guardada. El máster tiene que aprobarla.',
            default => 'Guardada.',
        };
    }

    private function reglasRasgos(): array
    {
        return [
            'rasgos' => ['nullable', 'array', 'max:60'],
            'rasgos.*.nivel' => ['nullable', 'integer', 'min:1', 'max:20'],
            'rasgos.*.nombre' => ['nullable', 'string', 'max:100'],
            'rasgos.*.descripcion' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** Filas del formulario → [{nivel, nombre, descripcion}], sin las vacías. */
    private function rasgos(Request $request): array
    {
        return collect($request->input('rasgos', []))
            ->filter(fn ($r) => filled($r['nombre'] ?? null))
            ->map(fn ($r) => [
                'nivel' => (int) ($r['nivel'] ?? 1) ?: 1,
                'nombre' => trim($r['nombre']),
                'descripcion' => trim((string) ($r['descripcion'] ?? '')),
            ])
            ->sortBy('nivel')->values()->all();
    }

    private function datos(Request $request, string $tipo): array
    {
        // Solo el nombre es imprescindible para guardar: el resto decide si sale del borrador
        $comunes = ['nombre' => ['required', 'string', 'max:100'], 'descripcion' => ['nullable', 'string', 'max:5000']] + $this->reglasRasgos();

        if ($tipo === 'raza') {
            $v = $request->validate($comunes + [
                'tamano' => ['nullable', Rule::in(self::TAMANOS)],
                'velocidad' => ['nullable', 'numeric', 'min:0', 'max:60'],
                'idiomas' => ['nullable', 'string', 'max:300'],
            ]);

            return [
                'nombre' => trim($v['nombre']),
                'descripcion' => $v['descripcion'] ?? null,
                'tamaño' => $v['tamano'] ?? '',
                'velocidad' => (float) ($v['velocidad'] ?? 0),
                'idiomas' => array_values(array_filter(array_map('trim', explode(',', $v['idiomas'] ?? '')))),
                // Las razas oficiales guardan los rasgos como lista de textos
                'rasgos' => array_map(fn ($r) => $r['descripcion'] === '' ? $r['nombre'] : "{$r['nombre']}: {$r['descripcion']}", $this->rasgos($request)),
                // Reglas 2024: la raza no sube características (lo hace el trasfondo)
                'bonificadores_caracteristica' => [],
            ];
        }

        $v = $request->validate($comunes + [
            'dado_golpe' => ['nullable', Rule::in(self::DADOS)],
            'habilidad_principal' => ['nullable', Rule::in(array_keys(self::SIGLAS))],
            'tiradas_salvacion' => ['nullable', 'array', 'max:2'],
            'tiradas_salvacion.*' => [Rule::in(array_keys(self::SIGLAS))],
        ]);

        return [
            'nombre' => trim($v['nombre']),
            'descripcion' => $v['descripcion'] ?? null,
            'dado_golpe' => $v['dado_golpe'] ?? '',
            'puntos_golpe_nivel_1' => (int) substr($v['dado_golpe'] ?? 'd0', 1),
            'habilidad_principal' => $v['habilidad_principal'] ?? null,
            'tiradas_salvacion' => $v['tiradas_salvacion'] ?? [],
            'rasgos' => $this->rasgos($request),
        ];
    }
}
