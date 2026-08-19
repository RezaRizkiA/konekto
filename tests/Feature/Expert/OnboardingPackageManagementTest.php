<?php

declare(strict_types=1);

namespace Tests\Feature\Expert;

use App\Enums\ExpertStatus;
use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class OnboardingPackageManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function expert_during_onboarding_can_store_package_via_api(): void
    {
        [$expert, $subCategory, $user] = $this->createExpertAtPackagesStep();

        $response = $this->actingAs($user)
            ->post(route('expert.onboarding.packages.store'), [
                'name' => 'Paket Onboarding',
                'subcategory_id' => $subCategory->id,
                'description' => '<p>Deep-dive session untuk diskusi mendalam.</p>',
                'duration_minutes' => 90,
                'price' => 500000,
                'pre_consultation_questions' => ['Pertanyaan 1'],
                'sort_order' => 0,
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $package = ConsultationPackage::query()
            ->where('expert_id', $expert->id)
            ->first();

        $this->assertNotNull($package);
        $this->assertSame('Paket Onboarding', $package->name);
        $this->assertSame($subCategory->id, $package->subcategory_id);
    }

    #[Test]
    public function expert_during_onboarding_can_update_package_via_api(): void
    {
        [$expert, $subCategory, $user] = $this->createExpertAtPackagesStep();

        $package = $expert->consultationPackages()->create([
            'subcategory_id' => $subCategory->id,
            'name' => 'Paket Awal',
            'description' => 'Deskripsi awal paket layanan.',
            'duration_minutes' => 60,
            'price' => 400000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->put(route('expert.onboarding.packages.update', $package), [
                'name' => 'Paket Revisi',
                'subcategory_id' => $subCategory->id,
                'description' => 'Deskripsi revisi paket layanan yang diperbarui.',
                'duration_minutes' => 120,
                'price' => 700000,
            ]);

        $response->assertSessionHasNoErrors();

        $package->refresh();

        $this->assertSame('Paket Revisi', $package->name);
        $this->assertSame(120, $package->duration_minutes);
        $this->assertSame(700000, (int) $package->price);
    }

    #[Test]
    public function expert_during_onboarding_cannot_manage_package_of_another_expert(): void
    {
        [, , $user] = $this->createExpertAtPackagesStep();

        $otherExpert = Expert::factory()->approved()->create();
        $otherSubCategory = SubCategory::factory()->create();
        $package = $otherExpert->consultationPackages()->create([
            'subcategory_id' => $otherSubCategory->id,
            'name' => 'Paket Lain',
            'description' => 'Deskripsi paket milik expert lain.',
            'duration_minutes' => 60,
            'price' => 300000,
        ]);

        $this->actingAs($user)
            ->delete(route('expert.onboarding.packages.destroy', $package))
            ->assertForbidden();

        $this->assertDatabaseHas('consultation_packages', ['id' => $package->id]);
    }

    #[Test]
    public function expert_during_onboarding_can_delete_package_via_api(): void
    {
        [$expert, $subCategory, $user] = $this->createExpertAtPackagesStep();

        $package = $expert->consultationPackages()->create([
            'subcategory_id' => $subCategory->id,
            'name' => 'Paket Harus Dihapus',
            'description' => 'Deskripsi paket yang akan dihapus.',
            'duration_minutes' => 60,
            'price' => 250000,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('expert.onboarding.packages.destroy', $package))
            ->assertRedirect();

        $this->assertSoftDeleted('consultation_packages', ['id' => $package->id]);
    }

    #[Test]
    public function expert_during_onboarding_gets_custom_validation_messages(): void
    {
        [, , $user] = $this->createExpertAtPackagesStep();

        $this->actingAs($user)
            ->post(route('expert.onboarding.packages.store'), [
                'description' => '<p>short</p>',
                'duration_minutes' => 5,
                'price' => -1,
            ])
            ->assertSessionHasErrors(['name', 'description', 'duration_minutes', 'price']);

        $errors = session('errors');

        $this->assertSame(['Nama paket wajib diisi.'], $errors->get('name'));
        $this->assertSame(['Deskripsi paket minimal 10 karakter.'], $errors->get('description'));
        $this->assertSame(['Durasi sesi minimal 15 menit.'], $errors->get('duration_minutes'));
        $this->assertSame(['Harga paket minimal Rp10.000.'], $errors->get('price'));
    }

    /**
     * Create an expert whose active onboarding step is "packages":
     * profile filled, has a skill, has availability, but no package yet.
     *
     * @return array{0: Expert, 1: SubCategory, 2: User}
     */
    private function createExpertAtPackagesStep(): array
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => ExpertStatus::Pending,
            'profession' => 'Senior Consultant',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced consultant with a structured approach to helping clients.',
        ]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);

        $expert->availabilities()->create([
            'day_of_week' => now()->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        return [$expert, $subCategory, $user];
    }
}