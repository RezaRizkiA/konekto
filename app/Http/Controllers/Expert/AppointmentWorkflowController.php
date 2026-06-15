<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Actions\Bookings\ApproveAppointmentByExpertAction;
use App\Actions\Bookings\CreateAppointmentRescheduleRequestAction;
use App\Actions\Bookings\DecideAppointmentRescheduleRequestAction;
use App\Actions\Bookings\RejectAppointmentByExpertAction;
use App\Enums\AppointmentStatus;
use App\Enums\MeetingPlatform;
use App\Enums\PaymentStatus;
use App\Events\AppointmentUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Services\Notifications\NotificationService;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentSessionWindow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AppointmentWorkflowController extends Controller
{
    public function approve(
        Request $request,
        Appointment $appointment,
        ApproveAppointmentByExpertAction $action,
    ): RedirectResponse {
        $action->handle($appointment->loadMissing('expert'), $request->user());

        return back()->with('success', 'Booking berhasil dikonfirmasi.');
    }

    public function reject(
        Request $request,
        Appointment $appointment,
        RejectAppointmentByExpertAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $action->handle($appointment->loadMissing('expert'), $request->user(), trim($validated['reason']));

        return back()->with('success', 'Booking ditolak dan support case dibuka.');
    }

    public function approveReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->approve($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule disetujui dan jadwal booking diperbarui.');
    }

    public function declineReschedule(
        Request $request,
        AppointmentRescheduleRequest $rescheduleRequest,
        DecideAppointmentRescheduleRequestAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->decline($rescheduleRequest, $request->user(), false, $validated['note'] ?? null);

        return back()->with('success', 'Request reschedule ditolak.');
    }

    public function proposeReschedule(
        Request $request,
        Appointment $appointment,
        CreateAppointmentRescheduleRequestAction $action,
    ): JsonResponse|RedirectResponse {
        $appointment->loadMissing('expert');

        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);

        $validated = $request->validate([
            'requested_appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_start_time' => ['required', 'date_format:H:i'],
            'requested_end_time' => ['required', 'date_format:H:i', 'after:requested_start_time'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $result = $action->handle($appointment, $request->user(), 'expert', $validated);
        $action->dispatchEvents($result['request'], $result['message'], 'proposed');

        if ($request->expectsJson()) {
            return response()->json(['rescheduleRequest' => ['id' => $result['request']->id]], 201);
        }

        return back()->with('success', 'Proposal reschedule dikirim ke user.');
    }

    public function updateMeetingLink(Request $request, Appointment $appointment): RedirectResponse
    {
        $appointment->loadMissing('expert');

        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);
        abort_unless(
            in_array($appointment->status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true),
            422,
            'Link meeting hanya bisa diatur untuk booking terkonfirmasi atau sedang berlangsung.',
        );

        $validated = $request->validate([
            'meeting_link' => ['required', 'url', 'max:2048'],
            'meeting_platform' => ['nullable', Rule::enum(MeetingPlatform::class)],
        ]);

        $appointment->forceFill([
            'meeting_link' => $validated['meeting_link'],
            'meeting_platform' => $validated['meeting_platform'] ?? MeetingPlatform::Other,
        ])->save();

        broadcast(new AppointmentUpdated($appointment->loadMissing('expert'), 'meeting_link_updated'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::MEETING_LINK_UPDATED,
            actor: $request->user(),
            actorRole: 'expert',
            metadata: [
                'meeting_platform' => $appointment->meeting_platform?->value,
            ],
        );

        return back()->with('success', 'Link meeting berhasil disimpan.');
    }

    public function complete(
        Request $request,
        Appointment $appointment,
        NotificationService $notifications,
    ): RedirectResponse {
        $appointment->loadMissing(['expert', 'transaction']);

        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);
        abort_unless(
            in_array($appointment->status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true),
            422,
            'Booking ini tidak bisa diselesaikan dari status saat ini.',
        );
        abort_unless(
            $appointment->transaction?->payment_status === PaymentStatus::Paid,
            422,
            'Appointment belum paid.',
        );

        $sessionWindow = AppointmentSessionWindow::for($appointment);

        abort_unless(
            $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt),
            422,
            'Sesi belum dimulai.',
        );

        $appointment->forceFill([
            'status' => AppointmentStatus::Completed,
            'completed_at' => now(),
            'post_session_checked_at' => $appointment->post_session_checked_at ?? now(),
        ])->save();

        $notifications->create(
            user: $appointment->user_id,
            type: 'appointment_completed',
            title: 'Sesi selesai',
            message: 'Terima kasih sudah mengikuti sesi. Anda dapat membuka detail booking untuk review dan follow-up.',
            actionUrl: route('bookings.show', ['appointment' => $appointment->id], false),
            actionText: 'Lihat Booking',
            data: ['appointment_id' => $appointment->id],
            priority: 'normal',
            icon: 'calendar',
            notifiable: $appointment,
        );

        $notifications->create(
            user: $appointment->expert?->user_id,
            type: 'appointment_completed',
            title: 'Sesi selesai',
            message: 'Sesi konsultasi telah selesai dan masuk post-session.',
            actionUrl: route('bookings.show', ['appointment' => $appointment->id], false),
            actionText: 'Lihat Booking',
            data: ['appointment_id' => $appointment->id],
            priority: 'normal',
            icon: 'calendar',
            notifiable: $appointment,
        );

        broadcast(new AppointmentUpdated($appointment->loadMissing('expert'), 'completed'));

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::MEETING_COMPLETED,
            actor: $request->user(),
            actorRole: 'expert',
        );

        return back()->with('success', 'Sesi berhasil diselesaikan.');
    }

}
