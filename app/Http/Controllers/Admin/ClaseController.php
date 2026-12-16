<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clase;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Clases personalizadas. Solo accesible con rol admin (middleware «admin»).
 * Las clases oficiales (importadas) se listan, pero no se editan ni borran desde aquí.
 * Las homebrew aceptadas como globales se editan con el formulario de Homebrew.
 */
class ClaseController extends Controller
{
    public const ATRIBUTOS = ['Fuerza', 'Destreza', 'Constitucion', 'Inteligencia', 'Sabiduria', 'Carisma'];
    public const ARMADURAS = ['Ligeras', 'Medias', 'Pesadas', 'Escudos'];
    public const DADOS = ['d6', 'd8', 'd10', 'd12'];

    public function index()
    {
        $clases = Clase::where(fn ($q) => $q->whereNull('estado')->orWhere('estado', 'global'))->withCount('personajes')->orderBy('personalizada', 'desc')->orderBy('nombre')->get();

        return view('admin.clases.index', compact('clases'));
    }

    public function create()
    {
        return view('admin.clases.form', ['clase' => new Clase(), 'datos' => $this->listas()]);
    }

    public function store(Request $request)
    {
        Clase::create($this->datos($request) + ['personalizada' => true, 'creada_por' => $request->user()->id]);

        return redirect()->route('admin.clases.index')->with('success', 'Clase creada. Ya aparece al crear personajes.');
    }

    public function edit(Clase $clase)
    {
        $this->soloPersonalizada($clase);

        return view('admin.clases.form', ['clase' => $clase, 'datos' => $this->listas()]);
    }

    public function update(Request $request, Clase $clase)
    {
        $this->soloPersonalizada($clase);
        $clase->update($this->datos($request, $clase));

        return redirect()->route('admin.clases.index')->with('success', 'Clase actualizada.');
    }

    public function destroy(Clase $clase)
    {
        $this->soloPersonalizada($clase);

        if ($clase->personajes()->exists()) {
            return back()->withErrors(['clase' => 'Hay personajes que usan esta clase: no se puede eliminar.']);
        }

        $clase->delete();

        return redirect()->route('admin.clases.index')->with('success', 'Clase eliminada.');
    }

    private function soloPersonalizada(Clase $clase): void
    {
        abort_unless($clase->personalizada && $clase->estado === null, 403, 'Las clases oficiales no se pueden modificar.');
    }

    private function listas(): array
    {
        return ['atributos' => self::ATRIBUTOS, 'armaduras' => self::ARMADURAS, 'dados' => self::DADOS];
    }

    /** Valida y normaliza el formulario al formato que usan fichas y PDFs. */
    private function datos(Request $request, ?Clase $clase = null): array
    {
        $v = $request->validate([
            'nombre'               => ['required', 'string', 'max:100',
                                       Rule::unique('clases', 'nombre')->ignore($clase?->id)],
            'descripcion'          => ['nullable', 'string', 'max:5000'],
            'dado_golpe'           => ['required', Rule::in(self::DADOS)],
            'habilidad_principal'  => ['required', Rule::in(self::ATRIBUTOS)],
            'tiradas_salvacion'    => ['nullable', 'array', 'max:2'],
            'tiradas_salvacion.*'  => [Rule::in(self::ATRIBUTOS)],
            'competencias_armadura'   => ['nullable', 'array'],
            'competencias_armadura.*' => [Rule::in(self::ARMADURAS)],
            'competencias_armas'        => ['nullable', 'string', 'max:500'],
            'competencias_herramientas' => ['nullable', 'string', 'max:500'],
        ]);

        // "Armas simples, Marciales" → ["Armas simples", "Marciales"]
        $lista = fn (?string $t) => array_values(array_filter(array_map('trim', explode(',', (string) $t))));

        return [
            'nombre'                    => trim($v['nombre']),
            'descripcion'               => $v['descripcion'] ?? null,
            'dado_golpe'                => $v['dado_golpe'],
            'puntos_golpe_nivel_1'      => (int) substr($v['dado_golpe'], 1),
            'habilidad_principal'       => $v['habilidad_principal'],
            'tiradas_salvacion'         => $v['tiradas_salvacion'] ?? [],
            'competencias_armadura'     => $v['competencias_armadura'] ?? [],
            'competencias_armas'        => $lista($v['competencias_armas'] ?? null),
            'competencias_herramientas' => $lista($v['competencias_herramientas'] ?? null),
        ];
    }
}
