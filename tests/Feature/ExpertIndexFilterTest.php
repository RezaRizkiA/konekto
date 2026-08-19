<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Experts\GetCatalogCategoriesAction;
use App\Actions\Experts\GetFilteredExpertsAction;
use App\Actions\Experts\ResolveExpertIndexFiltersAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\AvailabilityStatus;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

final class ExpertIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Skill $skill;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->active()->create([
            'name' => 'Business',
            'slug' => 'business',
        ]);
        $subCategory = SubCategory::factory()->active()->forCategory($this->category)->create([
            'name' => 'Coaching',
            'slug' => 'coaching',
        ]);
        $this->skill = Skill::factory()->active()->forSubCategory($subCategory)->create([
            'name' => 'Leadership',
            'slug' => 'leadership',
        ]);
    }

    public function test_min_rating_filter_only_returns_experts_at_or_above_four(): void
    {
        $included = $this->createExpert(['rating' => 4.2], 500000);
        $excluded = $this->createExpert(['rating' => 3.9], 500000);

        $ids = $this->expertIdsFor(['min_rating' => 4]);

        $this->assertContains($included->id, $ids);
        $this->assertNotContains($excluded->id, $ids);
    }

    public function test_price_preset_filters_by_lowest_active_package_price(): void
    {
        $under500k = $this->createExpert(['rating' => 4.5], 300000);
        $middle = $this->createExpert(['rating' => 4.5], 750000);
        $over1m = $this->createExpert(['rating' => 4.5], 1500000);
        $withoutActivePackage = $this->createExpert(['rating' => 4.5], null);

        $this->assertSame([$under500k->id], $this->expertIdsFor(['price' => 'under_500k']));
        $this->assertSame([$middle->id], $this->expertIdsFor(['price' => '500k_1m']));
        $this->assertSame([$over1m->id], $this->expertIdsFor(['price' => 'over_1m']));
        $this->assertNotContains($withoutActivePackage->id, $this->expertIdsFor(['price' => 'under_500k']));
    }

    public function test_available_today_filter_requires_a_remaining_unbooked_slot_today(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 1, 5, 5, 0, 0, config('app.timezone')));

        try {
            $available = $this->createExpert([
                'rating' => 4.5,
                'availability_status' => AvailabilityStatus::Available,
            ], 500000);
            $fullyBooked = $this->createExpert([
                'rating' => 4.5,
                'availability_status' => AvailabilityStatus::Available,
            ], 500000);
            $offline = $this->createExpert([
                'rating' => 4.5,
                'availability_status' => AvailabilityStatus::Offline,
            ], 500000);

            $this->createAvailability($available, '10:00', '12:00');
            $this->createAvailability($fullyBooked, '10:00', '11:00');
            $this->createAvailability($offline, '10:00', '12:00');
            $this->createAppointment($fullyBooked, '10:00', '11:00');

            $ids = $this->expertIdsFor(['available' => 'today']);

            $this->assertContains($available->id, $ids);
            $this->assertNotContains($fullyBooked->id, $ids);
            $this->assertNotContains($offline->id, $ids);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_available_today_filter_excludes_slots_within_minimum_lead_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 1, 5, 9, 0, 0, config('app.timezone')));

        try {
            $tooSoon = $this->createExpert([
                'rating' => 4.5,
                'availability_status' => AvailabilityStatus::Available,
            ], 500000);
            $bookable = $this->createExpert([
                'rating' => 4.5,
                'availability_status' => AvailabilityStatus::Available,
            ], 500000);

            $this->createAvailability($tooSoon, '10:00', '12:00');
            $this->createAvailability($bookable, '15:00', '17:00');

            $ids = $this->expertIdsFor(['available' => 'today']);

            $this->assertNotContains($tooSoon->id, $ids);
            $this->assertContains($bookable->id, $ids);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, int>
     */
    private function expertIdsFor(array $query): array
    {
        $request = Request::create('/experts', 'GET', $query);
        $catalog = app(GetCatalogCategoriesAction::class)->handle();
        $filters = app(ResolveExpertIndexFiltersAction::class)->handle($request);
        $experts = app(GetFilteredExpertsAction::class)->handle($catalog['categories'], $filters);

        return collect($experts)
            ->flatMap(fn (array $group): array => $group['experts'])
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createExpert(array $attributes, ?int $activePackagePrice): Expert
    {
        $expert = Expert::withoutSyncingToSearch(fn () => Expert::factory()
            ->approved()
            ->create($attributes));

        $expert->skills()->attach($this->skill);

        if ($activePackagePrice !== null) {
            ConsultationPackage::query()->create([
                'expert_id' => $expert->id,
                'key' => 'standard',
                'name' => 'Standard',
                'price' => $activePackagePrice,
                'is_active' => true,
            ]);
        }

        return $expert;
    }

    private function createAvailability(Expert $expert, string $startTime, string $endTime): void
    {
        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => Carbon::now(config('app.timezone'))->dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_available' => true,
        ]);
    }

    private function createAppointment(Expert $expert, string $startTime, string $endTime): void
    {
        $package = $expert->consultationPackages()->first();

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'skill_id' => $this->skill->id,
            'consultation_package_id' => $package?->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Booked session',
            'appointment_date' => Carbon::now(config('app.timezone'))->toDateString(),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Confirmed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);
    }
}
