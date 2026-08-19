<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ExpertOnboardingNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_expert_at_step_3_cannot_navigate_backward_to_step_2_or_step_1(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'profession' => 'Senior Consultant',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced consultant with a structured approach to helping clients understand problems and decide practical next steps.',
        ]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);

        // Active step is now Step 3 (availability) because expert has profile and skills, but 0 availabilities
        // Attempt backward navigation to Step 2 (skills)
        $responseStep2 = $this->actingAs($user)->get(route('expert.onboarding.skills'));
        $responseStep2->assertRedirect(route('expert.onboarding.availability'));

        // Attempt backward navigation to Step 1 (profile)
        $responseStep1 = $this->actingAs($user)->get(route('expert.onboarding.profile'));
        $responseStep1->assertRedirect(route('expert.onboarding.availability'));
    }

    public function test_expert_at_step_4_cannot_navigate_backward_to_step_2(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'profession' => 'Senior Consultant',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced consultant with a structured approach to helping clients understand problems and decide practical next steps.',
        ]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);

        // Add availability slot so step 3 is done
        $expert->availabilities()->create([
            'day_of_week' => 1,
            'is_available' => true,
            'time_slots' => [['start_time' => '09:00', 'end_time' => '17:00']],
        ]);

        // Active step is now Step 4 (packages)
        // Attempt backward navigation to Step 2 (skills)
        $response = $this->actingAs($user)->get(route('expert.onboarding.skills'));
        $response->assertRedirect(route('expert.onboarding.packages'));
    }

    public function test_unverified_expert_cannot_access_onboarding_steps_and_is_redirected_to_verify_email(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => null,
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('expert.onboarding'))
            ->assertRedirect(route('expert.onboarding.verify_email'));

        $this->actingAs($user)
            ->get(route('expert.onboarding.profile'))
            ->assertRedirect(route('expert.onboarding.verify_email'));

        $this->actingAs($user)
            ->get(route('expert.onboarding.pending'))
            ->assertRedirect(route('expert.onboarding.verify_email'));

        $this->actingAs($user)
            ->get(route('expert.onboarding.verify_email'))
            ->assertOk();
    }

    public function test_verified_expert_on_verify_email_route_is_redirected_to_onboarding(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('expert.onboarding.verify_email'))
            ->assertRedirect(route('expert.onboarding'));
    }

    public function test_expert_with_incomplete_onboarding_cannot_access_pending_route(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        Expert::factory()->create([
            'user_id' => $user->id,
            'profession' => null,
        ]);

        $this->actingAs($user)
            ->get(route('expert.onboarding.pending'))
            ->assertRedirect(route('expert.onboarding.profile'));
    }
}
