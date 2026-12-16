<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Carpetas propias de cada campaña (sesiones, capítulos…) para agrupar sus enemigos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carpetas_campana', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campana_id')->constrained('campanas')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::table('campana_enemigo', function (Blueprint $table) {
            $table->foreignId('carpeta_campana_id')->nullable()->constrained('carpetas_campana')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('campana_enemigo', function (Blueprint $table) {
            $table->dropConstrainedForeignId('carpeta_campana_id');
        });
        Schema::dropIfExists('carpetas_campana');
    }
};
