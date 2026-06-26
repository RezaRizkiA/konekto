<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ExpertStatus;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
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
        Config::set('scout.driver', 'null');
    }

    public function test_professional_credential_document_is_required_to_submit_onboarding(): void
    {
        [$user] = $this->createReadyExpert();

        $this->actingAs($user)
            ->post(route('expert.onboarding.submit'), [
                'education' => 'Bachelor of Computer Science',
                'certifications' => ['AWS Certified Solutions Architect'],
                'languages' => ['English', 'Indonesian'],
            ])
            ->assertSessionHasErrors('professional_credential_document');
    }

    public function test_submit_onboarding_stores_review_details_and_credential_document(): void
    {
        Storage::fake('public');

        [$user, $expert] = $this->createReadyExpert();

        $this->actingAs($user)
            ->post(route('expert.onboarding.submit'), [
                'education' => 'Bachelor of Computer Science',
                'certifications' => ['AWS Certified Solutions Architect'],
                'languages' => ['English', 'Indonesian'],
                'professional_credential_document' => UploadedFile::fake()
                    ->create('credential.pdf', 256, 'application/pdf'),
            ])
            ->assertRedirect(route('expert.onboarding.pending'));

        $expert->refresh();

        $this->assertTrue($user->fresh()->onboarding_completed);
        $this->assertSame(ExpertStatus::Pending, $expert->status);
        $this->assertSame('Bachelor of Computer Science', $expert->education);
        $this->assertSame(['AWS Certified Solutions Architect'], $expert->certifications);
        $this->assertSame(['English', 'Indonesian'], $expert->languages);
        $this->assertNotNull($expert->verification_doc);
        Storage::disk('public')->assertExists($expert->verification_doc);
    }

    /**
     * @return array{0: User, 1: Expert}
     */
    private function createReadyExpert(): array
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

        $skill = Skill::factory()->create();
        $expert->skills()->attach($skill->id);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_available' => true,
        ]);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'key' => 'standard',
            'name' => 'Standard Strategy',
            'subtitle' => 'Untuk masalah sedang / butuh analisis',
            'difficulty_level' => 'standard',
            'price' => 250000,
            'features' => [],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        return [$user, $expert];
    }
}
