<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\ExpertStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\AdminUserAuditEvent;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use Closure;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AdminRoleManagementTest extends TestCase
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
    public function role_permission_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(1, Role::query()->where('name', 'admin')->count());
        $this->assertSame(1, Role::query()->where('name', 'operations_admin')->count());
        $this->assertSame(1, Permission::query()->where('name', 'reports.view')->count());
        $this->assertTrue(Role::query()->where('name', 'admin')->firstOrFail()->hasPermissionTo('roles.update'));
    }

    #[Test]
    public function admin_can_access_main_admin_modules(): void
    {
        $this->createPendingPaymentAppointment();

        $admin = $this->userWithRole('admin');

        $routes = [
            'admin.users.index',
            'admin.operations-admins.index',
            'admin.skills.index',
            'admin.appointments.index',
            'admin.transactions.index',
            'admin.reports.consultations.index',
            'admin.roles.index',
            'admin.settings.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    #[Test]
    public function operations_admin_can_access_allowed_shared_admin_modules(): void
    {
        $this->createPendingPaymentAppointment();

        $operationsAdmin = $this->userWithRole('operations_admin');

        $routes = [
            'admin.dashboard',
            'admin.experts.index',
            'admin.appointments.index',
            'admin.transactions.index',
            'admin.reports.consultations.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($operationsAdmin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    #[Test]
    public function operations_admin_cannot_access_modules_without_permissions(): void
    {
        $operationsAdmin = $this->userWithRole('operations_admin');

        $routes = [
            'admin.users.index',
            'admin.operations-admins.index',
            'admin.skills.index',
            'admin.roles.index',
            'admin.settings.index',
            'admin.help-chatbot.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($operationsAdmin)
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    #[Test]
    public function operations_admin_access_is_controlled_by_permissions(): void
    {
        $operationsAdmin = $this->userWithRole('operations_admin');

        $this->actingAs($operationsAdmin)
            ->get(route('admin.appointments.index'))
            ->assertOk();

        Role::query()
            ->where('name', 'operations_admin')
            ->firstOrFail()
            ->revokePermissionTo('appointments.view');

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($operationsAdmin)
            ->get(route('admin.appointments.index'))
            ->assertForbidden();
    }

    #[Test]
    public function regular_user_cannot_access_admin_modules(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)
            ->get(route('admin.appointments.index'))
            ->assertForbidden();
    }

    #[Test]
    public function operations_admin_can_verify_but_not_suspend_or_reactivate_experts_by_default(): void
    {
        Notification::fake();

        $operationsAdmin = $this->userWithRole('operations_admin');
        $pendingApproval = Expert::factory()->pending()->create();
        $pendingRejection = Expert::factory()->pending()->create();
        $approved = Expert::factory()->approved()->create();
        $suspended = Expert::factory()->suspended()->create();

        $this->actingAs($operationsAdmin)
            ->post(route('admin.experts.approve', $pendingApproval))
            ->assertRedirect();

        $this->assertSame(ExpertStatus::Approved, $pendingApproval->refresh()->status);

        $this->actingAs($operationsAdmin)
            ->post(route('admin.experts.reject', $pendingRejection), [
                'reason' => 'Credential mismatch.',
            ])
            ->assertRedirect();

        $this->assertSame(ExpertStatus::Rejected, $pendingRejection->refresh()->status);

        $this->actingAs($operationsAdmin)
            ->post(route('admin.experts.suspend', $approved), [
                'reason' => 'Needs admin review.',
            ])
            ->assertForbidden();

        $this->actingAs($operationsAdmin)
            ->post(route('admin.experts.reactivate', $suspended))
            ->assertForbidden();
    }

    #[Test]
    public function admin_can_update_operations_admin_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'operations_admin'), [
                'permissions' => [
                    'experts.view',
                    'reports.view',
                    'reports.print',
                ],
            ])
            ->assertRedirect();

        $role = Role::query()->where('name', 'operations_admin')->firstOrFail();

        $this->assertTrue($role->hasPermissionTo('reports.print'));
        $this->assertFalse($role->hasPermissionTo('transactions.view'));
    }

    #[Test]
    public function admin_can_update_expert_role_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'expert'), [
                'permissions' => [
                    'experts.view',
                    'experts.update',
                    'appointments.view',
                    'appointments.update',
                    'payouts.view',
                    'reports.view',
                ],
            ])
            ->assertRedirect();

        $role = Role::query()->where('name', 'expert')->firstOrFail();

        $this->assertTrue($role->hasPermissionTo('reports.view'));
        $this->assertTrue($role->hasPermissionTo('appointments.update'));
    }

    #[Test]
    public function admin_cannot_modify_admin_role_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'admin'), [
                'permissions' => ['users.view'],
            ])
            ->assertForbidden();
    }

    #[Test]
    public function admin_cannot_modify_excluded_role_permissions(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'client_owner'), [
                'permissions' => ['users.view'],
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'employee'), [
                'permissions' => ['users.view'],
            ])
            ->assertNotFound();
    }

    #[Test]
    public function role_access_index_shows_all_manageable_roles(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.roles.index'))
            ->assertOk();

        $roles = $response->original->getData()['page']['props']['roles'];
        $roleNames = array_column($roles, 'name');

        $this->assertContains('admin', $roleNames);
        $this->assertContains('user', $roleNames);
        $this->assertContains('expert', $roleNames);
        $this->assertContains('operations_admin', $roleNames);
        $this->assertNotContains('client_owner', $roleNames);
        $this->assertNotContains('employee', $roleNames);
    }

    #[Test]
    public function role_access_index_accepts_role_query_parameter(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.roles.index', ['role' => 'expert']))
            ->assertOk();

        $selectedRole = $response->original->getData()['page']['props']['selectedRole'];

        $this->assertSame('expert', $selectedRole['name']);
    }

    #[Test]
    public function admin_can_manage_b2c_user_status(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');

        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $user), [
                'status' => UserStatus::Suspended->value,
                'reason' => 'Chargeback risk review.',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertTrue($user->isSuspended());
        $this->assertNotNull($user->suspended_at);
        $this->assertSame('Chargeback risk review.', $user->suspension_reason);
        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'status_updated',
            'reason' => 'Chargeback risk review.',
        ]);
    }

    #[Test]
    public function b2c_user_status_reason_is_required_for_blocking_statuses(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');

        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $user), [
                'status' => UserStatus::Banned->value,
            ])
            ->assertSessionHasErrors('reason');
    }

    #[Test]
    public function active_status_clears_lifecycle_reason_fields(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $user->forceFill([
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => 'Old reason.',
        ])->save();

        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $user), [
                'status' => UserStatus::Active->value,
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertTrue($user->isActive());
        $this->assertNull($user->inactive_at);
        $this->assertNull($user->suspended_at);
        $this->assertNull($user->suspension_reason);
        $this->assertNull($user->banned_at);
        $this->assertNull($user->banned_reason);
    }

    #[Test]
    public function admin_can_soft_delete_b2c_users(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect();

        $this->assertSoftDeleted($user);
        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'soft_deleted',
        ]);
    }

    #[Test]
    public function admin_can_restore_soft_deleted_b2c_users(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $user->delete();

        $this->actingAs($admin)
            ->patch(route('admin.users.restore', $user))
            ->assertRedirect();

        $this->assertFalse($user->refresh()->trashed());
        $this->assertDatabaseHas('admin_user_audit_events', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'restored',
        ]);
    }

    #[Test]
    public function admin_users_index_supports_b2c_filters_and_deleted_scope(): void
    {
        $admin = $this->userWithRole('admin');
        $active = $this->userWithRole('user', [
            'name' => 'Active Customer',
            'email_verified_at' => now(),
            'status' => UserStatus::Active,
            'created_at' => now()->subDays(2),
        ]);
        $suspended = $this->userWithRole('user', [
            'name' => 'Suspended Customer',
            'email_verified_at' => null,
            'status' => UserStatus::Suspended,
            'created_at' => now(),
        ]);
        $deleted = $this->userWithRole('user', [
            'name' => 'Deleted Customer',
            'status' => UserStatus::Inactive,
            'created_at' => now(),
        ]);
        $deleted->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'status' => UserStatus::Suspended->value,
                'email_verified' => 'unverified',
                'deleted' => 'without',
                'registered_from' => now()->subDay()->toDateString(),
            ]))
            ->assertOk();

        $rows = $response->original->getData()['page']['props']['users']['data'];

        $this->assertCount(1, $rows);
        $this->assertSame($suspended->id, $rows[0]['id']);

        $deletedResponse = $this->actingAs($admin)
            ->get(route('admin.users.index', ['deleted' => 'only']))
            ->assertOk();

        $deletedRows = $deletedResponse->original->getData()['page']['props']['users']['data'];

        $this->assertSame($deleted->id, $deletedRows[0]['id']);
        $this->assertNotSame($active->id, $deletedRows[0]['id']);
    }

    #[Test]
    public function admin_can_view_b2c_user_detail_and_update_limited_profile(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user', [
            'name' => 'Original Name',
            'phone' => '0811111111',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
        ]);

        $response = $this->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', $this->inertiaAssetVersion())
            ->actingAs($admin)
            ->get(route('admin.users.show', $user))
            ->assertOk();

        $props = $response->json('props');

        $this->assertSame($user->id, $props['user']['id']);
        $this->assertArrayHasKey('recentAppointments', $props);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => 'Updated Name',
                'phone' => '0822222222',
                'timezone' => 'Asia/Makassar',
                'locale' => 'en',
            ])
            ->assertRedirect();

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('0822222222', $user->phone);
        $this->assertSame('Asia/Makassar', $user->timezone);
        $this->assertSame('en', $user->locale);
        $this->assertSame(1, AdminUserAuditEvent::query()->where('action', 'profile_updated')->where('target_user_id', $user->id)->count());
    }

    #[Test]
    public function admin_user_management_actions_only_target_b2c_users(): void
    {
        $admin = $this->userWithRole('admin');
        $operationsAdmin = $this->userWithRole('operations_admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $operationsAdmin), [
                'status' => UserStatus::Suspended->value,
                'reason' => 'Should not work.',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();
    }

    #[Test]
    public function admin_role_bypasses_granular_permission_middleware_as_superadmin(): void
    {
        $admin = $this->userWithRole('admin');

        Role::query()
            ->where('name', 'admin')
            ->firstOrFail()
            ->revokePermissionTo([
                'roles.view',
                'roles.update',
                'settings.view',
            ]);

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)
            ->get(route('admin.roles.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.help-chatbot.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.roles.update', 'operations_admin'), [
                'permissions' => [
                    'experts.view',
                    'reports.view',
                ],
            ])
            ->assertRedirect();
    }

    #[Test]
    public function admin_routes_do_not_use_closure_actions(): void
    {
        $adminRoutes = collect(Route::getRoutes())
            ->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'admin.'));

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $this->assertNotInstanceOf(Closure::class, $route->getAction('uses'), (string) $route->getName());
        }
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

    private function createPendingPaymentAppointment(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $expert = Expert::factory()->approved()->create();

        $appointment = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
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
            'payment_status' => PaymentStatus::Pending,
            'expires_at' => now()->addMinutes(15),
        ]);
    }

    private function inertiaAssetVersion(): string
    {
        $manifest = public_path('build/manifest.json');

        return file_exists($manifest) ? hash_file('xxh128', $manifest) : '';
    }
}
