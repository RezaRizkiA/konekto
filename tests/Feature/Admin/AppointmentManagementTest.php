<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use App\Models\AppointmentRefundRequest;
use App\Models\AppointmentSupportCase;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function admin_can_list_all_appointments(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan');

        $response = $this->actingAs($admin)
            ->get(route('admin.appointments.index'))
            ->assertOk();

        $response->assertInertia(fn ($page) => $page
            ->has('appointments.data')
            ->where('appointments.data.0.bookingCode', 'BK-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT))
        );
    }

    #[Test]
    public function admin_can_view_appointment_detail(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan');

        $response = $this->actingAs($admin)
            ->get(route('admin.appointments.show', $booking))
            ->assertOk();

        $response->assertInertia(fn ($page) => $page
            ->has('booking')
            ->where('booking.code', 'BK-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT))
            ->where('clientDetails.email', $user->email)
        );
    }

    #[Test]
    public function admin_can_update_meeting_link_for_confirmed_appointment(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan', 'Standard Tier', AppointmentStatus::Confirmed);

        $response = $this->actingAs($admin)
            ->put(route('admin.appointments.force-meeting-link', $booking), [
                'meeting_link' => 'https://zoom.us/j/1234567890',
                'meeting_platform' => 'zoom',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('https://zoom.us/j/1234567890', $booking->meeting_link);
        $this->assertSame('zoom', $booking->meeting_platform->value);

        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $booking->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
            'event_type' => 'meeting_link_updated',
        ]);
    }

    #[Test]
    public function admin_cannot_update_meeting_link_for_completed_appointment(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan', 'Standard Tier', AppointmentStatus::Completed);

        $this->actingAs($admin)
            ->put(route('admin.appointments.force-meeting-link', $booking), [
                'meeting_link' => 'https://zoom.us/j/1234567890',
                'meeting_platform' => 'zoom',
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function admin_can_force_cancel_pending_payment_unpaid_appointment(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan', 'Standard Tier', AppointmentStatus::PendingPayment, PaymentStatus::Pending);

        $response = $this->actingAs($admin)
            ->post(route('admin.appointments.force-cancel', $booking), [
                'reason' => 'Administrative Cancellation',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(AppointmentStatus::Cancelled, $booking->status);
        $this->assertSame($admin->id, $booking->cancelled_by_user_id);
        $this->assertSame('Administrative Cancellation', $booking->cancellation_reason);

        // Transaction is cancelled too
        $this->assertSame(PaymentStatus::Cancelled, $booking->transaction->payment_status);

        // No refund request should be created because it was unpaid
        $this->assertDatabaseMissing('appointment_refund_requests', [
            'appointment_id' => $booking->id,
        ]);

        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $booking->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
            'event_type' => 'booking_cancelled',
        ]);
    }

    #[Test]
    public function admin_can_force_cancel_paid_appointment_and_auto_trigger_refund_request(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan', 'Standard Tier', AppointmentStatus::Confirmed, PaymentStatus::Paid);

        $response = $this->actingAs($admin)
            ->post(route('admin.appointments.force-cancel', $booking), [
                'reason' => 'Admin cancellation for paid booking',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(AppointmentStatus::Cancelled, $booking->status);

        // Refund request and support case are created automatically
        $supportCase = AppointmentSupportCase::query()->where('appointment_id', $booking->id)->firstOrFail();
        $this->assertSame('refund_request', $supportCase->type);
        $this->assertSame('open', $supportCase->status);

        $refundRequest = AppointmentRefundRequest::query()->where('appointment_id', $booking->id)->firstOrFail();
        $this->assertSame('in_review', $refundRequest->status);
        $this->assertSame($admin->id, $refundRequest->requested_by_user_id);

        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $booking->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
            'event_type' => 'booking_cancelled',
        ]);
    }

    #[Test]
    public function admin_can_force_complete_appointment(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $booking = $this->booking($user, 'Expert Setiawan', 'Standard Tier', AppointmentStatus::Confirmed);

        $response = $this->actingAs($admin)
            ->post(route('admin.appointments.force-complete', $booking))
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame(AppointmentStatus::Completed, $booking->status);
        $this->assertNotNull($booking->completed_at);

        $this->assertDatabaseHas('appointment_audit_events', [
            'appointment_id' => $booking->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
            'event_type' => 'meeting_completed',
        ]);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }

    private function booking(
        User $user,
        ?string $expertName = null,
        string $packageName = 'Standard Strategy',
        AppointmentStatus $status = AppointmentStatus::PendingExpert,
        PaymentStatus $paymentStatus = PaymentStatus::Paid,
    ): Appointment {
        $expert = Expert::factory()->approved()->create();

        if ($expertName !== null) {
            $expert->user->update(['name' => $expertName]);
        }

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => $packageName,
            'duration_minutes' => 60,
            'price' => 500000,
            'features' => [],
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => $packageName,
            'appointment_date' => now()->addDays(1)->toDateString(),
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
        ]);

        return $appointment;
    }
}
