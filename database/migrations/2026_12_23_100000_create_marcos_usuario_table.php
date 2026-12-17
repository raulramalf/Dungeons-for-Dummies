<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Marcos de la lotería: colección de cada usuario y marco puesto en el perfil y en cada personaje. */
    public function up(): void
    {
        Schema::create('marcos_usuario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->string('marco', 40);
            $table->unsignedInteger('veces')->default(1);
            $table->timestamps();
            $table->unique(['usuario_id', 'marco']);
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('marco_perfil', 40)->nullable();
        });
        Schema::table('personajes', function (Blueprint $table) {
            $table->string('marco', 40)->nullable();
        });
        Schema::table('tiradas_loteria', function (Blueprint $table) {
            $table->string('marco', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tiradas_loteria', fn (Blueprint $table) => $table->dropColumn('marco'));
        Schema::table('personajes', fn (Blueprint $table) => $table->dropColumn('marco'));
        Schema::table('usuarios', fn (Blueprint $table) => $table->dropColumn('marco_perfil'));
        Schema::dropIfExists('marcos_usuario');
    }
};
