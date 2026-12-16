<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cómo se encuadra la imagen en la carta: {x, y} en % y zoom en % (100 = llenar sin ampliar). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enemigos', function (Blueprint $table) {
            $table->json('encuadre')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enemigos', function (Blueprint $table) {
            $table->dropColumn('encuadre');
        });
    }
};
