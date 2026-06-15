<?php

use App\Actions\Bookings\ExpirePendingPaymentAppointmentsAction;
use App\Actions\Bookings\ExpireAppointmentRescheduleRequestsAction;
use App\Actions\Bookings\ProcessSessionLifecycleAction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire-pending-payments', function (ExpirePendingPaymentAppointmentsAction $action): int {
    $expiredCount = $action->handle();

    $this->info("Expired {$expiredCount} pending payment booking(s).");

    return Command::SUCCESS;
})->purpose('Expire unpaid consultation bookings whose payment window has passed');

Schedule::command('bookings:expire-pending-payments')
    ->everyMinute()
    ->withoutOverlapping();

Artisan::command('bookings:expire-reschedule-requests', function (ExpireAppointmentRescheduleRequestsAction $action): int {
    $stats = $action->handle();

    $this->info('Expired reschedule requests: '.json_encode($stats));

    return Command::SUCCESS;
})->purpose('Expire pending two-way reschedule requests whose confirmation window has passed');

Schedule::command('bookings:expire-reschedule-requests')
    ->everyMinute()
    ->withoutOverlapping();

Artisan::command('bookings:process-session-lifecycle', function (ProcessSessionLifecycleAction $action): int {
    $stats = $action->handle();

    $this->info('Processed session lifecycle: '.json_encode($stats));

    return Command::SUCCESS;
})->purpose('Process realtime consultation reminders, meeting-open windows, and expert SLA escalation');

Schedule::command('bookings:process-session-lifecycle')
    ->everyMinute()
    ->withoutOverlapping();
