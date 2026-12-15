<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Emparejamientos de la app «Gestor de batalla»: un código corto y de un solo uso con el que otro dispositivo
 * (la tele, un portátil) se conecta a la consola del DM. Aquí solo se intercambian los datos de conexión
 * (oferta y respuesta WebRTC); la batalla viaja directamente entre los dos dispositivos, nunca por la web.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emparejamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->char('codigo', 8)->unique();
            $table->mediumText('oferta')->nullable();
            $table->mediumText('respuesta')->nullable();
            $table->timestamp('expira_en')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emparejamientos');
    }
};
