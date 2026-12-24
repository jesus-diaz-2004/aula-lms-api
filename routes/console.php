<?php

use App\Console\Commands\EnviarIntentosVencidos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// * Si una vuelta tarda más de un minuto, la siguiente se salta. El 5 son los
// minutos tras los que se vuelve a intentar si una vuelta se quedó trabada.
Schedule::command(EnviarIntentosVencidos::class)->everyMinute()->withoutOverlapping(5);
