<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Subclases y conjuros homebrew. Mismos estados que razas y clases; NULL = oficial (o parte de su clase). */
    public function up(): void
    {
        foreach (['subclases', 'conjuros'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('creada_por')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('estado', 20)->nullable()->index();
                $table->foreignId('campana_id')->nullable()->constrained('campanas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['subclases', 'conjuros'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('campana_id');
                $table->dropColumn('estado');
                $table->dropConstrainedForeignId('creada_por');
            });
        }
    }
};
