<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('nabigha:generate-ai-exercises')
    ->dailyAt('04:00')
    ->timezone('Africa/Casablanca')
    ->withoutOverlapping(45)
    ->appendOutputTo(
        storage_path('logs/ai-generation.log')
    );
