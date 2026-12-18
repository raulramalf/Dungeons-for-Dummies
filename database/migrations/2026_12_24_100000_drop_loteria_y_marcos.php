<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Se quita la lotería de marcos: borra sus tablas y las columnas de marco puesto. */
    public function up(): void
    {
        Schema::dropIfExists('marcos_usuario');
        Schema::dropIfExists('tiradas_loteria');

        if (Schema::hasColumn('usuarios', 'marco_perfil')) {
            Schema::table('usuarios', fn ($table) => $table->dropColumn('marco_perfil'));
        }
        if (Schema::hasColumn('personajes', 'marco')) {
            Schema::table('personajes', fn ($table) => $table->dropColumn('marco'));
        }
    }

    /** Los datos borrados no se recuperan: no hay vuelta atrás. */
    public function down(): void {}
};
