<?php

namespace App\Http\Controllers;

use App\Models\Personaje;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Poner o quitar un marco de la colección en el perfil o en un personaje. */
class MarcoController extends Controller
{
    public function perfil(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $marco = $this->validar($request, 'perfil');
        $usuario->forceFill(['marco_perfil' => $marco])->save();

        return back()->with('success', $marco ? 'Marco puesto en tu foto de perfil.' : 'Has quitado el marco de tu foto.');
    }

    public function personaje(Request $request, Personaje $personaje): RedirectResponse
    {
        abort_unless($personaje->usuario_id === $request->user()->id, 403);
        $marco = $this->validar($request, 'personaje');
        $personaje->forceFill(['marco' => $marco])->save();

        return back()->with('success', $marco ? "Marco puesto a {$personaje->nombre}." : "Has quitado el marco de {$personaje->nombre}.");
    }

    /** El marco tiene que ser de la colección del usuario y del tipo adecuado; vacío = quitarlo. */
    private function validar(Request $request, string $tipo): ?string
    {
        $datos = $request->validate(['marco' => ['nullable', 'string', 'max:40']]);
        $marco = $datos['marco'] ?? null;
        if ($marco !== null && ! $request->user()->tieneMarco($marco, $tipo)) {
            throw ValidationException::withMessages(['marco' => 'Ese marco no está en tu colección.']);
        }

        return $marco;
    }
}
