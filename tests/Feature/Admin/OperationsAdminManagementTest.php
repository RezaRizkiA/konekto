<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\AdminUserAuditEvent;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class OperationsAdminManagementTest extends TestCase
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
    public function admin_can_list_operations_admins(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin', ['name' => 'Ops Admin One']);

        $response = $this->actingAs($admin)
            ->get(route('admin.operations-admins.index'))
            ->assertOk();

        $users = $response->original->getData()['page']['props']['users']['data'];
        $ids = array_column($users, 'id');

        $this->assertContains($opsAdmin->id, $ids);
        $this->assertNotContains($admin->id, $ids);
    }

    #[Test]
    public function admin_can_create_new_operations_admin_with_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)
            ->post(route('admin.operations-admins.store'), [
                'name' => 'New Operations Admin',
                'email' => 'newops@konekto.com',
                'password' => 'SecurePass123!',
                'permissions' => ['experts.view', 'experts.verify'],
            ])
            ->assertRedirect();

        $user = User::query()->where('email', 'newops@konekto.com')->firstOrFail();
        $this->assertTrue($user->hasRole('operations_admin'));
        $this->assertTrue($user->hasDirectPermission('experts.view'));
        $this->assertTrue($user->hasDirectPermission('experts.verify'));
        $this->assertFalse($user->hasDirectPermission('transactions.view'));

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'operations_admin_created',
        ]);
    }

    #[Test]
    public function new_operations_admin_must_have_allowed_permissions_only(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.operations-admins.store'), [
                'name' => 'Invalid Permissions Admin',
                'email' => 'invalidops@konekto.com',
                'password' => 'SecurePass123!',
                'permissions' => ['roles.view'], // roles.view is not delegable
            ])
            ->assertSessionHasErrors('permissions.0');
    }

    #[Test]
    public function admin_can_view_operations_admin_detail(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.operations-admins.show', $opsAdmin))
            ->assertOk();

        $props = $response->original->getData()['page']['props'];

        $this->assertSame($opsAdmin->id, $props['user']['id']);
        $this->assertArrayHasKey('permissions', $props);
        $this->assertArrayHasKey('auditEvents', $props);
    }

    #[Test]
    public function admin_cannot_view_non_operations_admin_detail(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');

        $this->actingAs($admin)
            ->get(route('admin.operations-admins.show', $user))
            ->assertForbidden();
    }

    #[Test]
    public function admin_cannot_self_target_operations_admin_management(): void
    {
        $admin = $this->userWithRole('admin');
        $admin->assignRole('operations_admin'); // Give it the role to trigger role check pass but fail self check

        $this->actingAs($admin)
            ->get(route('admin.operations-admins.show', $admin))
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_update_operations_admin_profile(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin', [
            'name' => 'Original Name',
            'phone' => '0812345678',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.operations-admins.update', $opsAdmin), [
                'name' => 'New Name',
                'phone' => '0898765432',
                'timezone' => 'Asia/Singapore',
                'locale' => 'en',
            ])
            ->assertRedirect();

        $opsAdmin->refresh();
        $this->assertSame('New Name', $opsAdmin->name);
        $this->assertSame('0898765432', $opsAdmin->phone);
        $this->assertSame('Asia/Singapore', $opsAdmin->timezone);
        $this->assertSame('en', $opsAdmin->locale);

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $opsAdmin->id,
            'action' => 'operations_admin_profile_updated',
        ]);
    }

    #[Test]
    public function admin_can_update_operations_admin_status(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin');

        $this->actingAs($admin)
            ->patch(route('admin.operations-admins.status.update', $opsAdmin), [
                'status' => UserStatus::Suspended->value,
                'reason' => 'Audit check.',
            ])
            ->assertRedirect();

        $opsAdmin->refresh();
        $this->assertTrue($opsAdmin->isSuspended());
        $this->assertSame('Audit check.', $opsAdmin->suspension_reason);

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $opsAdmin->id,
            'action' => 'operations_admin_status_updated',
            'reason' => 'Audit check.',
        ]);
    }

    #[Test]
    public function admin_can_update_operations_admin_permissions(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin');
        $opsAdmin->givePermissionTo('experts.view');

        $this->actingAs($admin)
            ->patch(route('admin.operations-admins.permissions.update', $opsAdmin), [
                'permissions' => ['experts.verify', 'appointments.view'],
            ])
            ->assertRedirect();

        $opsAdmin = $opsAdmin->fresh();
        $this->assertTrue($opsAdmin->hasDirectPermission('experts.verify'));
        $this->assertTrue($opsAdmin->hasDirectPermission('appointments.view'));
        $this->assertFalse($opsAdmin->hasDirectPermission('experts.view'));

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $opsAdmin->id,
            'action' => 'operations_admin_permissions_updated',
        ]);
    }

    #[Test]
    public function admin_can_soft_delete_and_restore_operations_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $opsAdmin = $this->userWithRole('operations_admin');

        $this->actingAs($admin)
            ->delete(route('admin.operations-admins.destroy', $opsAdmin))
            ->assertRedirect();

        $this->assertSoftDeleted($opsAdmin);

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $opsAdmin->id,
            'action' => 'operations_admin_soft_deleted',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.operations-admins.restore', $opsAdmin))
            ->assertRedirect();

        $this->assertFalse($opsAdmin->refresh()->trashed());

        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $opsAdmin->id,
            'action' => 'operations_admin_restored',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }
}
