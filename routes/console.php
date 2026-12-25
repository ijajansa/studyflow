<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('studyflow:membership-lifecycle')->dailyAt('07:00');
Schedule::command('studyflow:attendance-alerts')->hourly();
Schedule::command('studyflow:automations')->dailyAt('08:00');
Schedule::command('studyflow:backup')->dailyAt('02:30');
