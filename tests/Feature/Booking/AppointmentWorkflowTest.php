<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentRescheduleRequest;
use App\Models\AppointmentSupportCase;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppointmentAuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function expert_can_approve_own_paid_pending_appointment(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertNotNull($appointment->expert_responded_at);
        $this->assertNull($appointment->meeting_link);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'appointment_confirmed',
        ]);
    }

    #[Test]
    public function expert_approve_confirmed_appointment_is_idempotent(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => $appointment->getMorphClass(),
            'notifiable_id' => $appointment->id,
            'type' => 'appointment_confirmed',
        ]);
        $this->assertDatabaseMissing('appointment_audit_events', [
            'appointment_id' => $appointment->id,
            'event_type' => AppointmentAuditLogger::EXPERT_CONFIRMED,
        ]);
    }

    #[Test]
    public function expert_cannot_approve_past_pending_booking_without_reschedule(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(
            appointmentDate: now()->subDay()->toDateString(),
            startTime: '10:00',
            endTime: '11:00',
        );
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertUnprocessable()
            ->assertSee('Jadwal booking sudah lewat. Koordinasikan jadwal baru melalui chat sebelum booking dikonfirmasi.');

        $this->assertSame(AppointmentStatus::PendingExpert, $appointment->refresh()->status);
    }

    #[Test]
    public function assigned_expert_can_set_and_update_meeting_link_for_confirmed_appointment(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->put(route('expert.appointments.meeting-link.update', $appointment), [
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
                'meeting_platform' => 'google_meet',
            ])
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame('https://meet.google.com/abc-defg-hij', $appointment->meeting_link);
        $this->assertSame('google_meet', $appointment->meeting_platform->value);

        $this
            ->actingAs($expert->user)
            ->put(route('expert.appointments.meeting-link.update', $appointment), [
                'meeting_link' => 'https://zoom.us/j/123456789',
                'meeting_platform' => 'zoom',
            ])
            ->assertRedirect();

        $this->assertSame('https://zoom.us/j/123456789', $appointment->refresh()->meeting_link);
    }

    #[Test]
    public function meeting_link_update_requires_assigned_expert_and_valid_url(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment(status: AppointmentStatus::Confirmed);
        $expert->user->assignRole('expert');
        $otherExpert = Expert::factory()->approved()->create();
        $otherExpert->user->assignRole('expert');

        $this
            ->actingAs($otherExpert->user)
            ->put(route('expert.appointments.meeting-link.update', $appointment), [
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
                'meeting_platform' => 'google_meet',
            ])
            ->assertForbidden();

        $this
            ->actingAs($user)
            ->put(route('expert.appointments.meeting-link.update', $appointment), [
                'meeting_link' => 'https://meet.google.com/abc-defg-hij',
                'meeting_platform' => 'google_meet',
            ])
            ->assertForbidden();

        $this
            ->actingAs($expert->user)
            ->put(route('expert.appointments.meeting-link.update', $appointment), [
                'meeting_link' => 'not-a-url',
                'meeting_platform' => 'google_meet',
            ])
            ->assertSessionHasErrors('meeting_link');
    }

    #[Test]
    public function expert_dashboard_upcoming_exposes_join_window_and_missing_meeting_link_state(): void
    {
        [$earlyAppointment, , $expert] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->addHour()->toDateString(),
            startTime: now()->addHour()->format('H:i'),
            endTime: now()->addHours(2)->format('H:i'),
            meetingLink: 'https://meet.google.com/early-session',
        );
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingAppointments.0.id', $earlyAppointment->id)
                ->where('upcomingAppointments.0.code', 'BK-'.str_pad((string) $earlyAppointment->id, 4, '0', STR_PAD_LEFT))
                ->where('upcomingAppointments.0.can_join_meeting', false)
                ->where('upcomingAppointments.0.meeting_link', 'https://meet.google.com/early-session')
            );

        $earlyAppointment->delete();

        [$joinableAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->toDateString(),
            startTime: now()->addMinutes(3)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
            meetingLink: 'https://meet.google.com/live-session',
        );
        $joinableAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingAppointments.0.id', $joinableAppointment->id)
                ->where('upcomingAppointments.0.can_join_meeting', true)
            );

        $joinableAppointment->delete();

        [$missingLinkAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->toDateString(),
            startTime: now()->addMinutes(3)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
        );
        $missingLinkAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingAppointments.0.id', $missingLinkAppointment->id)
                ->where('upcomingAppointments.0.meeting_link', null)
                ->where('upcomingAppointments.0.can_join_meeting', false)
                ->where('upcomingAppointments.0.can_manage_meeting_link', true)
            );
    }

    #[Test]
    public function expert_can_complete_appointment_after_session_starts(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->toDateString(),
            startTime: now()->subMinutes(5)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
            meetingLink: 'https://meet.google.com/live-session',
        );
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.complete', $appointment))
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Completed, $appointment->status);
        $this->assertNotNull($appointment->completed_at);
        $this->assertNotNull($appointment->post_session_checked_at);
        $this->assertSame(2, Notification::query()->where('type', 'appointment_completed')->count());
    }

    #[Test]
    public function expert_cannot_complete_invalid_appointment_states(): void
    {
        [$futureAppointment, , $expert] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->addDay()->toDateString(),
            startTime: '10:00',
            endTime: '11:00',
        );
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.complete', $futureAppointment))
            ->assertUnprocessable();

        [$unpaidAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Pending,
            appointmentDate: now()->toDateString(),
            startTime: now()->subMinutes(5)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
        );
        $unpaidAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.complete', $unpaidAppointment))
            ->assertUnprocessable();

        [$otherAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->toDateString(),
            startTime: now()->subMinutes(5)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
        );

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.complete', $otherAppointment))
            ->assertForbidden();

        [$completedAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Completed,
            appointmentDate: now()->toDateString(),
            startTime: now()->subMinutes(5)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
        );
        $completedAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.complete', $completedAppointment))
            ->assertUnprocessable();
    }

    #[Test]
    public function expert_cannot_approve_unpaid_or_other_experts_appointment(): void
    {
        [$appointment, , $expert] = $this->createPaidAppointment(paymentStatus: PaymentStatus::Pending);
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $appointment))
            ->assertUnprocessable();

        [$otherAppointment] = $this->createPaidAppointment();

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.approve', $otherAppointment))
            ->assertForbidden();
    }

    #[Test]
    public function expert_rejects_appointment_and_opens_support_case(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->post(route('expert.appointments.reject', $appointment), [
                'reason' => 'Saya ada jadwal mendadak dan tidak bisa mengambil sesi ini.',
            ])
            ->assertRedirect();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Rejected, $appointment->status);
        $this->assertSame(1, AppointmentSupportCase::query()->where('type', 'expert_rejected')->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'appointment_rejected',
        ]);
    }

    #[Test]
    public function booking_owner_can_create_support_refund_and_reschedule_requests(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
                'category' => 'meeting_access',
                'description' => 'Saya butuh bantuan untuk memastikan jadwal sesi.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), $this->reschedulePayload([
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ]))
            ->assertCreated();

        $appointment->forceFill([
            'support_escalated_at' => now(),
        ])->save();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena jadwal ini sudah bermasalah.',
            ])
            ->assertCreated();

        $this->assertSame(1, AppointmentRescheduleRequest::query()->count());
        $this->assertSame(1, AppointmentRefundRequest::query()->count());
        $this->assertDatabaseHas('appointment_support_cases', [
            'appointment_id' => $appointment->id,
            'type' => 'manual_support',
            'category' => 'meeting_access',
        ]);
        $this->assertSame(2, AppointmentSupportCase::query()->count());
        $this->assertSame(1, $appointment->messages()->where('type', 'system')->count());
    }

    #[Test]
    public function manual_support_case_requires_context_description(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category', 'description']);
    }

    #[Test]
    public function booking_show_exposes_support_category_label(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'manual_support',
                'category' => 'technical_issue',
                'description' => 'Audio saya bermasalah saat mencoba membuka sesi.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.supportCase.category', 'technical_issue')
                ->where('booking.supportCase.categoryLabel', 'Kendala teknis')
            );
    }

    #[Test]
    public function booking_show_exposes_user_viewer_role_and_user_capabilities(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'user')
                ->where('booking.canViewPaymentActions', true)
                ->where('booking.canUseSupportAssistant', true)
                ->where('booking.canApproveBooking', false)
                ->where('booking.canManageMeetingLink', false)
            );
    }

    #[Test]
    public function booking_show_exposes_expert_viewer_role_and_expert_capabilities(): void
    {
        [$pendingAppointment, , $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        $this
            ->actingAs($expert->user)
            ->get(route('expert.appointment.show', $pendingAppointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'expert')
                ->where('booking.canApproveBooking', true)
                ->where('booking.canRejectBooking', true)
                ->where('booking.canProposeReschedule', true)
                ->where('booking.canUseSupportAssistant', false)
            );

        [$pastPendingAppointment] = $this->createPaidAppointment(
            appointmentDate: now()->subDay()->toDateString(),
            startTime: '10:00',
            endTime: '11:00',
        );
        $pastPendingAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->get(route('expert.appointment.show', $pastPendingAppointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'expert')
                ->where('booking.canApproveBooking', false)
                ->where('booking.canRejectBooking', true)
                ->where('booking.canProposeReschedule', false)
            );

        [$confirmedAppointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->toDateString(),
            startTime: now()->subMinutes(5)->format('H:i'),
            endTime: now()->addHour()->format('H:i'),
        );
        $confirmedAppointment->forceFill(['expert_id' => $expert->id])->save();

        $this
            ->actingAs($expert->user)
            ->get(route('expert.appointment.show', $confirmedAppointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'expert')
                ->where('booking.canManageMeetingLink', true)
                ->where('booking.canCompleteSession', true)
            );
    }

    #[Test]
    public function admin_can_open_booking_show_with_admin_review_capability(): void
    {
        [$appointment] = $this->createPaidAppointment();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        AppointmentSupportCase::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $appointment->user_id,
            'expert_id' => $appointment->expert_id,
            'opened_by_user_id' => $appointment->user_id,
            'type' => 'manual_support',
            'category' => 'other',
            'subject' => 'Bantuan booking',
            'description' => 'Saya membutuhkan bantuan dari admin.',
            'status' => 'open',
        ]);

        $this
            ->actingAs($admin)
            ->get(route('admin.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'admin')
                ->where('booking.canAdminReviewWorkflow', true)
                ->where('booking.canUseSupportAssistant', false)
                ->where('booking.canManageOutcome', false)
            );
    }

    #[Test]
    public function booking_show_decide_reschedule_capability_matches_waiting_role(): void
    {
        [$appointment, $user, $expert] = $this->createPaidAppointment();
        $expert->user->assignRole('expert');

        AppointmentRescheduleRequest::query()->create([
            'appointment_id' => $appointment->id,
            'requested_by_user_id' => $expert->user_id,
            'requested_by_role' => 'expert',
            'old_appointment_date' => $appointment->appointment_date,
            'old_start_time' => $appointment->start_time,
            'old_end_time' => $appointment->end_time,
            'requested_appointment_date' => now()->addDays(4)->toDateString(),
            'requested_start_time' => '13:00',
            'requested_end_time' => '14:00',
            'reason' => 'Expert meminta perubahan jadwal konsultasi.',
            'status' => 'pending_user',
            'waiting_on' => 'user',
        ]);

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'user')
                ->where('booking.canDecideReschedule', true)
            );

        $this
            ->actingAs($expert->user)
            ->get(route('expert.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.viewerRole', 'expert')
                ->where('booking.canDecideReschedule', false)
            );
    }

    #[Test]
    public function duplicate_active_reschedule_and_refund_requests_are_blocked(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), $this->reschedulePayload([
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ]))
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), $this->reschedulePayload([
                'reason' => 'Saya ingin mengirim request reschedule kedua untuk jadwal ini.',
            ]))
            ->assertUnprocessable()
            ->assertSee('Request reschedule aktif sedang diproses.');

        $appointment->forceFill([
            'support_escalated_at' => now(),
        ])->save();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin refund karena jadwal ini sudah bermasalah.',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.refund-requests.store', $appointment), [
                'reason' => 'Saya ingin mengirim refund request kedua untuk booking ini.',
            ])
            ->assertUnprocessable()
            ->assertSee('Refund request aktif sedang diproses.');
    }

    #[Test]
    public function reschedule_to_a_slot_within_minimum_lead_time_is_rejected(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $leadHours = (int) config('booking.min_lead_hours', 5);

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), $this->reschedulePayload([
                'requested_appointment_date' => now()->toDateString(),
                'requested_start_time' => now()->addHours(2)->format('H:i'),
                'requested_end_time' => now()->addHours(3)->format('H:i'),
            ]))
            ->assertUnprocessable()
            ->assertSee("Jadwal baru wajib minimal {$leadHours} jam dari sekarang.");
    }

    #[Test]
    public function booking_show_exposes_action_reasons_and_workflow_status_labels(): void
    {
        [$appointment, $user] = $this->createPaidAppointment();

        $this
            ->actingAs($user)
            ->postJson(route('bookings.reschedule-requests.store', $appointment), $this->reschedulePayload([
                'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
            ]))
            ->assertCreated();

        $this
            ->actingAs($user)
            ->get(route('user.appointment.show', $appointment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('booking.availableActions.1.key', 'request_reschedule')
                ->where('booking.availableActions.1.available', false)
                ->where('booking.availableActions.1.disabledReason', 'Request reschedule aktif sedang diproses.')
                ->where('booking.reschedulePolicy.used', 1)
                ->where('booking.reschedulePolicy.limit', 2)
                ->where('booking.reschedulePolicy.remaining', 1)
                ->where('booking.reschedulePolicy.statusLabel', 'Pending')
                ->where('booking.rescheduleRequests.0.statusLabel', 'Menunggu persetujuan expert')
                ->where('booking.rescheduleRequests.0.oldAppointmentDate', $appointment->appointment_date->toDateString())
                ->where('booking.rescheduleRequests.0.oldStartTime', $appointment->start_time)
            );
    }

    #[Test]
    public function ended_confirmed_session_becomes_completed(): void
    {
        [$appointment] = $this->createPaidAppointment(
            status: AppointmentStatus::Confirmed,
            appointmentDate: now()->subDay()->toDateString(),
            startTime: '10:00',
            endTime: '11:00',
            meetingLink: 'https://meet.test/session',
        );

        $this->artisan('bookings:process-session-lifecycle')->assertSuccessful();

        $appointment->refresh();

        $this->assertSame(AppointmentStatus::Completed, $appointment->status);
        $this->assertNotNull($appointment->completed_at);
        $this->assertSame(2, Notification::query()->where('type', 'appointment_completed')->count());
    }

    /**
     * @return array{0: Appointment, 1: User, 2: Expert}
     */
    private function createPaidAppointment(
        AppointmentStatus $status = AppointmentStatus::PendingExpert,
        PaymentStatus $paymentStatus = PaymentStatus::Paid,
        ?string $appointmentDate = null,
        string $startTime = '10:00',
        string $endTime = '11:00',
        ?string $meetingLink = null,
    ): array {
        $user = User::factory()->create();
        $user->assignRole('user');
        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => now()->addDays(4)->dayOfWeek,
            'start_time' => '08:00',
            'end_time' => '18:00',
            'is_available' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate ?? now()->addDays(3)->toDateString(),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => 60,
            'status' => $status,
            'meeting_link' => $meetingLink,
            'meeting_platform' => $meetingLink ? 'google_meet' : null,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 504440,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 4440,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => $paymentStatus,
        ]);

        return [$appointment, $user, $expert];
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function reschedulePayload(array $overrides = []): array
    {
        return array_merge([
            'requested_appointment_date' => now()->addDays(4)->toDateString(),
            'requested_start_time' => '13:00',
            'requested_end_time' => '14:00',
            'reason' => 'Saya perlu mengubah jadwal karena ada konflik jadwal internal.',
        ], $overrides);
    }
}
