<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    // * Los materiales viven en MongoDB, igual que las secciones.
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('materiales', function (Blueprint $collection) {
            // Para traer todo el contenido de un curso de una vez.
            $collection->index(['curso_id']);
            // Los materiales de una sección se piden en su orden.
            // No es único porque al mover o reordenar dos comparten número por un momento.
            $collection->index(['seccion_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('materiales');
    }
};
