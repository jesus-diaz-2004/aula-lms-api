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
        // * La asistencia de cada alumno en una sesión de clase.
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            // Si se borra la sesión, su lista se va con ella.
            $table->foreignId('sesion_clase_id')->constrained('sesiones_clase')->cascadeOnDelete();
            // index() para el historial de asistencia de cada alumno (HU-23).
            $table->foreignId('alumno_id')->index()->constrained('usuarios');
            $table->enum('estado', ['presente', 'ausente', 'retardo', 'justificado'])->default('presente');
            $table->string('observacion', 255)->nullable();
            $table->timestampsTz();

            // ! Un alumno aparece una sola vez en la lista de cada sesión.
            $table->unique(['sesion_clase_id', 'alumno_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};
