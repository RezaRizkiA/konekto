<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Http\Resources\Booking\BookingShowResource;
use App\Models\Appointment;

final class GetAdminAppointmentDetailDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(Appointment $appointment): array
    {
        $appointment->load([
            'user:id,name,email,phone,avatar',
            'expert.user:id,name,email,phone,avatar',
            'consultationPackage',
            'skill:id,name',
            'transaction',
            'latestSupportCase',
            'preparation.documents' => fn ($query) => $query->latest(),
            'refundRequests' => fn ($query) => $query->latest()->limit(5),
            'rescheduleRequests' => fn ($query) => $query->latest()->limit(5),
            'outcome.publishedBy:id,name',
            'sessionArtifact',
            'deliverables' => fn ($query) => $query->latest(),
            'auditEvents.actor:id,name',
            'review',
        ]);

        return [
            'booking' => BookingShowResource::make($appointment)->resolve(),
            'clientDetails' => [
                'email' => $appointment->user?->email,
                'phone' => $appointment->user?->phone,
            ],
            'expertDetails' => [
                'email' => $appointment->expert?->user?->email,
                'phone' => $appointment->expert?->user?->phone,
            ],
        ];
    }
}
