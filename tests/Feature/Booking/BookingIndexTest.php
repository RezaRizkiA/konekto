<?php

namespace Tests\Feature\Booking;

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
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BookingIndexTest extends TestCase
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
    public function user_can_access_bookings_index_and_only_sees_their_bookings(): void
    {
        $user = $this->user();
        $otherUser = $this->user();
        $ownBooking = $this->booking($user, status: AppointmentStatus::Confirmed);
        $this->booking($otherUser, status: AppointmentStatus::Confirmed);

        $response = $this
            ->actingAs($user)
            ->get(route('user.appointments.index'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.id', $ownBooking->id)
                ->where('pagination.total', 1)
            );
    }

    #[Test]
    public function bookings_index_filters_by_status(): void
    {
        $user = $this->user();
        $confirmed = $this->booking($user, status: AppointmentStatus::Confirmed);
        $this->booking($user, status: AppointmentStatus::PendingExpert);

        $response = $this
            ->actingAs($user)
            ->get(route('user.appointments.index', ['status' => AppointmentStatus::Confirmed->value]));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.status', AppointmentStatus::Confirmed->value)
                ->where('bookings.0.id', $confirmed->id)
                ->where('pagination.total', 1)
            );
    }

    #[Test]
    public function bookings_index_searches_by_expert_package_and_code(): void
    {
        $user = $this->user();
        $booking = $this->booking(
            user: $user,
            expertName: 'Aris Setiawan',
            packageName: 'Leadership Coaching',
            status: AppointmentStatus::Confirmed,
        );
        $this->booking($user, expertName: 'Sarah Wijaya', packageName: 'Cloud Review');

        $this
            ->actingAs($user)
            ->get(route('user.appointments.index', ['search' => 'Aris']))
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.id', $booking->id)
                ->where('pagination.total', 1)
            );

        $this
            ->actingAs($user)
            ->get(route('user.appointments.index', ['search' => 'Leadership']))
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.id', $booking->id)
                ->where('pagination.total', 1)
            );

        $this
            ->actingAs($user)
            ->get(route('user.appointments.index', ['search' => 'BK-'.$booking->id]))
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.id', $booking->id)
                ->where('pagination.total', 1)
            );
    }

    #[Test]
    public function bookings_index_paginates_results(): void
    {
        $user = $this->user();

        foreach (range(1, 11) as $index) {
            $this->booking($user, packageName: "Session {$index}", dayOffset: $index);
        }

        $response = $this
            ->actingAs($user)
            ->get(route('user.appointments.index'));

        $response
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('pagination.total', 11)
                ->where('pagination.currentPage', 1)
                ->where('pagination.lastPage', 2)
                ->has('bookings', 10)
            );
    }

    #[Test]
    public function owner_can_view_own_booking_detail(): void
    {
        $owner = $this->user();
        $booking = $this->booking($owner, status: AppointmentStatus::Confirmed);

        $this
            ->actingAs($owner)
            ->get(route('user.appointment.show', $booking))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('User/Appointments/Show')
                ->where('booking.id', $booking->id)
            );
    }

    #[Test]
    public function non_owner_cannot_see_booking_detail(): void
    {
        $owner = $this->user();
        $otherUser = $this->user();
        $booking = $this->booking($owner);

        $this
            ->actingAs($otherUser)
            ->get(route('user.appointment.show', $booking))
            ->assertForbidden();
    }

    #[Test]
    public function expired_pending_payment_is_expired_before_index_render(): void
    {
        $user = $this->user();
        $booking = $this->booking(
            user: $user,
            status: AppointmentStatus::PendingPayment,
            paymentStatus: PaymentStatus::Pending,
            paymentExpiresAt: now()->subMinute(),
        );

        $this
            ->actingAs($user)
            ->get(route('user.appointments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('bookings.0.id', $booking->id)
                ->where('bookings.0.status', AppointmentStatus::Expired->value)
            );

        $this->assertSame(AppointmentStatus::Expired, $booking->fresh()->status);
        $this->assertSame(PaymentStatus::Expired, $booking->transaction()->firstOrFail()->payment_status);
    }

    private function user(): User
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        return $user;
    }

    private function booking(
        User $user,
        ?string $expertName = null,
        string $packageName = 'Standard Strategy',
        AppointmentStatus $status = AppointmentStatus::PendingExpert,
        PaymentStatus $paymentStatus = PaymentStatus::Paid,
        ?\DateTimeInterface $paymentExpiresAt = null,
        int $dayOffset = 1,
    ): Appointment {
        $expert = Expert::factory()->approved()->create();

        if ($expertName !== null) {
            $expert->user->update(['name' => $expertName]);
        }

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => $packageName,
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => $packageName,
            'appointment_date' => now()->addDays($dayOffset)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => $status,
            'payment_expires_at' => $paymentExpiresAt,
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
            'expires_at' => $paymentExpiresAt,
        ]);

        return $appointment;
    }
}
