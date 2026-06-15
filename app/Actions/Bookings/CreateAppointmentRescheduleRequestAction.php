<?php

declare(strict_types=1);

namespace App\Actions\Bookings;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentMessageSent;
use App\Events\RescheduleRequestUpdated;
use App\Models\Appointment;
use App\Models\AppointmentMessage;
use App\Models\AppointmentRescheduleRequest;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentWorkflowPayload;
use App\Support\AppointmentWorkflowStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final readonly class CreateAppointmentRescheduleRequestAction
{
    public const MAX_APPROVED_PER_ROLE = 2;

    /**
     * @param array{requested_appointment_date:string,requested_start_time:string,requested_end_time:string,reason:string} $data
     * @return array{request:AppointmentRescheduleRequest,message:AppointmentMessage}
     */
    public function handle(Appointment $appointment, User $actor, string $requestedByRole, array $data): array
    {
        $appointment->loadMissing('expert', 'transaction');

        $waitingOn = $requestedByRole === 'expert' ? 'user' : 'expert';
        $status = $requestedByRole === 'expert' ? 'pending_user' : 'pending_expert';

        $this->assertCanCreate($appointment, $requestedByRole, $data);

        return DB::transaction(function () use ($appointment, $actor, $requestedByRole, $waitingOn, $status, $data): array {
            $rescheduleRequest = AppointmentRescheduleRequest::query()->create([
                'appointment_id' => $appointment->id,
                'support_case_id' => null,
                'requested_by_user_id' => $actor->id,
                'requested_by_role' => $requestedByRole,
                'old_appointment_date' => $appointment->appointment_date,
                'old_start_time' => $appointment->start_time,
                'old_end_time' => $appointment->end_time,
                'requested_appointment_date' => $data['requested_appointment_date'],
                'requested_start_time' => $data['requested_start_time'],
                'requested_end_time' => $data['requested_end_time'],
                'reason' => trim($data['reason']),
                'status' => $status,
                'waiting_on' => $waitingOn,
                'expires_at' => now()->addHours(2),
            ]);

            $message = $appointment->messages()->create([
                'user_id' => null,
                'type' => 'system',
                'body' => $this->systemMessageBody($requestedByRole),
                'metadata' => [
                    'kind' => 'reschedule_confirmation',
                    'rescheduleRequest' => AppointmentWorkflowPayload::rescheduleRequest($rescheduleRequest),
                ],
            ]);

            AppointmentAuditLogger::log(
                appointment: $appointment,
                eventType: AppointmentAuditLogger::RESCHEDULE_REQUESTED,
                actor: $actor,
                actorRole: $requestedByRole,
                metadata: [
                    'reschedule_request_id' => $rescheduleRequest->id,
                    'reason' => trim($data['reason']),
                ],
            );

            return [
                'request' => $rescheduleRequest,
                'message' => $message,
            ];
        });
    }

    /**
     * @param array{requested_appointment_date:string,requested_start_time:string,requested_end_time:string,reason:string} $data
     */
    private function assertCanCreate(Appointment $appointment, string $requestedByRole, array $data): void
    {
        abort_unless(! $appointment->status?->isFinal(), 422, 'Booking final tidak bisa di-reschedule.');
        abort_unless($this->startsAt($appointment)->copy()->subDay()->isFuture(), 422, 'Reschedule hanya tersedia maksimal H-24 sebelum sesi.');
        abort_unless($this->approvedCount($appointment, $requestedByRole) < self::MAX_APPROVED_PER_ROLE, 422, 'Kuota reschedule untuk pihak ini sudah habis.');
        abort_unless(! $this->hasActiveRescheduleRequest($appointment), 422, 'Request reschedule aktif sedang diproses.');

        $requestedStart = Carbon::parse($data['requested_appointment_date'].' '.$data['requested_start_time'], config('app.timezone'));
        $requestedEnd = Carbon::parse($data['requested_appointment_date'].' '.$data['requested_end_time'], config('app.timezone'));

        abort_unless($requestedStart->isFuture(), 422, 'Jadwal baru harus lebih besar dari waktu saat ini.');
        abort_unless($this->isWithinExpertAvailability($appointment, $requestedStart, $requestedEnd), 422, 'Jadwal baru tidak tersedia untuk expert ini.');
        abort_if($this->hasScheduleConflict($appointment, $requestedStart, $requestedEnd), 422, 'Slot waktu ini sudah dibooking atau sedang di-hold.');
    }

    private function approvedCount(Appointment $appointment, string $requestedByRole): int
    {
        return $appointment->rescheduleRequests()
            ->where('requested_by_role', $requestedByRole)
            ->where('status', 'approved')
            ->count();
    }

    private function hasActiveRescheduleRequest(Appointment $appointment): bool
    {
        return $appointment->rescheduleRequests()
            ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses())
            ->exists();
    }

    private function isWithinExpertAvailability(Appointment $appointment, Carbon $requestedStart, Carbon $requestedEnd): bool
    {
        return $appointment->expert?->availabilities()
            ->where('day_of_week', $requestedStart->dayOfWeek)
            ->where('is_available', true)
            ->get(['start_time', 'end_time'])
            ->contains(function ($availability) use ($requestedStart, $requestedEnd): bool {
                $availableStart = Carbon::parse($availability->start_time);
                $availableEnd = Carbon::parse($availability->end_time);

                return Carbon::parse($requestedStart->format('H:i'))->gte($availableStart)
                    && Carbon::parse($requestedEnd->format('H:i'))->lte($availableEnd);
            }) ?? false;
    }

    private function hasScheduleConflict(Appointment $appointment, Carbon $requestedStart, Carbon $requestedEnd): bool
    {
        $date = $requestedStart->toDateString();
        $start = $requestedStart->format('H:i');
        $end = $requestedEnd->format('H:i');

        $appointmentConflict = Appointment::query()
            ->where('expert_id', $appointment->expert_id)
            ->where('id', '!=', $appointment->id)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', [
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($appointmentConflict) {
            return true;
        }

        return AppointmentRescheduleRequest::query()
            ->whereIn('status', ['pending_expert', 'pending_user'])
            ->whereDate('requested_appointment_date', $date)
            ->where('requested_start_time', '<', $end)
            ->where('requested_end_time', '>', $start)
            ->whereHas('appointment', fn ($query) => $query
                ->where('expert_id', $appointment->expert_id)
                ->where('id', '!=', $appointment->id))
            ->exists();
    }

    private function startsAt(Appointment $appointment): Carbon
    {
        return Carbon::parse($appointment->appointment_date?->toDateString().' '.$appointment->start_time, config('app.timezone'));
    }

    private function systemMessageBody(string $requestedByRole): string
    {
        return $requestedByRole === 'expert'
            ? 'Expert mengajukan perubahan jadwal konsultasi.'
            : 'User mengajukan perubahan jadwal konsultasi.';
    }

    public function dispatchEvents(AppointmentRescheduleRequest $rescheduleRequest, AppointmentMessage $message, string $reason): void
    {
        broadcast(new RescheduleRequestUpdated($rescheduleRequest, $reason));
        broadcast(new AppointmentMessageSent($message))->toOthers();
    }
}
