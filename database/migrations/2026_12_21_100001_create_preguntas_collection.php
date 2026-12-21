<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    // * Las preguntas viven en MongoDB, igual que las secciones y los materiales.
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('preguntas', function (Blueprint $collection) {
            // Las preguntas siempre se piden por examen y en su orden.
            // No es único porque al reordenar dos preguntas comparten número por un momento.
            $collection->index(['actividad_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('preguntas');
    }
};
