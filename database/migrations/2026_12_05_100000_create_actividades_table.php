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
        // * Una actividad es una tarea o un examen; las dos se califican con un rubro del curso.
        Schema::create('actividades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos');
            $table->unsignedBigInteger('rubro_id');
            $table->enum('tipo', ['tarea', 'examen']);
            $table->string('titulo', 150);
            $table->text('instrucciones')->nullable();
            $table->decimal('puntaje_maximo', 5, 2);
            // Cuándo la ven los alumnos, si el docente la programa.
            $table->timestampTz('publicar_en')->nullable();
            // Solo exámenes: desde cuándo se puede iniciar.
            $table->timestampTz('abre_en')->nullable();
            // Tareas: límite de entrega. Exámenes: cierre.
            $table->timestampTz('fecha_limite');
            // Solo tareas.
            $table->boolean('acepta_tardias')->default(false);
            // Solo exámenes.
            $table->integer('duracion_minutos')->nullable();
            $table->smallInteger('intentos_maximos')->nullable()->default(1);
            $table->boolean('mostrar_respuestas')->default(false);
            $table->boolean('resultado_inmediato')->default(false);
            // * Se crea como borrador: los alumnos todavía no la ven.
            $table->enum('estado', ['borrador', 'programada', 'publicada'])->default('borrador');
            // Cuándo se mandó el aviso por correo, para no mandarlo dos veces.
            $table->timestampTz('notificada_en')->nullable();
            $table->timestampsTz();

            // ! El rubro tiene que ser del mismo curso que la actividad.
            $table->foreign(['rubro_id', 'curso_id'])->references(['id', 'curso_id'])->on('rubros');

            // Para listar las actividades de un curso por estado y fecha.
            $table->index(['curso_id', 'estado', 'fecha_limite']);
            // Para saber rápido si un rubro tiene actividades.
            $table->index('rubro_id');
            // Para que el programador encuentre las actividades por publicar.
            $table->index(['estado', 'publicar_en']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('actividades');
    }
};
