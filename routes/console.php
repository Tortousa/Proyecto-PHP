<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tareas programadas (necesitan `php artisan schedule:work` en local o un cron con `schedule:run`)

// Cada noche: cancela las solicitudes que nadie confirmó y cuya recogida ya ha llegado
Schedule::command('app:expire-rental-requests')->dailyAt('00:15');

// Informe diario de estadísticas al administrador
Schedule::command('app:cars-stats')->dailyAt('08:00');

// Recordatorio a los clientes que recogen el coche mañana
Schedule::command('app:send-rental-reminders')->dailyAt('10:00');
