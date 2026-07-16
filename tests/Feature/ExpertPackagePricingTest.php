<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertPackagePricingTest extends TestCase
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
    public function admin_expert_pages_use_active_package_price_summary(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $expert = Expert::factory()->approved()->create();

        $this->createPackage($expert, 'standard', 350000, true);
        $this->createPackage($expert, 'advanced', 500000, true);
        $this->createPackage($expert, 'inactive', 100000, false);

        $this->actingAs($admin)
            ->get(route('admin.experts.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('experts.data.0.starting_package_price', 350000)
                ->where('experts.data.0.active_package_count', 2)
            );

        $this->actingAs($admin)
            ->get(route('admin.experts.show', $expert))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('expert.starting_package_price', 350000)
                ->where('expert.active_package_count', 2)
                ->has('expert.packages', 2)
            );
    }

    #[Test]
    public function updating_expert_skills_does_not_require_a_separate_rate(): void
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');
        $subCategory = SubCategory::factory()->create();
        $skills = Skill::factory()->count(2)->create([
            'sub_category_id' => $subCategory->id,
        ]);

        $this->actingAs($expert->user)
            ->put(route('expert.skills.update'), [
                'skill_ids' => $skills->modelKeys(),
            ])
            ->assertRedirect(route('expert.skills.index'))
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            $skills->modelKeys(),
            $expert->skills()->pluck('skills.id')->all(),
        );
    }

    #[Test]
    public function expert_can_manage_packages_and_perform_bulk_actions(): void
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');

        $package1 = $this->createPackage($expert, 'basic', 150000, false);
        $package2 = $this->createPackage($expert, 'standard', 300000, false);
        $package3 = $this->createPackage($expert, 'advanced', 500000, true);

        // 1. Check index page
        $this->actingAs($expert->user)
            ->get(route('expert.packages.index'))
            ->assertOk();

        // 2. Toggle active status
        $this->actingAs($expert->user)
            ->patch(route('expert.packages.toggle-active', $package1))
            ->assertRedirect(route('expert.packages.index'));
        $this->assertTrue((bool) $package1->fresh()->is_active);

        // 3. Bulk deactivate status
        $this->actingAs($expert->user)
            ->post(route('expert.packages.bulk'), [
                'ids' => [$package1->id, $package3->id],
                'action' => 'deactivate',
            ])
            ->assertRedirect(route('expert.packages.index'))
            ->assertSessionHas('success');
        
        $this->assertFalse((bool) $package1->fresh()->is_active);
        $this->assertFalse((bool) $package3->fresh()->is_active);

        // 4. Bulk activate status
        $this->actingAs($expert->user)
            ->post(route('expert.packages.bulk'), [
                'ids' => [$package1->id, $package2->id],
                'action' => 'activate',
            ])
            ->assertRedirect(route('expert.packages.index'));

        $this->assertTrue((bool) $package1->fresh()->is_active);
        $this->assertTrue((bool) $package2->fresh()->is_active);

        // 5. Bulk delete
        $this->actingAs($expert->user)
            ->post(route('expert.packages.bulk'), [
                'ids' => [$package1->id, $package2->id],
                'action' => 'delete',
            ])
            ->assertRedirect(route('expert.packages.index'));

        $this->assertNull(ConsultationPackage::find($package1->id));
        $this->assertNull(ConsultationPackage::find($package2->id));
        $this->assertNotNull(ConsultationPackage::find($package3->id));
    }

    private function createPackage(
        Expert $expert,
        string $key,
        int $price,
        bool $isActive,
    ): ConsultationPackage {
        return ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => $key === 'inactive' ? 'basic' : $key,
            'name' => ucfirst($key).' Consultation',
            'duration_minutes' => 60,
            'price' => $price,
            'features' => [],
            'is_active' => $isActive,
        ]);
    }
}
