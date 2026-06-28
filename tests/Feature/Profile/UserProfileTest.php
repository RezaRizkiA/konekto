<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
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
}
