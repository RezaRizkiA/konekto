<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Actions\Auth\ResolveAuthRedirectPathAction;
use App\Enums\ExpertStatus;
use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ResolveAuthRedirectPathTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    #[Test]
    public function expert_without_completed_onboarding_is_sent_to_wizard_when_logging_in_from_homepage(): void
    {
        $user = User::factory()->create(['onboarding_completed' => false]);
        $user->assignRole('expert');
        Expert::factory()->for($user)->create(['status' => ExpertStatus::Pending]);

        $resolved = $this->actingAs($user)
            ->app
            ->make(ResolveAuthRedirectPathAction::class)
            ->handle('/', route('experts.index'));

        $this->assertSame(route('expert.onboarding'), $resolved);
    }

    #[Test]
    public function expert_with_completed_onboarding_and_pending_status_is_sent_to_pending_page(): void
    {
        $user = User::factory()->onboardingCompleted()->create();
        $user->assignRole('expert');
        Expert::factory()->for($user)->create(['status' => ExpertStatus::Pending]);

        $resolved = $this->actingAs($user)
            ->app
            ->make(ResolveAuthRedirectPathAction::class)
            ->handle('/', route('experts.index'));

        $this->assertSame(route('expert.onboarding.pending'), $resolved);
    }

    #[Test]
    public function approved_expert_is_sent_to_public_profile(): void
    {
        $user = User::factory()->onboardingCompleted()->create();
        $user->assignRole('expert');
        $expert = Expert::factory()->for($user)->create(['status' => ExpertStatus::Approved]);

        $resolved = $this->actingAs($user)
            ->app
            ->make(ResolveAuthRedirectPathAction::class)
            ->handle('/', route('experts.index'));

        $this->assertSame(route('experts.show', $expert->slug), $resolved);
    }
}
