<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExpertStatus;
use App\Models\Category;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertOnboardingSubmitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('public');
    }

    public function test_submitting_onboarding_requires_all_prerequisites(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'profession' => null,
            'bio' => null,
        ]);

        $payload = [
            'education' => 'Bachelor of Computer Science',
            'certifications' => ['Certified IT Professional'],
            'languages' => ['Indonesian', 'English'],
            'professional_credential_document' => UploadedFile::fake()->create('certificate.pdf', 500, 'application/pdf'),
        ];

        // Step 1: Profile incomplete -> redirects to profile step
        $this->actingAs($user)
            ->post(route('expert.onboarding.submit'), $payload)
            ->assertRedirect(route('expert.onboarding.profile'));

        // Complete profile
        $expert->update([
            'profession' => 'Senior Consultant',
            'years_of_experience' => 10,
            'linkedin_url' => 'https://linkedin.com/in/johndoe',
            'bio' => 'Experienced consultant with over 10 years in HR.',
        ]);

        // Step 2: Skills missing -> redirects to skills step
        $this->actingAs($user->fresh())
            ->post(route('expert.onboarding.submit'), $payload)
            ->assertRedirect(route('expert.onboarding.skills'));

        // Add skills
        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);

        // Step 3: Availability missing -> redirects to availability step
        $this->actingAs($user->fresh())
            ->post(route('expert.onboarding.submit'), $payload)
            ->assertRedirect(route('expert.onboarding.availability'));

        // Add availability
        $expert->availabilities()->create([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_available' => true,
        ]);

        // Step 4: Packages missing -> redirects to packages step
        $this->actingAs($user->fresh())
            ->post(route('expert.onboarding.submit'), $payload)
            ->assertRedirect(route('expert.onboarding.packages'));

        $this->assertFalse($user->fresh()->onboarding_completed);
        $this->assertSame(ExpertStatus::Pending, $expert->fresh()->status);
    }

    public function test_approved_expert_cannot_access_onboarding_routes(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');
        Expert::factory()->approved()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('expert.onboarding.profile'))
            ->assertRedirect(route('expert.dashboard'));

        $this->actingAs($user)
            ->get(route('expert.onboarding.packages'))
            ->assertRedirect(route('expert.dashboard'));

        $this->actingAs($user)
            ->get(route('expert.onboarding.skills'))
            ->assertRedirect(route('expert.dashboard'));
    }
}
