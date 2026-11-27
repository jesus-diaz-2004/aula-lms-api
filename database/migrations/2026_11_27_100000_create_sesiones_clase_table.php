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
        // * Una clase de un curso en un día. Ahí se pasa la lista.
        Schema::create('sesiones_clase', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos');
            $table->date('fecha');
            $table->string('tema', 150)->nullable();
            $table->timestampsTz();

            // ! Solo una sesión por curso y por día.
            // También sirve para buscar las sesiones de un curso: curso_id va primero.
            $table->unique(['curso_id', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesiones_clase');
    }
};
