<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carpetas_enemigos', function (Blueprint $table) {
            $table->string('color', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('carpetas_enemigos', function (Blueprint $table) {
            $table->dropColumn('color');
        });
    }
};
