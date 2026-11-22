<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('materiales', function (Blueprint $collection) {
            // * Para traer solo lo publicado de un curso (lo que ve el alumno).
            $collection->index(['curso_id', 'estado']);
            // El índice nuevo empieza por curso_id, así que también sirve para buscar solo por curso.
            $collection->dropIndex(['curso_id']);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('materiales', function (Blueprint $collection) {
            $collection->index(['curso_id']);
            $collection->dropIndex(['curso_id', 'estado']);
        });
    }
};
