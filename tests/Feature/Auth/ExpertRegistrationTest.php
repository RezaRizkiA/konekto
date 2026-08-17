<?php

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\Expert;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ExpertRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Setup test dependencies before each test
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    #[Test]
    public function expert_can_register_step1(): void
    {
        Notification::fake();

        $response = $this->post('/auth/register/expert', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('expert.onboarding.verify_email'));
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'name' => 'John Doe',
        ]);

        // Verify expert role assigned
        $user = User::where('email', 'john@example.com')->first();
        $this->assertTrue($user->hasRole('expert'));
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    #[Test]
    public function expert_is_sent_to_onboarding_after_verifying_email(): void
    {
        $user = User::factory()->unverified()->create([
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('expert.onboarding'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    #[Test]
    public function expert_cannot_register_with_invalid_email(): void
    {
        $response = $this->post('/auth/register/expert', [
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function expert_cannot_register_with_existing_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->post('/auth/register/expert', [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
    }

    #[Test]
    public function honeypot_field_rejects_bots(): void
    {
        $response = $this->post('/auth/register/expert', [
            'name' => 'Bot User',
            'email' => 'bot@example.com',
            'password' => 'SecurePass123!',
            'website' => 'http://spam-site.com', // Honeypot filled!
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors();
        $response->assertSessionHas('errors');
    }

    #[Test]
    public function expert_can_submit_onboarding_step2(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(), // Already verified
        ]);

        $user->assignRole('expert');

        // Create expert profile (pending)
        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        // Create skills
        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skills = Skill::factory()->count(3)->create(['sub_category_id' => $subCategory->id]);

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession' => 'Senior Developer at Google',
            'linkedin_url' => 'https://linkedin.com/in/johndoe',
            'bio' => 'I am an experienced developer with 10 years of experience building scalable applications and leading teams.',
            'years_of_experience' => 10,
            'skill_ids' => $skills->pluck('id')->toArray(),
            'terms' => true,
        ]);

        $response->assertRedirect();
    }

    #[Test]
    public function expert_cannot_submit_with_invalid_skill_ids(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');
        Expert::factory()->pending()->create([
            'user_id' => $user->id,
            'profession' => 'Senior Engineer',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced software developer specializing in backend engineering and system architecture.',
        ]);

        $response = $this->actingAs($user)->put(route('expert.onboarding.skills.save'), [
            'skill_ids' => [999999], // Invalid ID
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('skill_ids.0');
    }

    #[Test]
    public function expert_can_save_onboarding_skills_across_multiple_service_families(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'onboarding_completed' => false,
        ]);
        $user->assignRole('expert');
        $expert = Expert::factory()->pending()->create([
            'user_id' => $user->id,
            'profession' => 'Senior Consultant',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced consultant with a structured approach to helping clients understand problems and decide practical next steps.',
        ]);

        $counselingFamily = Category::factory()->create(['name' => 'Konseling & Terapi']);
        $advisoryFamily = Category::factory()->create(['name' => 'Konsultasi Ahli / Advisory']);
        $counselingDomain = SubCategory::factory()->create(['category_id' => $counselingFamily->id]);
        $advisoryDomain = SubCategory::factory()->create(['category_id' => $advisoryFamily->id]);
        $counselingSkill = Skill::factory()->create(['sub_category_id' => $counselingDomain->id]);
        $advisorySkill = Skill::factory()->create(['sub_category_id' => $advisoryDomain->id]);

        $response = $this->actingAs($user)->put(route('expert.onboarding.skills.save'), [
            'skill_ids' => [$counselingSkill->id, $advisorySkill->id],
        ]);

        $response->assertRedirect(route('expert.onboarding.availability'));
        $response->assertSessionHasNoErrors();
        $this->assertSame(2, $expert->skills()->count());
    }

    #[Test]
    public function expert_cannot_submit_without_required_documents(): void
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
            'profession' => 'Senior Engineer',
            'linkedin_url' => 'https://linkedin.com/in/test',
            'years_of_experience' => 5,
            'bio' => 'Experienced software developer specializing in backend engineering and system architecture.',
        ]);
        $subCategory = \App\Models\SubCategory::factory()->create();
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->update(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill->id);
        $expert->availabilities()->create([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_available' => true,
        ]);
        $expert->consultationPackages()->create([
            'subcategory_id' => $subCategory->id,
            'name' => 'Basic Consultation',
            'description' => 'Basic consultation package',
            'duration_minutes' => 60,
            'price' => 100000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('expert.onboarding.submit'), [
            'certifications' => [],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('professional_credential_document');
    }

    #[Test]
    public function expert_cannot_submit_with_invalid_linkedin_url(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        Expert::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession' => 'Senior Developer',
            'linkedin_url' => 'https://facebook.com/johndoe', // Not LinkedIn!
            'bio' => 'I am an experienced developer with 10 years of experience building scalable applications.',
            'years_of_experience' => 10,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('linkedin_url');
    }

    #[Test]
    public function expert_can_submit_profile_with_empty_or_whitespace_portfolio_url(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        $expert = Expert::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession' => 'Senior Developer',
            'linkedin_url' => 'https://linkedin.com/in/johndoe',
            'portfolio_url' => '   ',
            'bio' => 'I am an experienced developer with 10 years of experience building scalable applications.',
            'years_of_experience' => 10,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertNull($expert->fresh()->portfolio_url);
    }

    #[Test]
    public function expert_cannot_submit_profile_with_invalid_or_unsafe_portfolio_url(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        Expert::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession' => 'Senior Developer',
            'linkedin_url' => 'https://linkedin.com/in/johndoe',
            'portfolio_url' => 'javascript:alert(1)',
            'bio' => 'I am an experienced developer with 10 years of experience building scalable applications.',
            'years_of_experience' => 10,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('portfolio_url');
    }

    #[Test]
    public function expert_can_submit_profile_with_richtext_bio_and_preserve_safe_html(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        $expert = Expert::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        $richtextBio = '<p>I am a <strong>Senior Product Designer</strong> with over 10 years of experience.</p><ul><li>Design Systems</li><li>User Research</li></ul>';

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession'          => 'Senior Product Designer',
            'linkedin_url'        => 'https://linkedin.com/in/johndoe',
            'portfolio_url'       => 'https://johndoe.design',
            'bio'                 => $richtextBio,
            'years_of_experience' => 10,
        ]);

        $response->assertRedirect(route('expert.onboarding.skills'));
        $expert->refresh();
        $this->assertEquals($richtextBio, $expert->bio);
    }

    #[Test]
    public function expert_cannot_bypass_bio_length_validation_with_html_tags(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('expert');
        Expert::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

        // HTML string is >50 chars total, but text content is only 15 chars ('Short bio text')
        $shortTextHtml = '<p><strong>Short bio text</strong></p><script>alert("xss")</script>';

        $response = $this->actingAs($user)->put(route('expert.onboarding.profile.save'), [
            'profession'          => 'Senior Product Designer',
            'linkedin_url'        => 'https://linkedin.com/in/johndoe',
            'bio'                 => $shortTextHtml,
            'years_of_experience' => 10,
        ]);

        $response->assertSessionHasErrors('bio');
    }
}
