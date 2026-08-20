<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function user_dashboard_loads_upcoming_paid_session_with_latest_transaction(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $expert = Expert::factory()->approved()->create();
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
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
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession.id', $appointment->id)
                ->where('upcomingSession.paymentStatus', PaymentStatus::Paid->value)
                ->where('upcomingSession.canViewBooking', true)
                ->where('upcomingSession.primaryAction', 'view_booking')
            );
    }

    #[Test]
    public function user_dashboard_excludes_unpaid_upcoming_sessions(): void
    {
        Carbon::setTestNow('2026-06-07 08:00:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Pending,
            appointmentDate: '2026-06-08',
        );

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession', null)
            );
    }

    #[Test]
    public function completed_session_is_replaced_by_next_paid_active_session(): void
    {
        Carbon::setTestNow('2026-06-07 08:00:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::Completed,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-08',
        );

        $next = $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-09',
        );

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession.id', $next->id)
            );
    }

    #[Test]
    public function confirmed_session_counts_down_at_h30_but_only_joins_at_h15(): void
    {
        Carbon::setTestNow('2026-06-07 09:40:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $appointment = $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
            meetingLink: 'https://meet.test/session-1',
        );

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession.id', $appointment->id)
                ->where('upcomingSession.showCountdown', true)
                ->where('upcomingSession.canJoinMeeting', false)
                ->where('upcomingSession.primaryAction', 'view_booking')
            );

        Carbon::setTestNow('2026-06-07 09:46:00');

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession.id', $appointment->id)
                ->where('upcomingSession.showCountdown', true)
                ->where('upcomingSession.canJoinMeeting', true)
                ->where('upcomingSession.primaryAction', 'join_meeting')
            );
    }

    #[Test]
    public function paid_pending_expert_session_exposes_expert_response_state(): void
    {
        Carbon::setTestNow('2026-06-07 09:30:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $appointment = $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
        );

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession.id', $appointment->id)
                ->where('upcomingSession.expertResponseState', 'urgent_h1')
                ->where('upcomingSession.showCountdown', false)
                ->where('upcomingSession.canJoinMeeting', false)
            );
    }

    #[Test]
    public function overdue_pending_expert_booking_stays_out_of_upcoming_but_requires_support_review(): void
    {
        Carbon::setTestNow('2026-06-08 09:00:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $appointment = $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
        );

        $response = $this
            ->actingAs($user)
            ->get(route('user.dashboard'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('upcomingSession', null)
                ->where('recentBookings.0.id', $appointment->id)
                ->where('recentBookings.0.status', AppointmentStatus::PendingExpert->value)
                ->where('recentBookings.0.expertResponseState', 'overdue')
                ->where('recentBookings.0.requiresSupportReview', true)
            );
    }

    #[Test]
    public function active_support_case_disables_support_review_flag_on_dashboard(): void
    {
        Carbon::setTestNow('2026-06-08 09:00:00');

        $user = User::factory()->create();
        $user->assignRole('user');

        $appointment = $this->createAppointmentWithTransaction(
            user: $user,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Paid,
            appointmentDate: '2026-06-07',
            startTime: '10:00',
            endTime: '11:00',
        );

        $this
            ->actingAs($user)
            ->postJson(route('bookings.support-cases.store', $appointment), [
                'type' => 'expert_no_response',
            ])
            ->assertCreated();

        $this
            ->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('recentBookings.0.id', $appointment->id)
                ->where('recentBookings.0.expertResponseState', 'overdue')
                ->where('recentBookings.0.requiresSupportReview', false)
            );
    }

    private function createAppointmentWithTransaction(
        User $user,
        AppointmentStatus $status,
        PaymentStatus $paymentStatus,
        string $appointmentDate,
        string $startTime = '10:00',
        string $endTime = '11:00',
        ?string $meetingLink = null,
    ): Appointment {
        $expert = Expert::factory()->approved()->create();
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Consultation',
            'appointment_date' => $appointmentDate,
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

        return $appointment;
    }
}
