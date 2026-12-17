<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accesos a la app «Gestor de batalla» desde una campaña: el DM pulsa el botón en la web y se crea un código
 * de un solo uso (válido dos minutos) que la app canjea por su sesión. Es la única forma de entrar a la app.
 * Solo se guarda el hash del código.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gestor_lanzamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('campana_id')->constrained('campanas')->cascadeOnDelete();
            $table->char('codigo_hash', 64)->unique();
            $table->timestamp('expira_en')->index();
            $table->timestamp('usado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gestor_lanzamientos');
    }
};
