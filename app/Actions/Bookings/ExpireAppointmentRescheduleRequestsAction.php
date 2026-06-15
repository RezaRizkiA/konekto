<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Events\RescheduleRequestUpdated;
use App\Models\AppointmentRescheduleRequest;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Facades\DB;

final readonly class ExpireAppointmentRescheduleRequestsAction
{
    /**
     * @return array{expired:int}
     */
    public function handle(): array
    {
        $expired = 0;

        AppointmentRescheduleRequest::query()
            ->whereIn('status', ['pending_expert', 'pending_user'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->with('appointment')
            ->chunkById(100, function ($requests) use (&$expired): void {
                foreach ($requests as $request) {
                    DB::transaction(function () use ($request, &$expired): void {
                        $request->forceFill([
                            'status' => 'expired',
                            'waiting_on' => null,
                            'expired_at' => now(),
                            'system_reason' => 'Batas waktu konfirmasi 2 jam sudah habis.',
                            'decided_at' => now(),
                        ])->save();

                        AppointmentAuditLogger::log(
                            appointment: $request->appointment_id,
                            eventType: AppointmentAuditLogger::RESCHEDULE_DECLINED,
                            actor: null,
                            actorRole: 'system',
                            metadata: [
                                'reschedule_request_id' => $request->id,
                                'reason' => 'expired',
                            ],
                        );

                        $expired++;
                    });

                    broadcast(new RescheduleRequestUpdated($request, 'expired'));
                }
            });

        return ['expired' => $expired];
    }
}
