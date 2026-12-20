<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        try {
            $status = Password::sendResetLink(
                $request->only('email')
            );
        } catch (\Throwable $e) {
            // El servidor de correo falló (SMTP mal configurado, caído...): se registra y se avisa sin error 500.
            report($e);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Ahora mismo no podemos enviar el correo. Inténtalo de nuevo en unos minutos.']);
        }

        // Misma respuesta exista o no el correo (y aunque esté en espera por "throttled"): así no se puede
        // averiguar qué correos tienen cuenta. Si el envío falla, queda en el log.
        if ($status !== Password::RESET_LINK_SENT && $status !== Password::INVALID_USER && $status !== Password::RESET_THROTTLED) {
            report(new \RuntimeException('Enlace de recuperación no enviado: '.$status));
        }

        return back()->with('status', 'Si ese correo tiene una cuenta, te hemos enviado un enlace para restablecer la contraseña.');
    }
}
