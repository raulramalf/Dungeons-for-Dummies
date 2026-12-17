<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RGPD art. 7.1: poder demostrar qué versión de la política aceptó cada cuenta y cuándo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('privacidad_version', 20)->nullable();
            $table->timestamp('privacidad_aceptada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn(['privacidad_version', 'privacidad_aceptada_at']);
        });
    }
};
