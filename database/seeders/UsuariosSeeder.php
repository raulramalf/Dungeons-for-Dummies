<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuariosSeeder extends Seeder
{
    /**
     * Cuentas de demostración (contraseña "password"). Se pueden repetir sin error y NO
     * pisan la contraseña de una cuenta que ya exista. En producción no se crean salvo
     * que se defina SEED_USUARIOS_DEMO=1: una web pública no debe tener admin/password.
     */
    public function run(): void
    {
        if (app()->environment('production') && ! env('SEED_USUARIOS_DEMO')) {
            $this->command?->warn('UsuariosSeeder omitido en producción (usa SEED_USUARIOS_DEMO=1 para forzarlo).');

            return;
        }

        foreach ([
            ['Admin', 'admin@dnd.com', 'admin'],
            ['Dungeon Master', 'dm@dnd.com', 'dungeon_master'],
            ['Jugador 1', 'jugador@dnd.com', 'jugador'],
        ] as [$nombre, $email, $rol]) {
            // withTrashed: una cuenta borrada (borrado lógico) sigue ocupando su correo único
            $usuario = Usuario::withTrashed()->firstOrCreate(
                ['email' => $email],
                ['nombre' => $nombre, 'password' => bcrypt('password')],
            );
            // rol no es asignable en masa (ver Usuario::$fillable)
            $usuario->forceFill(['rol' => $rol])->save();
        }
    }
}
