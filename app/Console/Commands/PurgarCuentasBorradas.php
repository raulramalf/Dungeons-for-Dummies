<?php

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Support\BorradoCuenta;
use Illuminate\Console\Command;

/** Suprime de verdad las cuentas que se borraron antes de S-15, cuando el borrado solo las marcaba (SoftDeletes). */
class PurgarCuentasBorradas extends Command
{
    protected $signature = 'cuentas:purgar-borradas {--simular : Solo cuenta las cuentas, sin borrar nada}';

    protected $description = 'Suprime de verdad las cuentas marcadas como borradas, con sus datos y archivos';

    public function handle(): int
    {
        $cuentas = Usuario::onlyTrashed()->get();
        $this->info($cuentas->count().' cuenta(s) marcadas como borradas.');

        if ($this->option('simular')) {
            return self::SUCCESS;
        }

        foreach ($cuentas as $cuenta) {
            BorradoCuenta::ejecutar($cuenta);
        }
        $this->info('Hecho.');

        return self::SUCCESS;
    }
}
