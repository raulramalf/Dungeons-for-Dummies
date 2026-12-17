<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:usuarios,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'acepto_privacidad' => ['accepted'],
            'edad_minima' => ['accepted'],
        ], [
            'acepto_privacidad.accepted' => 'Tienes que aceptar la política de privacidad para crear la cuenta.',
            'edad_minima.accepted' => 'Necesitas tener al menos '.config('legal.edad_minima').' años (o el permiso de tus tutores).',
        ]);

        $user = Usuario::create([
            'nombre' => $request->nombre,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        // Prueba del consentimiento (RGPD art. 7.1): versión de la política y fecha. No es asignable en masa.
        $user->forceFill([
            'privacidad_version' => config('legal.version_privacidad'),
            'privacidad_aceptada_at' => now(),
        ])->save();

        event(new Registered($user));

        Auth::login($user);

        return redirect('/');
    }
}