<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Carpetas del bestiario: cada una puede estar ligada a un boss (su "guarida") y
     * agrupa a los enemigos que lo acompañan. Borrar una carpeta no borra enemigos.
     */
    public function up(): void
    {
        Schema::create('carpetas_enemigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('nombre');
            $table->foreignId('boss_id')->nullable()->constrained('enemigos')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('enemigos', function (Blueprint $table) {
            $table->foreignId('carpeta_id')->nullable()->after('usuario_id')
                ->constrained('carpetas_enemigos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('enemigos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carpeta_id');
        });
        Schema::dropIfExists('carpetas_enemigos');
    }
};
