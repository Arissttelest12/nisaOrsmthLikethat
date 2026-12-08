<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('stock:snapshot')->dailyAt('23:55');
\Illuminate\Support\Facades\Schedule::command('stock:check-expiry')->dailyAt('06:00');
\Illuminate\Support\Facades\Schedule::command('audit:prune')->dailyAt('02:00');

