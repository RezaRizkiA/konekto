<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Expert;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ExpertOnboardingPendingStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    #[DataProvider('statusCheckpointProvider')]
    public function test_expert_status_checkpoint_renders_non_approved_statuses(
        string $factoryState,
        string $expectedStatus,
    ): void {
        $expert = Expert::factory()->{$factoryState}()->create();
        $expert->user->assignRole('expert');

        $this->actingAs($expert->user)
            ->get(route('expert.onboarding.pending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Experts/Onboarding/Pending')
                ->where('name', $expert->user->name)
                ->where('email', $expert->user->email)
                ->where('status', $expectedStatus)
            );
    }

    public function test_approved_expert_cannot_access_status_checkpoint(): void
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');

        $this->actingAs($expert->user)
            ->get(route('expert.onboarding.pending'))
            ->assertRedirect(route('expert.dashboard'));
    }

    /**
     * @return array<string, array{factoryState: string, expectedStatus: string}>
     */
    public static function statusCheckpointProvider(): array
    {
        return [
            'pending' => [
                'factoryState' => 'pending',
                'expectedStatus' => 'pending',
            ],
            'rejected' => [
                'factoryState' => 'rejected',
                'expectedStatus' => 'rejected',
            ],
            'suspended' => [
                'factoryState' => 'suspended',
                'expectedStatus' => 'suspended',
            ],
        ];
    }
}
