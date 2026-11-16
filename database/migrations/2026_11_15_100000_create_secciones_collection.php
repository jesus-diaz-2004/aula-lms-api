<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    // * Las secciones viven en MongoDB; el registro de la migración se queda en PostgreSQL.
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('secciones', function (Blueprint $collection) {
            // Las secciones siempre se piden por curso y en su orden.
            // No es único porque al reordenar dos secciones comparten número por un momento.
            $collection->index(['curso_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('secciones');
    }
};
