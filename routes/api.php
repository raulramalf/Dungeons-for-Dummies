<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BestiarioController;
use App\Http\Controllers\Api\V1\BibliotecaController;
use App\Http\Controllers\Api\V1\CampanaController;
use App\Http\Controllers\Api\V1\CronicaController;
use App\Http\Controllers\Api\V1\EmparejamientoController;
use App\Http\Controllers\Api\V1\ImagenController;
use App\Http\Controllers\Api\V1\LanzamientoController;
use App\Http\Controllers\Api\V1\PersonajeEstadoController;
use App\Http\Controllers\Api\V1\PersonajesController;
use App\Http\Controllers\Api\V1\SalaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — la consume la app «Gestor de batalla» (repositorio aparte)
|--------------------------------------------------------------------------
| Autenticación por token Bearer (Laravel Sanctum). Solo el DM de una campaña la ve y escribe en ella.
| Se sirve bajo /api/v1/… (el prefijo /api lo añade bootstrap/app.php).
*/
Route::prefix('v1')->group(function () {
    // Login con límite de intentos (por correo + IP) para frenar la fuerza bruta.
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:api-login');

    // Entrar a la app desde una campaña: canjea el código de un solo uso que crea la web (botón «Abrir en el Gestor de batalla»).
    Route::post('lanzar', LanzamientoController::class)->middleware('throttle:20,1');

    // Otro dispositivo (tele, portátil): recoge la oferta del código y deja su respuesta. Sin sesión: el código
    // (8 caracteres, de un solo uso y válido 10 minutos) es la llave, y el límite frena los intentos a ciegas.
    Route::get('pair/{codigo}', [EmparejamientoController::class, 'oferta'])->middleware('throttle:20,1');
    Route::post('pair/{codigo}/answer', [EmparejamientoController::class, 'responder'])->middleware('throttle:20,1');

    // Sala de invitación (un enlace para todos los jugadores): el jugador entra sin sesión, con el código de la sala.
    Route::post('room/{codigo}/join', [SalaController::class, 'unirse'])->middleware('throttle:12,1');
    Route::get('room/{codigo}/requests/{ticket}/status', [SalaController::class, 'estado'])->middleware('throttle:90,1');
    Route::post('room/{codigo}/requests/{ticket}/answer', [SalaController::class, 'responder'])->middleware('throttle:20,1');

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        // DM: abrir y cerrar la sala, ver las solicitudes y admitirlas o rechazarlas.
        Route::post('room', [SalaController::class, 'store']);
        Route::delete('room/{codigo}', [SalaController::class, 'destroy']);
        Route::get('room/{codigo}/requests', [SalaController::class, 'solicitudes']);
        Route::put('room/{codigo}/requests/{ticket}', [SalaController::class, 'decidir']);
        Route::delete('room/{codigo}/requests/{ticket}', [SalaController::class, 'descartar']);

        // DM: crear un código de emparejamiento y recoger la respuesta del otro dispositivo.
        Route::post('pair', [EmparejamientoController::class, 'store']);
        Route::get('pair/{codigo}/answer', [EmparejamientoController::class, 'respuesta']);

        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::get('bestiario', BestiarioController::class);
        Route::get('personajes', PersonajesController::class);

        // Imágenes externas (avatares de personajes, sin CORS) que el servidor descarga con defensas SSRF.
        Route::get('imagen', ImagenController::class)->middleware('throttle:60,1');

        // Biblioteca del DM: carpetas y elementos (partidas, mapas, encuentros, escenas) guardados desde la app.
        Route::get('biblioteca', [BibliotecaController::class, 'index']);
        Route::post('biblioteca/carpetas', [BibliotecaController::class, 'crearCarpeta']);
        Route::put('biblioteca/carpetas/{id}', [BibliotecaController::class, 'editarCarpeta'])->whereNumber('id');
        Route::delete('biblioteca/carpetas/{id}', [BibliotecaController::class, 'borrarCarpeta'])->whereNumber('id');
        Route::post('biblioteca/elementos', [BibliotecaController::class, 'guardar']);
        Route::get('biblioteca/elementos/{id}', [BibliotecaController::class, 'mostrar'])->whereNumber('id');
        Route::put('biblioteca/elementos/{id}', [BibliotecaController::class, 'editar'])->whereNumber('id');
        Route::delete('biblioteca/elementos/{id}', [BibliotecaController::class, 'borrar'])->whereNumber('id');

        Route::get('campanas', [CampanaController::class, 'index']);
        Route::get('campanas/{id}', [CampanaController::class, 'show'])->whereNumber('id');

        // PG finales de los personajes tras el combate → su ficha.
        Route::put('campanas/{id}/personajes/pg', [PersonajeEstadoController::class, 'pg'])->whereNumber('id');

        // Crónica de combate → sesiones de la campaña.
        Route::post('campanas/{id}/sesiones', [CronicaController::class, 'store'])->whereNumber('id');
        Route::post('campanas/{id}/sesiones/{sesion}/cronica', [CronicaController::class, 'anexar'])->whereNumber(['id', 'sesion']);
    });
});
