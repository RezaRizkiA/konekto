<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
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

final class ExpertSkillsTest extends TestCase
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
    public function an_authenticated_approved_expert_can_view_their_skills_management_page(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);

        $expert->skills()->attach($skill->id);

        $response = $this->actingAs($user)
            ->get(route('expert.skills.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Experts/Skills/Index')
            ->has('categories')
            ->has('selected_skill_ids', 1)
            ->where('selected_skill_ids.0', $skill->id)
        );
    }

    #[Test]
    public function an_expert_can_update_their_skills(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skills = Skill::factory()->count(3)->create(['sub_category_id' => $subCategory->id]);

        $response = $this->actingAs($user)
            ->put(route('expert.skills.update'), [
                'skill_ids' => [$skills[0]->id, $skills[1]->id],
            ]);

        $response->assertRedirect(route('expert.skills.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('expert_skills', [
            'expert_id' => $expert->id,
            'skill_id'  => $skills[0]->id,
        ]);

        $this->assertDatabaseHas('expert_skills', [
            'expert_id' => $expert->id,
            'skill_id'  => $skills[1]->id,
        ]);

        $this->assertDatabaseMissing('expert_skills', [
            'expert_id' => $expert->id,
            'skill_id'  => $skills[2]->id,
        ]);
    }

    #[Test]
    public function an_expert_cannot_update_skills_across_multiple_service_families(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now(), 'onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->approved()->create(['user_id' => $user->id]);

        $counselingFamily = Category::factory()->create(['name' => 'Konseling & Terapi']);
        $advisoryFamily = Category::factory()->create(['name' => 'Konsultasi Ahli / Advisory']);
        $counselingDomain = SubCategory::factory()->create(['category_id' => $counselingFamily->id]);
        $advisoryDomain = SubCategory::factory()->create(['category_id' => $advisoryFamily->id]);
        $currentSkill = Skill::factory()->create(['sub_category_id' => $counselingDomain->id]);
        $crossFamilySkill = Skill::factory()->create(['sub_category_id' => $advisoryDomain->id]);

        $expert->skills()->attach($currentSkill->id);

        $response = $this->actingAs($user)
            ->put(route('expert.skills.update'), [
                'skill_ids' => [$currentSkill->id, $crossFamilySkill->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('skill_ids');

        $this->assertDatabaseHas('expert_skills', [
            'expert_id' => $expert->id,
            'skill_id' => $currentSkill->id,
        ]);
        $this->assertDatabaseMissing('expert_skills', [
            'expert_id' => $expert->id,
            'skill_id' => $crossFamilySkill->id,
        ]);
    }

    #[Test]
    public function guests_cannot_access_expert_skills_management(): void
    {
        $response = $this->get(route('expert.skills.index'));
        $response->assertRedirect(route('login'));

        $response2 = $this->put(route('expert.skills.update'), [
            'skill_ids' => [1],
        ]);
        $response2->assertRedirect(route('login'));
    }
}
