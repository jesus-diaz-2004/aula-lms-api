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
        // * Cómo se evalúa un curso: cada rubro vale un porcentaje de la calificación.
        Schema::create('rubros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos');
            $table->string('nombre', 100);
            // * Entero de 1 a 100, así la suma "exactamente 100" no falla por decimales.
            $table->smallInteger('porcentaje');
            $table->timestampsTz();

            // ! No se repite el nombre dentro del mismo curso.
            // También sirve para buscar los rubros de un curso: curso_id va primero.
            $table->unique(['curso_id', 'nombre']);

            // Las actividades (HU-26) lo usan para que su rubro sea del mismo curso.
            $table->unique(['id', 'curso_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rubros');
    }
};
