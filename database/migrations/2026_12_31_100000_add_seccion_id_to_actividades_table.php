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
        Schema::table('actividades', function (Blueprint $table) {
            // Unidad del curso donde se muestra la tarea. Vacía: no está en ninguna.
            // ! Las secciones viven en MongoDB: aquí no puede haber llave foránea.
            $table->string('seccion_id', 24)->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->dropIndex(['seccion_id']);
            $table->dropColumn('seccion_id');
        });
    }
};
