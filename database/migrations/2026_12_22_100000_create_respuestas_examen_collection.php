<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    // * Las respuestas viven en MongoDB; el intento está en PostgreSQL.
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('respuestas_examen', function (Blueprint $collection) {
            // * Un solo documento por intento: así el guardado automático no crea copias.
            $collection->unique('intento_id');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('respuestas_examen');
    }
};
