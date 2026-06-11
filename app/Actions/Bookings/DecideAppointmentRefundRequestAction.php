<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Events\RefundRequestUpdated;
use App\Models\AppointmentRefundRequest;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Illuminate\Support\Facades\DB;

final readonly class DecideAppointmentRefundRequestAction
{
    public function approve(AppointmentRefundRequest $request, User $actor, ?string $note = null): AppointmentRefundRequest
    {
        $this->authorize($actor);
        $this->assertActionable($request);

        return DB::transaction(function () use ($request, $actor, $note): AppointmentRefundRequest {
            $request->loadMissing('transaction', 'supportCase');

            $request->forceFill([
                'status' => 'processing_gateway',
                'waiting_on' => null,
                'decided_by_user_id' => $actor->id,
                'decision_note' => $note,
                'decided_at' => now(),
            ])->save();

            $request->transaction?->forceFill([
                'refund_amount' => $request->amount,
                'refund_reason' => $request->reason,
            ])->save();

            $request->supportCase?->forceFill([
                'status' => 'in_review',
            ])->save();

            broadcast(new RefundRequestUpdated($request, 'approved'));

            AppointmentAuditLogger::log(
                appointment: $request->appointment_id,
                eventType: AppointmentAuditLogger::REFUND_APPROVED,
                actor: $actor,
                actorRole: 'admin',
                metadata: ['amount' => $request->amount],
            );

            return $request;
        });
    }

    public function decline(AppointmentRefundRequest $request, User $actor, ?string $note = null): AppointmentRefundRequest
    {
        $this->authorize($actor);
        $this->assertActionable($request);

        return DB::transaction(function () use ($request, $actor, $note): AppointmentRefundRequest {
            $request->loadMissing('supportCase');

            $request->forceFill([
                'status' => 'declined',
                'waiting_on' => null,
                'decided_by_user_id' => $actor->id,
                'decision_note' => $note,
                'decided_at' => now(),
            ])->save();

            $request->supportCase?->forceFill([
                'status' => 'closed',
                'resolved_by_user_id' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            broadcast(new RefundRequestUpdated($request, 'declined'));

            AppointmentAuditLogger::log(
                appointment: $request->appointment_id,
                eventType: AppointmentAuditLogger::REFUND_DECLINED,
                actor: $actor,
                actorRole: 'admin',
                metadata: $note ? ['note' => $note] : null,
            );

            return $request;
        });
    }

    private function authorize(User $actor): void
    {
        abort_unless($actor->hasRole('admin') || $actor->can('transactions.refund'), 403);
    }

    private function assertActionable(AppointmentRefundRequest $request): void
    {
        abort_unless(
            in_array($request->status, ['open', 'in_review'], true),
            422,
            'Refund request sudah memiliki keputusan.',
        );
    }
}
