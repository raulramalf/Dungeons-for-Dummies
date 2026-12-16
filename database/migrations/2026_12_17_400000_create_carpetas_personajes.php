<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Carpetas de personajes. Borrar una carpeta no borra personajes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carpetas_personajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('color', 20)->nullable();
            $table->timestamps();
        });

        Schema::table('personajes', function (Blueprint $table) {
            $table->foreignId('carpeta_id')->nullable()->constrained('carpetas_personajes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('personajes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carpeta_id');
        });
        Schema::dropIfExists('carpetas_personajes');
    }
};
