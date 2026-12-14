<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Razas y clases homebrew. estado NULL = contenido global (oficial o creado por un admin);
     * borrador | privada | pendiente | campana = creado por un jugador.
     */
    public function up(): void
    {
        foreach (['razas', 'clases'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                if ($tabla === 'razas') {
                    $table->foreignId('creada_por')->nullable()->constrained('usuarios')->nullOnDelete();
                } else {
                    $table->json('rasgos')->nullable(); // [{nivel, nombre, descripcion}]
                }
                $table->string('estado', 20)->nullable()->index();
                $table->foreignId('campana_id')->nullable()->constrained('campanas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['razas', 'clases'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->dropConstrainedForeignId('campana_id');
                $table->dropColumn('estado');
                if ($tabla === 'razas') {
                    $table->dropConstrainedForeignId('creada_por');
                } else {
                    $table->dropColumn('rasgos');
                }
            });
        }
    }
};
