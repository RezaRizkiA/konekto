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
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ExpertOnboardingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function expert_cannot_continue_without_any_available_day(): void
    {
        [$user, $expert] = $this->createExpertAtSkillsStep();

        foreach (range(0, 6) as $day) {
            $payload[] = [
                'day_of_week'  => $day,
                'is_available' => false,
                'start_time'   => null,
                'end_time'     => null,
            ];
        }

        $response = $this->actingAs($user)
            ->put(route('expert.onboarding.availability.save'), [
                'availability' => $payload,
            ]);

        $response->assertSessionHasErrors('availability');
        $this->assertSame(0, $expert->availabilities()->count());
    }

    #[Test]
    public function expert_can_submit_availability_with_at_least_one_available_day(): void
    {
        [$user, $expert] = $this->createExpertAtSkillsStep();

        $payload = [];
        foreach (range(0, 6) as $day) {
            $payload[] = [
                'day_of_week'  => $day,
                'is_available' => $day === 1,
                'start_time'   => $day === 1 ? '09:00' : null,
                'end_time'     => $day === 1 ? '17:00' : null,
            ];
        }

        $response = $this->actingAs($user)
            ->put(route('expert.onboarding.availability.save'), [
                'availability' => $payload,
            ]);

        $response->assertRedirect(route('expert.onboarding.packages'));
        $response->assertSessionHasNoErrors();
        $this->assertSame(1, $expert->availabilities()->where('is_available', true)->count());
    }

    #[Test]
    public function end_time_must_be_after_start_time_for_available_days(): void
    {
        [$user] = $this->createExpertAtSkillsStep();

        $payload = [];
        foreach (range(0, 6) as $day) {
            $payload[] = [
                'day_of_week'  => $day,
                'is_available' => $day === 1,
                'start_time'   => $day === 1 ? '17:00' : null,
                'end_time'     => $day === 1 ? '09:00' : null,
            ];
        }

        $response = $this->actingAs($user)
            ->put(route('expert.onboarding.availability.save'), [
                'availability' => $payload,
            ]);

        $response->assertSessionHasErrors('availability.*.end_time');
    }

    /**
     * @return array{0: User, 1: Expert}
     */
    private function createExpertAtSkillsStep(): array
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'profession' => 'Senior Product Consultant',
            'linkedin_url' => 'https://linkedin.com/in/expert',
            'years_of_experience' => 8,
            'bio' => 'I help product teams validate strategy, improve discovery, and build better operating rhythms across complex organizations.',
            'status' => ExpertStatus::Pending,
        ]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()
            ->forCategory($category)
            ->create();
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);

        return [$user, $expert];
    }
}