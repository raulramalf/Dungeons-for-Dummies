<?php

use App\Support\Espanol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Las velocidades pasan a metros (con decimales: 7,5 m) y los datos importados, a español. */
    public function up(): void
    {
        foreach (['razas', 'estadisticas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->decimal('velocidad', 5, 1)->default(9)->change();
            });
        }

        Espanol::aplicar();
    }

    public function down(): void
    {
        // Sin vuelta atrás: los valores ya están convertidos.
    }
};
