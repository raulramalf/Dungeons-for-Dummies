<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salas de invitación de la app «Gestor de batalla»: un enlace que el DM comparte con todos sus jugadores.
 * Cada jugador que lo abre deja una solicitud; el DM la admite (o no) y se intercambian los datos de conexión
 * (oferta y respuesta WebRTC). La batalla nunca pasa por aquí: va directa entre los dispositivos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->char('codigo', 8)->unique();
            $table->timestamp('expira_en')->index();
            $table->timestamps();
        });

        Schema::create('sala_solicitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sala_id')->constrained('salas')->cascadeOnDelete();
            $table->char('ticket', 16)->unique();
            $table->string('etiqueta', 40);
            $table->string('estado', 12)->default('espera'); // espera | admitida | rechazada
            $table->mediumText('oferta')->nullable();
            $table->mediumText('respuesta')->nullable();
            $table->timestamp('expira_en')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sala_solicitudes');
        Schema::dropIfExists('salas');
    }
};
