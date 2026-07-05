<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ConsultationReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
        Cache::flush();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function admin_can_view_consultation_reports_index_with_chart_data_and_financial_summaries(): void
    {
        $admin = $this->userWithRole('admin');

        // Create paid and completed appointments with fees and earnings
        $client = User::factory()->create();
        $client->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Advanced Consulting Session',
            'appointment_date' => '2026-07-01',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Completed,
            'price' => 1000000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'amount' => 1000000,
            'platform_fee_percentage' => 10,
            'platform_fee_amount' => 100000,
            'payment_gateway_fee' => 5000,
            'expert_earning' => 895000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports/Consultations/Index')
            ->has('summary', fn (Assert $summary) => $summary
                ->where('totalConsultations', 1)
                ->where('completedConsultations', 1)
                ->where('paidTransactions', 1)
                ->where('grossRevenue', 1000000)
                ->where('netPlatformFee', 100000)
                ->where('expertEarnings', 895000)
            )
            ->has('trendData')
            ->has('topSkills')
        );
    }

    #[Test]
    public function admin_can_export_consultation_reports_as_csv(): void
    {
        $admin = $this->userWithRole('admin');

        $client = User::factory()->create();
        $client->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Coding Help',
            'appointment_date' => '2026-07-02',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Completed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'amount' => 500000,
            'platform_fee_percentage' => 10,
            'platform_fee_amount' => 50000,
            'payment_gateway_fee' => 2500,
            'expert_earning' => 447500,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.export', [
                'status' => 'completed',
                'format' => 'csv',
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-konsultasi-' . now()->format('Y-m-d') . '.csv"');

        $content = $response->streamedContent();
        
        $this->assertStringContainsString('Kode Booking', $content);
        $this->assertStringContainsString('Standard Coding Help', $content);
        $this->assertStringContainsString('500000', $content);
        $this->assertStringContainsString('50000', $content);
        $this->assertStringContainsString('447500', $content);
    }

    #[Test]
    public function admin_can_export_consultation_reports_as_xlsx(): void
    {
        $admin = $this->userWithRole('admin');

        $client = User::factory()->create();
        $client->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Coding Help',
            'appointment_date' => '2026-07-02',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Completed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'amount' => 500000,
            'platform_fee_percentage' => 10,
            'platform_fee_amount' => 50000,
            'payment_gateway_fee' => 2500,
            'expert_earning' => 447500,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.export', [
                'status' => 'completed',
                'format' => 'xlsx',
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-konsultasi-' . now()->format('Y-m-d') . '.xlsx"');

        $content = $response->streamedContent();
        $this->assertNotEmpty($content);
    }

    #[Test]
    public function admin_can_export_consultation_reports_as_pdf(): void
    {
        $admin = $this->userWithRole('admin');

        $client = User::factory()->create();
        $client->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Standard Coding Help',
            'appointment_date' => '2026-07-02',
            'start_time' => '13:00',
            'end_time' => '14:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Completed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'amount' => 500000,
            'platform_fee_percentage' => 10,
            'platform_fee_amount' => 50000,
            'payment_gateway_fee' => 2500,
            'expert_earning' => 447500,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.export', [
                'status' => 'completed',
                'format' => 'pdf',
            ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'attachment; filename="laporan-konsultasi-' . now()->format('Y-m-d') . '.pdf"');

        $content = $response->getContent();
        $this->assertNotEmpty($content);
    }

    #[Test]
    public function regular_user_cannot_access_or_export_consultation_reports(): void
    {
        $user = $this->userWithRole('user');

        $responseIndex = $this->actingAs($user)
            ->get(route('admin.reports.consultations.index'));
        $responseIndex->assertStatus(403);

        $responseExport = $this->actingAs($user)
            ->get(route('admin.reports.consultations.export'));
        $responseExport->assertStatus(403);
    }

    #[Test]
    public function invalid_date_filters_do_not_crash_the_report(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.index', [
                'from' => 'not-a-date',
                'to' => '2026-02-31',
            ]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports/Consultations/Index')
            ->has('summary')
            ->has('trendData')
        );
    }

    #[Test]
    public function trend_data_fills_gap_dates_with_zero_values(): void
    {
        $admin = $this->userWithRole('admin');

        $client = User::factory()->create();
        $client->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        // Create appointment on day 1 only (2026-07-01), leave 2026-07-02 empty
        $appointment = Appointment::query()->create([
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Trend Gap Test',
            'appointment_date' => '2026-07-01',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Completed,
            'price' => 200000,
            'currency' => 'IDR',
        ]);

        Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $client->id,
            'expert_id' => $expert->id,
            'amount' => 200000,
            'platform_fee_percentage' => 10,
            'platform_fee_amount' => 20000,
            'payment_gateway_fee' => 1000,
            'expert_earning' => 179000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.consultations.index', [
                'from' => '2026-07-01',
                'to' => '2026-07-03',
            ]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports/Consultations/Index')
            ->has('trendData', 3, fn (Assert $point) => $point
                ->hasAll(['label', 'gross', 'fee', 'earning', 'count'])
            )
        );
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return $user;
    }
}
