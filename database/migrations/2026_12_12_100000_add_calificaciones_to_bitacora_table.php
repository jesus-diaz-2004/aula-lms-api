<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // * Para los cambios de calificaciones publicadas. En las demás acciones van vacías.
        Schema::table('bitacora', function (Blueprint $table) {
            // ! Nunca guardar aquí un NIP.
            $table->jsonb('antes')->nullable();
            $table->jsonb('despues')->nullable();
            $table->foreignId('curso_id')->nullable()->constrained('cursos');
            $table->foreignId('alumno_id')->nullable()->constrained('usuarios');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bitacora', function (Blueprint $table) {
            $table->dropConstrainedForeignId('curso_id');
            $table->dropConstrainedForeignId('alumno_id');
            $table->dropColumn(['antes', 'despues']);
        });
    }
};
