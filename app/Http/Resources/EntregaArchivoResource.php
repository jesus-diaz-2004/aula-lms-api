<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos de un archivo de una entrega que salen en el JSON.
 */
class EntregaArchivoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // ! La ruta en el disco no sale: el archivo solo se baja por la API.
        return [
            'id' => $this->id,
            'nombre_original' => $this->nombre_original,
            'mime' => $this->mime,
            // Tamaño en bytes.
            'tamano' => $this->tamano,
        ];
    }
}
