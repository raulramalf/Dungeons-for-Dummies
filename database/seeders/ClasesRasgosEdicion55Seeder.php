<?php
namespace Database\Seeders;
use App\Models\Clase;
use Illuminate\Database\Seeder;
/**
 * Rasgos de clase (nivel + nombre + resumen propio) de las 12 clases oficiales.
 * Solo toca clases no personalizadas; es seguro ejecutarlo varias veces.
 */
class ClasesRasgosEdicion55Seeder extends Seeder
{
    public function run(): void
    {
        $datos = json_decode(
            file_get_contents(database_path("seeders/data/clases_rasgos_5_5_es.json")),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $n = 0;
        foreach ($datos as $item) {
            $n += Clase::where("nombre", $item["clase"])
                ->where("personalizada", false)
                ->update(["rasgos" => json_encode($item["rasgos"], JSON_UNESCAPED_UNICODE)]);
        }
        $this->command?->info("Rasgos de clase actualizados en {$n} clases.");
    }
}
