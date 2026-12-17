<?php

use App\Console\Commands\NotifyProjectDueCards;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(NotifyProjectDueCards::class)->hourly()->name('projects:notify-due')->withoutOverlapping();

Schedule::command('tickets:auto-close')->hourly()->name('tickets:auto-close')->withoutOverlapping();
Schedule::command('tickets:remind-sla')->hourly()->name('tickets:remind-sla')->withoutOverlapping();
