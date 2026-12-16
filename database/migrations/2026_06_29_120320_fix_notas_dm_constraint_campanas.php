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
            Schema::table('campanas', function (Blueprint $table) {
                $table->longText('notas_dm')->nullable()->default(null)->change();
            });

            return;
        }

        DB::unprepared("ALTER TABLE campanas MODIFY `notas_dm` longtext DEFAULT NULL");
    }

    public function down(): void {}
};