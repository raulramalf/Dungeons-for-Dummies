<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Marca las clases creadas por un admin (las oficiales no se pueden editar desde la web). */
    public function up(): void
    {
        Schema::table('clases', function (Blueprint $table) {
            $table->boolean('personalizada')->default(false)->after('habilidad_principal');
            $table->foreignId('creada_por')->nullable()->after('personalizada')
                ->constrained('usuarios')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('clases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creada_por');
            $table->dropColumn('personalizada');
        });
    }
};
