<?php

namespace App\Http\Controllers;

use App\Models\Campana;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Abre la app «Gestor de batalla» desde una campaña: solo su DM. Crea un código de un solo uso y lleva a la app
 * con él en el fragmento de la URL (#), que el navegador no envía a ningún servidor ni deja en los registros.
 */
class GestorController extends Controller
{
    public const MINUTOS = 2;

    public function abrir(int $id): RedirectResponse
    {
        $campana = Campana::where('id', $id)->where('dungeon_master_id', Auth::id())->first();
        abort_unless($campana !== null, 404);

        DB::table('gestor_lanzamientos')->where('expira_en', '<', now()->subDay())->delete();
        $codigo = Str::random(48);
        DB::table('gestor_lanzamientos')->insert([
            'usuario_id' => Auth::id(),
            'campana_id' => $campana->id,
            'codigo_hash' => hash('sha256', $codigo),
            'expira_en' => now()->addMinutes(self::MINUTOS),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->away(config('services.gestor.url').'/#lanzar='.$codigo.'&campana='.$campana->id);
    }
}
