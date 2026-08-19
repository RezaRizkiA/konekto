<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Booking Rules
    |--------------------------------------------------------------------------
    |
    | min_lead_hours: Minimum lead time in hours between the moment a booking
    | (or reschedule) is placed and the session start time. Slots that begin
    | within this window are hidden from availability and rejected server-side.
    |
    */
    'min_lead_hours' => (int) env('BOOKING_MIN_LEAD_HOURS', 5),
];