<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\AdminUserAuditEvent;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class AdminIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        Cache::flush();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->assignRole('user');
    }

    public function test_unauthorized_user_cannot_access_integrations_page(): void
    {
        $this->actingAs($this->unauthorizedUser)
            ->get(route('admin.settings.integrations.index'))
            ->assertStatus(403);
    }

    public function test_admin_can_access_integrations_page_and_receives_masked_values(): void
    {
        SystemSetting::setOption('midtrans_server_key', 'SB-Mid-server-12345', true);
        SystemSetting::setOption('midtrans_active', '1', false);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.settings.integrations.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Settings/Integrations')
            ->has('settings', fn ($json) => $json
                ->where('midtrans_active', true)
                ->where('midtrans_server_key', 'SB-M••••••••2345') // Masked (first 4 + middle + last 4)
                ->where('midtrans_client_key', '')
                ->where('google_calendar_active', false)
                ->etc()
            )
        );
    }

    public function test_admin_can_update_settings_and_triggers_audit_log(): void
    {
        SystemSetting::setOption('midtrans_server_key', 'SB-Mid-server-old', true);
        SystemSetting::setOption('midtrans_mode', 'sandbox', false);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.settings.integrations.update'), [
                'midtrans_active' => true,
                'midtrans_mode' => 'production',
                'midtrans_server_key' => 'SB-M••••••••-old', // Masked, shouldn't change
                'midtrans_client_key' => 'SB-Mid-client-new', // Plain, should change
                'midtrans_merchant_id' => '',
                'google_calendar_active' => false,
                'google_client_id' => '',
                'google_client_secret' => '',
                'google_redirect_uri' => '',
            ]);

        $response->assertRedirect();
        
        // Assert server key is not updated because masked was sent
        $this->assertSame('SB-Mid-server-old', SystemSetting::getOption('midtrans_server_key'));
        
        // Assert client key is updated because new plain was sent
        $this->assertSame('SB-Mid-client-new', SystemSetting::getOption('midtrans_client_key'));
        
        // Assert active status and mode are updated
        $this->assertSame('1', SystemSetting::where('key', 'midtrans_active')->first()?->value);
        $this->assertSame('production', SystemSetting::getOption('midtrans_mode'));

        // Assert audit log was created
        $auditEvent = AdminUserAuditEvent::where('actor_id', $this->admin->id)->first();
        $this->assertNotNull($auditEvent);
        $this->assertSame('update_integrations', $auditEvent->action);
    }

    public function test_test_connection_for_midtrans_handles_success_correctly(): void
    {
        // Fake success response (404 represents key is valid but connection-check transaction not found)
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([], 404),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.settings.integrations.test'), [
                'type' => 'midtrans',
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => 'SB-Mid-server-12345',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Koneksi ke Midtrans berhasil terhubung.'
            ]);
    }

    public function test_test_connection_for_midtrans_handles_unauthorized_correctly(): void
    {
        // Fake unauthorized response
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*' => Http::response([], 401),
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.settings.integrations.test'), [
                'type' => 'midtrans',
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => 'SB-Mid-server-invalid',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => false,
                'message' => 'Gagal menghubungkan ke Midtrans. Silakan periksa Server Key Anda.'
            ]);
    }
}
