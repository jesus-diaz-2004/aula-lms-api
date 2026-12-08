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
        // * Los archivos de una entrega (hasta 5).
        Schema::create('entrega_archivos', function (Blueprint $table) {
            $table->id();
            // Si se retira la entrega, sus filas de archivos se van con ella.
            // ! El archivo guardado en el disco hay que borrarlo aparte.
            $table->foreignId('entrega_id')->index()->constrained('entregas')->cascadeOnDelete();
            $table->string('nombre_original', 255);
            // Dónde quedó el archivo en el disco privado.
            $table->string('ruta', 255);
            $table->string('mime', 150);
            // Tamaño en bytes.
            $table->unsignedInteger('tamano');
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entrega_archivos');
    }
};
