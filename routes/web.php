<?php

use App\Http\Controllers\Admin\ClaseController as AdminClaseController;
use App\Http\Controllers\ArchivoController;
use App\Http\Controllers\CampanaController;
use App\Http\Controllers\CarpetaCampanaController;
use App\Http\Controllers\CarpetaEnemigoController;
use App\Http\Controllers\CarpetaPersonajeController;
use App\Http\Controllers\CombateController;
use App\Http\Controllers\EnemigoController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\GestorController;
use App\Http\Controllers\HomebrewController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\LoteriaController;
use App\Http\Controllers\MarcoController;
use App\Http\Controllers\MisDatosController;
use App\Http\Controllers\ObjetoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PersonajeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TablonController;
use App\Http\Controllers\TrucoController;
use Illuminate\Support\Facades\Route;

// ==========================================
// RUTA DE INICIO (pública — muestra personajes y campañas)
// ==========================================
Route::get('/', [InicioController::class, 'index'])->name('inicio');

// Redirección dashboard → inicio
Route::get('/dashboard', function () {
    return redirect('/');
})
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// ==========================================
// RUTAS DE PERSONAJES (requieren auth)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/personajes', [PersonajeController::class, 'index'])->name(
        'personajes.index',
    );
    Route::controller(CarpetaPersonajeController::class)->name('personajes.carpetas.')->group(function () {
        Route::post('/personajes/carpetas', 'store')->name('store');
        Route::patch('/personajes/carpetas/{id}', 'update')->name('update');
        Route::delete('/personajes/carpetas/{id}', 'destroy')->name('destroy');
        Route::patch('/personajes/mover', 'mover')->name('mover');
    });
    Route::get('/personajes/crear', [
        PersonajeController::class,
        'create',
    ])->name('personajes.create');
    Route::post('/personajes', [PersonajeController::class, 'store'])->name(
        'personajes.store',
    );
    Route::get('/personajes/{personaje}', [
        PersonajeController::class,
        'show',
    ])->name('personajes.show');
    Route::get('/personajes/{personaje}/editar', [
        PersonajeController::class,
        'edit',
    ])->name('personajes.edit');
    Route::get('/personajes/{personaje}/exportar', [
        PersonajeController::class,
        'elegirPlantilla',
    ])->name('personajes.exportar');
    Route::get('/personajes/{personaje}/exportar/descargar', [
        PersonajeController::class,
        'exportarFicha',
    ])->middleware('throttle:pdf')->name('personajes.exportar.descargar');
    Route::put('/personajes/{personaje}', [
        PersonajeController::class,
        'update',
    ])->name('personajes.update');
    Route::delete('/personajes/{personaje}', [
        PersonajeController::class,
        'destroy',
    ])->name('personajes.destroy');
    Route::delete('/personajes/{personaje}/dotes/{dote}', [
        PersonajeController::class,
        'eliminarDote',
    ])->name('dotes.destroy');

    // Eliminar imagen de personaje
    Route::post('/personajes/{personaje}/eliminar-imagen', [
        PersonajeController::class,
        'eliminarImagen',
    ])->name('personajes.eliminarImagen');

    // Equipo y monedas
    Route::prefix('personajes/{personaje}')->group(function () {
        Route::post('/equipo', [EquipoController::class, 'store'])->name(
            'equipo.store',
        );
        Route::delete('/equipo/{equipo}', [
            EquipoController::class,
            'destroy',
        ])->name('equipo.destroy');
        Route::post('/trucos', [TrucoController::class, 'store'])->name(
            'trucos.store',
        );
        Route::delete('/trucos/{truco}', [
            TrucoController::class,
            'destroy',
        ])->name('trucos.destroy');
        Route::put('/monedas', [
            PersonajeController::class,
            'actualizarMonedas',
        ])->name('personajes.actualizar_monedas');
    });
});

// ==========================================
// PÁGINAS LEGALES (públicas) Y DATOS DE LA CUENTA
// ==========================================
Route::view('/aviso-legal', 'legal.aviso')->name('legal.aviso');
Route::view('/privacidad', 'legal.privacidad')->name('legal.privacidad');
Route::view('/cookies', 'legal.cookies')->name('legal.cookies');
Route::get('/perfil/mis-datos', MisDatosController::class)
    ->middleware(['auth', 'throttle:6,1'])->name('perfil.mis-datos');

// ==========================================
// EL TABLÓN (lo que comparte la comunidad)
// ==========================================
Route::middleware('auth')->controller(TablonController::class)->prefix('tablon')->name('tablon.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'publicar')->middleware('throttle:publicar')->name('publicar');
    Route::delete('/{publicacion}', 'destroy')->name('destroy');
    Route::post('/{publicacion}/like', 'like')->middleware('throttle:reacciones')->name('like');
    Route::post('/{publicacion}/guardar', 'guardar')->middleware('throttle:reacciones')->name('guardar');
});
// La antigua Taberna
Route::redirect('/feed', '/tablon');

