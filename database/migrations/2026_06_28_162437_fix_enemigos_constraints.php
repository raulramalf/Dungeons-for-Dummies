<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // En PostgreSQL (Neon) no existe MODIFY: mismo cambio con el constructor de esquemas.
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('enemigos', function (Blueprint $table) {
                foreach (['velocidades_especiales', 'tiradas_salvacion', 'competencias', 'resistencias', 'inmunidades_daño', 'vulnerabilidades', 'inmunidades_condicion', 'sentidos', 'idiomas', 'rasgos_especiales', 'acciones', 'acciones_adicionales', 'reacciones', 'acciones_legendarias'] as $columna) {
                    $table->longText($columna)->nullable()->default(null)->change();
                }
            });

            return;
        }

        DB::unprepared("
            ALTER TABLE enemigos 
                MODIFY `velocidades_especiales` longtext DEFAULT NULL,
                MODIFY `tiradas_salvacion` longtext DEFAULT NULL,
                MODIFY `competencias` longtext DEFAULT NULL,
                MODIFY `resistencias` longtext DEFAULT NULL,
                MODIFY `inmunidades_daño` longtext DEFAULT NULL,
                MODIFY `vulnerabilidades` longtext DEFAULT NULL,
                MODIFY `inmunidades_condicion` longtext DEFAULT NULL,
                MODIFY `sentidos` longtext DEFAULT NULL,
                MODIFY `idiomas` longtext DEFAULT NULL,
                MODIFY `rasgos_especiales` longtext DEFAULT NULL,
                MODIFY `acciones` longtext DEFAULT NULL,
                MODIFY `acciones_adicionales` longtext DEFAULT NULL,
                MODIFY `reacciones` longtext DEFAULT NULL,
                MODIFY `acciones_legendarias` longtext DEFAULT NULL
        ");
    }

    public function down(): void {}
};