<?php

namespace App\Jobs;

use App\Models\IntentoExamen;
use App\Services\CalificadorExamen;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Califica en segundo plano un intento de examen que se acaba de enviar.
 */
class CalificarIntento implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public IntentoExamen $intento,
    ) {}

    public function handle(): void
    {
        CalificadorExamen::calificar($this->intento);
    }
}
