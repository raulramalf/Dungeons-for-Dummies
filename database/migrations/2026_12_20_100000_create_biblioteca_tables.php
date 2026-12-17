<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biblioteca de la app «Gestor de batalla»: cada DM guarda en su cuenta partidas, mapas, encuentros y escenas,
 * ordenados en carpetas (que pueden ir ligadas a una de sus campañas). Así los tiene en cualquier dispositivo
 * con el que entre. Los datos son el mismo JSON que exporta la app (con sus imágenes dentro).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biblioteca_carpetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->foreignId('campana_id')->nullable()->constrained('campanas')->nullOnDelete();
            $table->timestamps();
            $table->index(['usuario_id', 'nombre']);
        });

        Schema::create('biblioteca_elementos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('carpeta_id')->nullable()->constrained('biblioteca_carpetas')->nullOnDelete();
            $table->string('tipo', 12); // partida | mapa | encuentros | escenas
            $table->string('nombre', 120);
            $table->string('resumen', 200)->nullable();
            $table->unsignedInteger('tamano')->default(0);
            $table->longText('datos');
            $table->timestamps();
            $table->index(['usuario_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biblioteca_elementos');
        Schema::dropIfExists('biblioteca_carpetas');
    }
};
