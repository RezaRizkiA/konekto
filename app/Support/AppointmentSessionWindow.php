<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Carbon;

final class AppointmentSessionWindow
{
    public function __construct(
        public readonly Carbon $startsAt,
        public readonly Carbon $endsAt,
        public readonly Carbon $joinAvailableAt,
        public readonly Carbon $countdownAvailableAt,
        public readonly Carbon $serverNow,
    ) {}

    public static function for(Appointment $appointment, ?Carbon $serverNow = null): self
    {
        $serverNow ??= now();
        $date = $appointment->appointment_date?->format('Y-m-d') ?? $serverNow->toDateString();
        $startTime = $appointment->start_time ? Carbon::parse($appointment->start_time)->format('H:i:s') : '00:00:00';
        $endTime = $appointment->end_time ? Carbon::parse($appointment->end_time)->format('H:i:s') : $startTime;
        $timezone = config('app.timezone');

        $startsAt = Carbon::parse("{$date} {$startTime}", $timezone);
        $endsAt = Carbon::parse("{$date} {$endTime}", $timezone);

        if ($endsAt->lessThan($startsAt)) {
            $endsAt = $endsAt->copy()->addDay();
        }

        return new self(
            startsAt: $startsAt,
            endsAt: $endsAt,
            joinAvailableAt: $startsAt->copy()->subMinutes(15),
            countdownAvailableAt: $startsAt->copy()->subMinutes(30),
            serverNow: $serverNow,
        );
    }

    public function canJoin(?AppointmentStatus $status, ?string $meetingLink, bool $paymentIsPaid): bool
    {
        return $paymentIsPaid
            && in_array($status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true)
            && filled($meetingLink)
            && $this->serverNow->greaterThanOrEqualTo($this->joinAvailableAt)
            && $this->serverNow->lessThanOrEqualTo($this->endsAt);
    }

    public function showCountdown(?AppointmentStatus $status): bool
    {
        return in_array($status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true)
            && $this->serverNow->betweenIncluded($this->countdownAvailableAt, $this->startsAt);
    }

    public function expertResponseState(?AppointmentStatus $status): string
    {
        if ($status !== AppointmentStatus::PendingExpert) {
            return 'normal';
        }

        if ($this->serverNow->greaterThanOrEqualTo($this->startsAt)) {
            return 'overdue';
        }

        $minutesUntilStart = $this->serverNow->diffInMinutes($this->startsAt);

        if ($minutesUntilStart <= 60) {
            return 'urgent_h1';
        }

        if ($minutesUntilStart <= 1440) {
            return 'warning_h24';
        }

        return 'waiting';
    }

    public function urgencyState(?AppointmentStatus $status): string
    {
        if ($status === AppointmentStatus::PendingExpert) {
            return $this->expertResponseState($status);
        }

        if ($this->showCountdown($status)) {
            return 'countdown_h15';
        }

        if ($this->serverNow->greaterThan($this->startsAt)) {
            return 'live';
        }

        return 'normal';
    }
}
