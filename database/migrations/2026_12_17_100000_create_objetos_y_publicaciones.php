<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Armas y objetos homebrew (y en qué campañas están) y las publicaciones del Tablón. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('objetos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->string('tipo', 20);
            $table->string('rareza', 20)->default('común');
            $table->boolean('magico')->default(false);
            $table->boolean('requiere_sintonizacion')->default(false);
            $table->string('dano', 30)->nullable();
            $table->string('tipo_dano', 30)->nullable();
            $table->string('clase_armadura', 30)->nullable();
            $table->string('propiedades', 300)->nullable();
            $table->unsignedInteger('valor_po')->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('campana_objeto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campana_id')->constrained('campanas')->cascadeOnDelete();
            $table->foreignId('objeto_id')->constrained('objetos')->cascadeOnDelete();
            $table->boolean('visible_jugadores')->default(true);
            $table->timestamps();
            $table->unique(['campana_id', 'objeto_id']);
        });

        Schema::create('publicaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->morphs('publicable');
            $table->timestamps();
            $table->unique(['publicable_type', 'publicable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publicaciones');
        Schema::dropIfExists('campana_objeto');
        Schema::dropIfExists('objetos');
    }
};
