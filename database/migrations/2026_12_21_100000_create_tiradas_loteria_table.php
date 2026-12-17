<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Historial de la tragaperras: sirve para el límite diario y, más adelante, para dar marcos. */
    public function up(): void
    {
        Schema::create('tiradas_loteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->json('dados');
            $table->string('rareza', 20);
            $table->timestamps();
            $table->index(['usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiradas_loteria');
    }
};
