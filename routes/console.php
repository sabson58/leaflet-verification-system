<?php

use App\Services\LeafletWorkflowService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('leaflets:sync-statuses', function (LeafletWorkflowService $workflow) {
    $counts = $workflow->syncScheduledStatuses();
    $this->info("Activated: {$counts['activated']}, Expired: {$counts['expired']}");
})->purpose('Activate approved leaflets whose issue date has arrived and expire leaflets past their expiry date');

Schedule::command('leaflets:sync-statuses')->hourly()->withoutOverlapping();
