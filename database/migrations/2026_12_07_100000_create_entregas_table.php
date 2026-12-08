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
        // * La entrega de un alumno en una tarea. Solo se guarda la última versión.
        Schema::create('entregas', function (Blueprint $table) {
            $table->id();
            // ! Sin borrado en cascada: una tarea con entregas no se puede eliminar.
            $table->foreignId('actividad_id')->constrained('actividades');
            // index() para buscar rápido las entregas de cada alumno.
            $table->foreignId('alumno_id')->index()->constrained('usuarios');
            $table->text('texto')->nullable();
            // * Entregada a tiempo o tardía. "Pendiente" es no tener entrega.
            $table->enum('estado', ['entregada', 'tardia']);
            // Fecha y hora de la entrega según el reloj del servidor.
            $table->timestampTz('entregada_en');
            $table->timestampsTz();

            // ! Un alumno tiene una sola entrega por tarea.
            $table->unique(['actividad_id', 'alumno_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entregas');
    }
};
