<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Osinergmin renueva el archivo cerca de cada hora en punto. La segunda pasada cubre atrasos:
// si no hay cambios, la fuente responde 304 y no se descarga nada.
Schedule::command('combustible:actualizar')->cron('6,36 * * * *')->withoutOverlapping(25);

Schedule::call(function () {
    DB::table('importaciones')->where('iniciada_en', '<', now()->subDays(60))->where('resultado', '!=', 'importada')->delete();
})->dailyAt('03:20')->name('limpiar-registro');
