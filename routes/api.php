<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BestiarioController;
use App\Http\Controllers\Api\V1\CampanaController;
use App\Http\Controllers\Api\V1\CronicaController;
use App\Http\Controllers\Api\V1\PersonajeEstadoController;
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

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        Route::get('bestiario', BestiarioController::class);

        Route::get('campanas', [CampanaController::class, 'index']);
        Route::get('campanas/{id}', [CampanaController::class, 'show'])->whereNumber('id');

        // PG finales de los personajes tras el combate → su ficha.
        Route::put('campanas/{id}/personajes/pg', [PersonajeEstadoController::class, 'pg'])->whereNumber('id');

        // Crónica de combate → sesiones de la campaña.
        Route::post('campanas/{id}/sesiones', [CronicaController::class, 'store'])->whereNumber('id');
        Route::post('campanas/{id}/sesiones/{sesion}/cronica', [CronicaController::class, 'anexar'])->whereNumber(['id', 'sesion']);
    });
});
