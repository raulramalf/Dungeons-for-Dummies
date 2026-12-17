<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Miniatura (imagen pequeña en data URL) de cada elemento de la biblioteca, para verla en la lista sin abrirlo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biblioteca_elementos', function (Blueprint $table) {
            $table->mediumText('miniatura')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('biblioteca_elementos', function (Blueprint $table) {
            $table->dropColumn('miniatura');
        });
    }
};
