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
        // * La calificación de un alumno en una actividad (tarea o examen).
        Schema::create('calificaciones', function (Blueprint $table) {
            $table->id();
            // ! Sin borrado en cascada: una actividad con calificaciones no se puede eliminar.
            $table->foreignId('actividad_id')->constrained('actividades');
            $table->foreignId('alumno_id')->constrained('usuarios');
            // Vacío si el alumno no entregó: también se le puede calificar.
            $table->foreignId('entrega_id')->nullable()->index()->constrained('entregas')->nullOnDelete();
            // Puntos obtenidos, de 0 al puntaje máximo de la actividad.
            $table->decimal('puntaje', 5, 2);
            $table->text('comentarios')->nullable();
            // * Se crea como borrador: el alumno todavía no la ve ni cuenta para su promedio.
            $table->enum('estado', ['borrador', 'publicada'])->default('borrador');
            $table->timestampTz('publicada_en')->nullable();
            // Vacío cuando la pone el sistema, como en los exámenes.
            $table->foreignId('calificada_por')->nullable()->constrained('usuarios');
            $table->timestampsTz();

            // ! Un alumno tiene una sola calificación por actividad.
            $table->unique(['actividad_id', 'alumno_id']);
            // Para buscar las calificaciones publicadas de un alumno.
            $table->index(['alumno_id', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calificaciones');
    }
};
