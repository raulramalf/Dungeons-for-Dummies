<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Paleta propia de la campaña (clave de App\Support\Tema). NULL = cada persona usa la suya. */
    public function up(): void
    {
        Schema::table('campanas', function (Blueprint $table) {
            $table->string('tema', 20)->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('campanas', function (Blueprint $table) {
            $table->dropColumn('tema');
        });
    }
};
