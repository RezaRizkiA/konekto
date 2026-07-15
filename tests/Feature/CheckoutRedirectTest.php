<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\PackageClickLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class CheckoutRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    public function test_checkout_redirect_logs_click_and_redirects_to_expert_profile(): void
    {
        $expertUser = User::factory()->create();
        $expertUser->assignRole('expert');

        $expert = Expert::factory()->approved()->create([
            'user_id' => $expertUser->id,
            'slug' => 'john-doe-expert',
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => 'Premium Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'features' => [],
            'is_active' => true,
        ]);

        $response = $this->get(route('packages.checkout', ['package' => $package->id]));

        $response->assertRedirect(route('experts.show', ['expert' => $expert->slug]) . '?package=' . $package->id);

        $this->assertDatabaseHas('package_click_logs', [
            'consultation_package_id' => $package->id,
        ]);
    }
}
