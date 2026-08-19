<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Enums\ExpertStatus;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expert>
 */
class ExpertFactory extends Factory
{
    protected $model = Expert::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->onboardingCompleted(),
            'slug' => $this->faker->slug,

            'profession' => $this->faker->jobTitle,
            'linkedin_url' => $this->faker->url,
            'portfolio_url' => $this->faker->url,
            'bio' => null,
            'years_of_experience' => $this->faker->numberBetween(1, 30),
            'verification_doc' => null,
            'education' => [
                [
                    'institution' => 'Universitas Indonesia',
                    'degree' => 'Sarjana Psikologi (S.Psi)',
                    'start_year' => '2016',
                    'end_year' => '2020',
                ],
            ],
            'certifications' => ['Certified Professional Coach (CPC)'],
            'work_experiences' => [
                [
                    'job_title' => 'Senior Consultant',
                    'company_name' => 'Konekto Professional Group',
                    'start_year' => '2020',
                    'end_year' => 'Present',
                    'summary' => 'Memberikan konsultasi profesional.',
                ],
            ],
            'languages' => ['Indonesia', 'English'],

            'availability_status' => AvailabilityStatus::Available,
            'rating' => 0,
            'total_appointments' => 0,
            'total_reviews' => 0,
            'status' => ExpertStatus::Pending,
            'is_trusted' => false,

        ];
    }

    /**
     * Indicate that the expert is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExpertStatus::Approved,
            'is_trusted' => true,
            'approved_at' => now(),
        ]);
    }

    /**
     * Indicate that the expert is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExpertStatus::Pending,
            'is_trusted' => false,
        ]);
    }

    /**
     * Indicate that the expert is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExpertStatus::Rejected,
            'is_trusted' => false,
        ]);
    }

    /**
     * Indicate that the expert is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ExpertStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => 'Violation of terms',
        ]);
    }

    /**
     * Indicate that the expert is verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_trusted' => true,
            'approved_at' => now(),
        ]);
    }
}
