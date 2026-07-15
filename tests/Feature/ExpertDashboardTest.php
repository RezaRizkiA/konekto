<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Experts\GetExpertDashboardDataAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertDashboardTest extends TestCase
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
    public function dashboard_exposes_the_three_most_recent_appointments(): void
    {
        $expert = $this->createExpert();
        $oldestAppointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::PendingExpert,
            paymentStatus: PaymentStatus::Paid,
        );
        $secondAppointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Pending,
        );
        $thirdAppointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Completed,
            paymentStatus: PaymentStatus::Paid,
        );
        $latestAppointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Rejected,
            paymentStatus: PaymentStatus::Paid,
        );

        $this->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.pending_requests', 1)
                ->has('recentAppointments', 3)
                ->where('recentAppointments.0.id', $latestAppointment->id)
                ->where('recentAppointments.1.id', $thirdAppointment->id)
                ->where('recentAppointments.2.id', $secondAppointment->id)
                ->missing('pendingAppointments')
            );

        $this->assertNotSame($oldestAppointment->id, $latestAppointment->id);
    }

    #[Test]
    public function expert_dashboard_requires_an_approved_expert(): void
    {
        $regularUser = User::factory()->create();
        $regularUser->assignRole('user');

        $this->actingAs($regularUser)
            ->get(route('expert.dashboard'))
            ->assertForbidden();

        $pendingExpert = Expert::factory()->pending()->create();
        $pendingExpert->user->assignRole('expert');

        $this->actingAs($pendingExpert->user)
            ->get(route('expert.dashboard'))
            ->assertRedirect(route('expert.onboarding.pending'));
    }

    #[Test]
    public function dashboard_exposes_package_summary_and_pending_reschedule_requests(): void
    {
        $expert = $this->createExpert();
        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 350000,
            'features' => [],
            'is_active' => true,
        ]);
        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'advanced',
            'name' => 'Advanced Consultation',
            'duration_minutes' => 90,
            'price' => 500000,
            'features' => [],
            'is_active' => true,
        ]);
        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'basic',
            'name' => 'Legacy Consultation',
            'duration_minutes' => 30,
            'price' => 100000,
            'features' => [],
            'is_active' => false,
        ]);
        $appointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Paid,
        );

        $rescheduleRequest = AppointmentRescheduleRequest::query()->create([
            'appointment_id' => $appointment->id,
            'requested_by_user_id' => $appointment->user_id,
            'requested_by_role' => 'user',
            'old_appointment_date' => $appointment->appointment_date,
            'old_start_time' => $appointment->start_time,
            'old_end_time' => $appointment->end_time,
            'requested_appointment_date' => now()->addDays(4)->toDateString(),
            'requested_start_time' => '13:00',
            'requested_end_time' => '14:00',
            'reason' => 'User perlu memindahkan jadwal konsultasi.',
            'status' => 'pending_expert',
            'waiting_on' => 'expert',
            'expires_at' => now()->addHours(2),
        ]);

        $this->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('expert.starting_package_price', 350000)
                ->where('expert.active_package_count', 2)
                ->has('rescheduleRequests', 1)
                ->where('rescheduleRequests.0.id', $rescheduleRequest->id)
                ->where('rescheduleRequests.0.appointment_id', $appointment->id)
            );
    }

    #[Test]
    public function dashboard_excludes_expired_reschedule_requests(): void
    {
        $expert = $this->createExpert();
        $appointment = $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Paid,
        );

        $activeRequest = AppointmentRescheduleRequest::query()->create([
            'appointment_id' => $appointment->id,
            'requested_by_user_id' => $appointment->user_id,
            'requested_by_role' => 'user',
            'old_appointment_date' => $appointment->appointment_date,
            'old_start_time' => $appointment->start_time,
            'old_end_time' => $appointment->end_time,
            'requested_appointment_date' => now()->addDays(4)->toDateString(),
            'requested_start_time' => '13:00',
            'requested_end_time' => '14:00',
            'reason' => 'Active reschedule.',
            'status' => 'pending_expert',
            'waiting_on' => 'expert',
            'expires_at' => now()->addHours(2),
        ]);

        $expiredRequest = AppointmentRescheduleRequest::query()->create([
            'appointment_id' => $appointment->id,
            'requested_by_user_id' => $appointment->user_id,
            'requested_by_role' => 'user',
            'old_appointment_date' => $appointment->appointment_date,
            'old_start_time' => $appointment->start_time,
            'old_end_time' => $appointment->end_time,
            'requested_appointment_date' => now()->addDays(5)->toDateString(),
            'requested_start_time' => '14:00',
            'requested_end_time' => '15:00',
            'reason' => 'Expired reschedule.',
            'status' => 'pending_expert',
            'waiting_on' => 'expert',
            'expires_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($expert->user)
            ->get(route('expert.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('rescheduleRequests', 1)
                ->where('rescheduleRequests.0.id', $activeRequest->id)
            );
    }

    #[Test]
    public function upcoming_appointment_query_count_does_not_grow_per_card(): void
    {
        $expert = $this->createExpert();
        $this->createAppointment(
            expert: $expert,
            status: AppointmentStatus::Confirmed,
            paymentStatus: PaymentStatus::Paid,
        );

        $singleAppointmentQueryCount = $this->dashboardQueryCount($expert);

        foreach (range(1, 4) as $dayOffset) {
            $this->createAppointment(
                expert: $expert,
                status: AppointmentStatus::Confirmed,
                paymentStatus: PaymentStatus::Paid,
                appointmentDate: now()->addDays($dayOffset + 1)->toDateString(),
            );
        }

        $fiveAppointmentQueryCount = $this->dashboardQueryCount($expert);

        $this->assertLessThanOrEqual(
            $singleAppointmentQueryCount,
            $fiveAppointmentQueryCount,
            'Dashboard query count should stay constant as upcoming cards increase.',
        );
    }

    private function createExpert(): Expert
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');

        return $expert;
    }

    private function createAppointment(
        Expert $expert,
        AppointmentStatus $status,
        PaymentStatus $paymentStatus,
        ?string $appointmentDate = null,
    ): Appointment {
        $user = User::factory()->create();
        $user->assignRole('user');

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Dashboard Consultation',
            'appointment_date' => $appointmentDate ?? now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => $status,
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
            'paid_at' => $paymentStatus === PaymentStatus::Paid ? now() : null,
        ]);

        return $appointment;
    }

    private function dashboardQueryCount(Expert $expert): int
    {
        $expert->user->unsetRelation('expert');
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->app->make(GetExpertDashboardDataAction::class)->handle($expert->user);

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queryCount;
    }
}
