<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class UserProfileTest extends TestCase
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
    public function authenticated_user_can_view_profile_edit_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this->actingAs($user)->get(route('user.profile.edit'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('User/Profile/Edit')
            ->where('user.id', $user->id)
            ->where('user.email', $user->email)
        );
    }

    #[Test]
    public function authenticated_user_can_view_security_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this->actingAs($user)->get(route('user.profile.security'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('User/Profile/Security')
        );
    }

    #[Test]
    public function user_can_update_profile_information_and_avatar_via_single_cta(): void
    {
        Storage::fake('public');

        /** @var User $user */
        $user = User::factory()->create([
            'name' => 'Old Name',
            'username' => 'olduser',
            'email' => 'old@example.com',
        ]);
        $user->assignRole('user');

        $file = UploadedFile::fake()->image('avatar.png', 200, 200);

        $response = $this->actingAs($user)->post(route('user.profile.update'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'avatar' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Budi Santoso',
            'username' => 'budisantoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
        ]);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    #[Test]
    public function user_can_update_password(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
        ]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->put(route('user.profile.update-password'), [
            'current_password' => 'old-password-123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    #[Test]
    public function user_can_delete_account(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->delete(route('user.profile.destroy'), [
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    #[Test]
    public function user_accessing_universal_profile_edit_is_redirected_to_user_profile_edit(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response->assertRedirect(route('user.profile.edit'));
    }

    #[Test]
    public function user_cannot_update_profile_information_via_universal_endpoints(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $responseBasic = $this->actingAs($user)->put(route('profile.update-basic'), [
            'name' => 'New Name',
            'username' => 'newusername',
            'email' => 'new@example.com',
            'timezone' => 'Asia/Jakarta',
        ]);
        $responseBasic->assertForbidden();

        $responseAvatar = $this->actingAs($user)->post(route('profile.update-avatar'), [
            'avatar' => UploadedFile::fake()->image('avatar.png', 200, 200),
        ]);
        $responseAvatar->assertForbidden();
    }

    #[Test]
    public function user_cannot_update_password_via_universal_endpoints(): void
    {
        /** @var User $user */
        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this->actingAs($user)->put(route('profile.update-password'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);
        $response->assertForbidden();
    }

    #[Test]
    public function user_cannot_delete_account_via_universal_endpoints(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->delete(route('profile.destroy'), [
            'password' => 'password123',
        ]);
        $response->assertForbidden();
    }

    #[Test]
    public function user_deletion_cancels_appointments_and_deletes_avatar(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test');
        Config::set('services.midtrans.base_url', 'https://api.sandbox.midtrans.com');
        Storage::fake('public');

        // 1. Create user with avatar
        /** @var User $user */
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
            'avatar' => 'avatars/test-avatar.png',
        ]);
        $user->assignRole('user');

        // Put a fake file on storage
        Storage::disk('public')->put('avatars/test-avatar.png', 'fake image content');
        Storage::disk('public')->assertExists('avatars/test-avatar.png');

        // 2. Create expert, package, active/pending appointment, and transaction for user
        $expert = Expert::factory()->approved()->create();
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => 'Standard Consultation',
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
            'title' => 'Standard Consultation',
            'appointment_date' => '2026-06-01',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'price' => 500000,
            'currency' => 'IDR',
            'payment_expires_at' => now()->addMinutes(15),
        ]);

        $transaction = Transaction::query()->create([
            'appointment_id' => $appointment->id,
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'amount' => 504440,
            'platform_fee_percentage' => 0,
            'platform_fee_amount' => 0,
            'payment_gateway_fee' => 4440,
            'expert_earning' => 500000,
            'currency' => 'IDR',
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => now()->addMinutes(15),
        ]);

        Http::fake([
            '*' => Http::response(['status_code' => '200', 'status_message' => 'Success, transaction is cancelled'], 200),
        ]);

        // 3. Request account deletion
        $response = $this->actingAs($user)->delete(route('user.profile.destroy'), [
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertGuest();

        // 4. Verify user was soft deleted and status is Inactive
        $this->assertSoftDeleted($user);
        $user->refresh();
        $this->assertSame(\App\Enums\UserStatus::Inactive, $user->status);

        // 5. Verify avatar file was deleted from disk and field is cleared
        $this->assertNull($user->avatar);
        Storage::disk('public')->assertMissing('avatars/test-avatar.png');

        // 6. Verify appointment and transaction were marked cancelled
        $appointment->refresh();
        $transaction->refresh();
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->status);
        $this->assertSame(PaymentStatus::Cancelled, $transaction->payment_status);
        $this->assertSame('Akun klien dihapus.', $appointment->cancellation_reason);
        $this->assertSame('Akun klien dihapus.', $transaction->metadata['cancellation_reason']);
    }
}