// ==========================================
// RUTAS DE ENEMIGOS (requieren auth)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/enemigos', [EnemigoController::class, 'index'])->name(
        'enemigos.index',
    );
    Route::post('/enemigos', [EnemigoController::class, 'store'])->name(
        'enemigos.store',
    );
    Route::post('/enemigos/carpetas', [CarpetaEnemigoController::class, 'store'])->name('carpetas.store');
    Route::patch('/enemigos/carpetas/{id}', [CarpetaEnemigoController::class, 'update'])->name('carpetas.update');
    Route::delete('/enemigos/carpetas/{id}', [CarpetaEnemigoController::class, 'destroy'])->name('carpetas.destroy');
    Route::patch('/enemigos/{id}/carpeta', [CarpetaEnemigoController::class, 'mover'])->name('enemigos.mover');
    Route::patch('/enemigos/mover', [CarpetaEnemigoController::class, 'moverVarios'])->name('enemigos.mover-varios');
    Route::post('/enemigos/carpetas/anadir-a-campana', [CarpetaEnemigoController::class, 'anadirACampana'])->name('carpetas.campana');
    Route::post('/enemigos/{id}/duplicar', [EnemigoController::class, 'duplicar'])->name('enemigos.duplicar');
    Route::get('/combate', [CombateController::class, 'index'])->name('combate');
    Route::delete('/enemigos/{id}', [
        EnemigoController::class,
        'destroy',
    ])->name('enemigos.destroy');
    Route::post('/enemigos/{id}/update', [
        EnemigoController::class,
        'update',
    ])->name('enemigos.update');
});

// Ver enemigo individual (público)
Route::get('/enemigos/{id}', [EnemigoController::class, 'show'])->name(
    'enemigos.show',
);

// ==========================================
// PERFIL DE USUARIO (requiere auth)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/perfil', [PerfilController::class, 'show'])->name(
        'perfil.index',
    );
    Route::patch('/perfil/actualizar', [
        PerfilController::class,
        'actualizar',
    ])->name('perfil.actualizar');
    Route::patch('/perfil/password', [
        PerfilController::class,
        'password',
    ])->middleware('throttle:6,1')->name('perfil.password');
    Route::post('/perfil/tema', [PerfilController::class, 'tema'])->name(
        'perfil.tema',
    );
    Route::post('/perfil/avatar', [
        PerfilController::class,
        'actualizarAvatar',
    ])->name('perfil.avatar');
    // Marcos de la lotería: ponerlos en la foto de perfil o en un personaje
    Route::post('/perfil/marco', [MarcoController::class, 'perfil'])->name('perfil.marco');
    Route::post('/personajes/{personaje}/marco', [MarcoController::class, 'personaje'])->name('personajes.marco');

    // Profile de Breeze (inglés — no eliminar, lo usa auth)
    Route::get('/profile', [ProfileController::class, 'edit'])->name(
        'profile.edit',
    );
    Route::patch('/profile', [ProfileController::class, 'update'])->name(
        'profile.update',
    );
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name(
        'profile.destroy',
    );
});

