<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Events\AppointmentMessageSent;
use App\Events\AppointmentUpdated;
use App\Events\RescheduleRequestUpdated;
use App\Models\AppointmentRescheduleRequest;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentWorkflowPayload;
use Illuminate\Support\Facades\DB;

final readonly class DecideAppointmentRescheduleRequestAction
{
    public function approve(AppointmentRescheduleRequest $request, User $actor, bool $adminOverride = false, ?string $note = null): AppointmentRescheduleRequest
    {
        $this->assertAdminOverrideNote($adminOverride, $note);
        $this->authorize($request, $actor, $adminOverride);
        $this->assertActionable($request);
        $this->assertRequestedScheduleIsComplete($request);

        $rescheduleRequest = DB::transaction(function () use ($request, $actor, $note): AppointmentRescheduleRequest {
            $request->loadMissing('appointment', 'supportCase');
            $appointment = $request->appointment;

            $request->forceFill([
                'status' => 'approved',
                'waiting_on' => null,
                'decided_by_user_id' => $actor->id,
                'decision_note' => $note,
                'decided_at' => now(),
            ])->save();

            $appointment->forceFill([
                'appointment_date' => $request->requested_appointment_date,
                'start_time' => $request->requested_start_time,
                'end_time' => $request->requested_end_time,
            ])->save();

            $request->supportCase?->forceFill([
                'status' => 'resolved',
                'resolved_by_user_id' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            $message = $appointment->messages()->create([
                'user_id' => null,
                'type' => 'system',
                'body' => $this->decisionMessageBody($actor, 'approved'),
                'metadata' => [
                    'kind' => 'reschedule_confirmation',
                    'rescheduleRequest' => AppointmentWorkflowPayload::rescheduleRequest($request),
                ],
            ]);

            broadcast(new RescheduleRequestUpdated($request, 'approved'));
            broadcast(new AppointmentUpdated($appointment->loadMissing('expert'), 'reschedule_approved'));
            broadcast(new AppointmentMessageSent($message));

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::RESCHEDULE_APPROVED,
                actor: $actor,
            );

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::RESCHEDULE_APPLIED,
                actor: $actor,
                metadata: [
                    'new_date' => $request->requested_appointment_date?->toDateString(),
                    'new_start_time' => $request->requested_start_time,
                    'new_end_time' => $request->requested_end_time,
                ],
            );

            return $request;
        });

        // Sync update to Google Calendar (after DB commit)
        try {
            app(\App\Services\GoogleCalendarService::class)->updateEvent($rescheduleRequest->appointment);
        } catch (\Throwable $e) {
            report($e);
        }

        return $rescheduleRequest;
    }

    public function decline(AppointmentRescheduleRequest $request, User $actor, bool $adminOverride = false, ?string $note = null): AppointmentRescheduleRequest
    {
        $this->assertAdminOverrideNote($adminOverride, $note);
        $this->authorize($request, $actor, $adminOverride);
        $this->assertActionable($request);

        return DB::transaction(function () use ($request, $actor, $note): AppointmentRescheduleRequest {
            $request->loadMissing('appointment', 'supportCase');

            $request->forceFill([
                'status' => 'declined',
                'waiting_on' => null,
                'decided_by_user_id' => $actor->id,
                'decision_note' => $note,
                'system_reason' => null,
                'decided_at' => now(),
            ])->save();

            $request->supportCase?->forceFill([
                'status' => 'closed',
                'resolved_by_user_id' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            $message = $request->appointment->messages()->create([
                'user_id' => null,
                'type' => 'system',
                'body' => $this->decisionMessageBody($actor, 'declined'),
                'metadata' => [
                    'kind' => 'reschedule_confirmation',
                    'rescheduleRequest' => AppointmentWorkflowPayload::rescheduleRequest($request),
                ],
            ]);

            broadcast(new RescheduleRequestUpdated($request, 'declined'));
            broadcast(new AppointmentMessageSent($message));

            AppointmentAuditLogger::log(
                appointment: $request->appointment_id,
                eventType: AppointmentAuditLogger::RESCHEDULE_DECLINED,
                actor: $actor,
                metadata: $note ? ['note' => $note] : null,
            );

            return $request;
        });
    }

    private function authorize(AppointmentRescheduleRequest $request, User $actor, bool $adminOverride): void
    {
        $request->loadMissing('appointment.expert');

        if ($adminOverride && $actor->hasRole('admin')) {
            return;
        }

        if ($request->appointment->user_id === $actor->id) {
            abort_unless($request->waiting_on === 'user', 422, 'Request reschedule tidak sedang menunggu user.');

            return;
        }

        abort_unless($request->appointment->expert?->user_id === $actor->id, 403);
        abort_unless($request->waiting_on === 'expert', 422, 'Request reschedule tidak sedang menunggu expert.');
    }

    private function assertAdminOverrideNote(bool $adminOverride, ?string $note): void
    {
        abort_if($adminOverride && blank($note), 422, 'Catatan keputusan wajib diisi untuk admin override.');
    }

    private function assertActionable(AppointmentRescheduleRequest $request): void
    {
        abort_unless(
            in_array($request->status, ['open', 'in_review', 'pending_expert', 'pending_counterparty', 'pending_user'], true),
            422,
            'Request reschedule sudah memiliki keputusan.',
        );

        abort_if(
            $request->expires_at !== null && $request->expires_at->isPast(),
            422,
            'Request reschedule sudah melewati batas waktu konfirmasi.',
        );
    }

    private function assertRequestedScheduleIsComplete(AppointmentRescheduleRequest $request): void
    {
        abort_unless(
            $request->requested_appointment_date !== null &&
                $request->requested_start_time !== null &&
                $request->requested_end_time !== null,
            422,
            'Tanggal dan jam reschedule harus lengkap sebelum disetujui.',
        );
    }

    private function decisionMessageBody(User $actor, string $decision): string
    {
        $actorLabel = $actor->hasRole('admin')
            ? 'Admin'
            : ($actor->hasRole('expert') ? 'Expert' : 'User');

        return $decision === 'approved'
            ? "{$actorLabel} menyetujui perubahan jadwal konsultasi."
            : "{$actorLabel} menolak perubahan jadwal konsultasi.";
    }
}
