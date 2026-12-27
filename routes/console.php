<?php

use Illuminate\Support\Facades\Schedule;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat tenggat dan penutupan periode otomatis. Aktifkan dengan: php artisan schedule:work (lokal) atau cron (server).
Schedule::command('ierms:pengingat')->dailyAt('07:00');
Schedule::command('ierms:tutup-periode')->dailyAt('00:10');