// ==========================================
// RUTAS DE CAMPAÑAS (requiere auth)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/campanyas', [CampanaController::class, 'index'])->name(
        'campanyas',
    );
    Route::post('/campanyas', [CampanaController::class, 'store']);
    Route::post('/unirse-campana', [CampanaController::class, 'unirse'])->middleware('throttle:unirse')->name(
        'campana.unirse',
    );
    Route::get('/campanyas/{id}', [CampanaController::class, 'show'])->name(
        'campana.show',
    );
    Route::patch('/campanyas/{id}', [CampanaController::class, 'update']);
    // Abrir la app «Gestor de batalla» con esta campaña (solo su DM): única forma de entrar a la app.
    Route::post('/campanyas/{id}/gestor', [GestorController::class, 'abrir'])
        ->whereNumber('id')->middleware('throttle:20,1')->name('campana.gestor');
    Route::delete('/campanyas/{id}', [CampanaController::class, 'destroy']);
    // Carpetas de enemigos de una campaña (solo su máster)
    Route::controller(CarpetaCampanaController::class)->prefix('/campanyas/{id}')->group(function () {
        Route::post('/carpetas', 'store')->name('campana.carpetas.store');
        Route::patch('/carpetas/{carpeta}', 'update')->name('campana.carpetas.update');
        Route::patch('/carpetas/{carpeta}/orden', 'ordenar')->name('campana.carpetas.ordenar');
        Route::delete('/carpetas/{carpeta}', 'destroy')->name('campana.carpetas.destroy');
        Route::patch('/enemigos/{enemigo}/carpeta', 'mover')->name('campana.enemigos.mover');
    });
    Route::post('/campanyas/{id}/enemigos', [
        CampanaController::class,
        'añadirEnemigo',
    ]);
    Route::delete('/campanyas/{id}/enemigos/{enemigo_id}', [
        CampanaController::class,
        'quitarEnemigo',
    ]);
    Route::post('/campanyas/{id}/sesiones', [
        CampanaController::class,
        'añadirSesion',
    ]);
    Route::post('/calendario/asignar-dia', [
        CampanaController::class,
        'asignarDia',
    ])->name('calendario.asignar');
    Route::patch('/campanyas/{id}/sesiones/{sesion_id}', [
        CampanaController::class,
        'editarSesion',
    ]);
    Route::delete('/campanyas/{id}/sesiones/{sesion_id}', [
        CampanaController::class,
        'eliminarSesion',
    ]);
    Route::delete('/campanyas/{id}/usuarios/{usuario_id}', [
        CampanaController::class,
        'expulsarJugador',
    ]);
    Route::post('/campanyas/{id}/personaje', [
        CampanaController::class,
        'añadirPersonaje',
    ]);
    Route::get('/personajes/{id}/json', [
        PersonajeController::class,
        'json',
    ])->middleware('auth');
    Route::post('/campanyas/{id}/notas', [
        CampanaController::class,
        'crearNota',
    ]);
    Route::delete('/campanyas/{id}/notas/{nota_id}', [
        CampanaController::class,
        'eliminarNota',
    ]);
    Route::patch('/campanyas/{id}/notas/{nota_id}', [
        CampanaController::class,
        'editarNota',
    ]);
    Route::post('/campanyas/{id}/personaje/historia-visible', [
        CampanaController::class,
        'toggleHistoriaVisible',
    ])->name('campanyas.historia_visible');
});

// Armas y objetos homebrew
Route::middleware('auth')->controller(ObjetoController::class)->group(function () {
    Route::prefix('homebrew/objeto')->name('objetos.')->group(function () {
        Route::get('/crear', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{objeto}', 'edit')->name('edit');
        Route::put('/{objeto}', 'update')->name('update');
        Route::delete('/{objeto}', 'destroy')->name('destroy');
    });
    Route::prefix('campanyas/{id}/objetos')->name('campana.objetos.')->group(function () {
        Route::post('/', 'anadir')->name('anadir');
        Route::delete('/{objeto}', 'quitar')->name('quitar');
        Route::patch('/{objeto}/visibilidad', 'visibilidad')->name('visibilidad');
        Route::post('/{objeto}/entregar', 'entregar')->name('entregar');
    });
});

// Razas, clases, subclases y hechizos homebrew
Route::middleware('auth')->prefix('homebrew')->name('homebrew.')->group(function () {
    $c = HomebrewController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::post('/clase/{id}/subclases', [$c, 'guardarSubclase'])->name('subclase');
    Route::delete('/clase/{id}/subclases/{subclase}', [$c, 'borrarSubclase'])->name('subclase.borrar');
    Route::prefix('{tipo}')->whereIn('tipo', ['raza', 'clase', 'subclase', 'conjuro'])->group(function () use ($c) {
        Route::get('/crear', [$c, 'create'])->name('create');
        Route::post('/', [$c, 'store'])->name('store');
        Route::get('/{id}', [$c, 'edit'])->name('edit');
        Route::put('/{id}', [$c, 'update'])->name('update');
        Route::delete('/{id}', [$c, 'destroy'])->name('destroy');
        Route::post('/{id}/proponer', [$c, 'proponer'])->name('proponer');
        Route::post('/{id}/retirar', [$c, 'retirar'])->name('retirar');
        Route::post('/{id}/resolver', [$c, 'resolver'])->name('resolver');
        Route::post('/{id}/publicar', [$c, 'publicar'])->name('publicar');
    });
});

// ==========================================
// ADMINISTRACIÓN — clases personalizadas (solo rol admin)
// ==========================================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('clases', AdminClaseController::class)->except(['show']);
    // Lotería de marcos: tragaperras de dados (de momento solo admins)
    Route::get('loteria', [LoteriaController::class, 'index'])->name('loteria');
    Route::post('loteria/tirar', [LoteriaController::class, 'tirar'])->middleware('throttle:30,1')->name('loteria.tirar');
});

// Archivos subidos servidos desde el bucket (público: los avatares salen hasta en el feed).
Route::get('/archivos/{ruta}', [ArchivoController::class, 'mostrar'])->where('ruta', '.+')->name('archivos');

require __DIR__.'/auth.php';
