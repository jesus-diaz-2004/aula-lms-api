<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // * Cada vez que un alumno presenta un examen. Sus respuestas van en MongoDB.
        Schema::create('intentos_examen', function (Blueprint $table) {
            $table->id();
            // ! Sin borrado en cascada: un examen con intentos no se puede eliminar.
            $table->foreignId('actividad_id')->constrained('actividades');
            // index() para buscar rápido los intentos de cada alumno.
            $table->foreignId('alumno_id')->index()->constrained('usuarios');
            // 1 para el primer intento, 2 para el segundo, etc.
            $table->smallInteger('numero')->default(1);
            // Fecha y hora de inicio según el reloj del servidor.
            $table->timestampTz('iniciado_en')->useCurrent();
            $table->timestampTz('enviado_en')->nullable();
            // Los puntos que calificó el sistema.
            $table->decimal('puntaje_automatico', 5, 2)->nullable();
            // * Con varios intentos, cuenta el que tenga este puntaje más alto.
            $table->decimal('puntaje_total', 5, 2)->nullable();
            $table->enum('estado', ['en_curso', 'enviado', 'calificado'])->default('en_curso');
            $table->timestampsTz();

            // ! Un alumno no puede tener dos veces el mismo número de intento.
            $table->unique(['actividad_id', 'alumno_id', 'numero']);
        });

        // ! Un alumno solo puede tener un intento en curso por examen. Va en SQL
        // porque Laravel no tiene una forma propia de ponerle condición a un índice.
        DB::statement("CREATE UNIQUE INDEX intentos_examen_en_curso_unique ON intentos_examen (actividad_id, alumno_id) WHERE estado = 'en_curso'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intentos_examen');
    }
};
