<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Bookings\CreateBookingAction;
use App\Enums\ExpertStatus;
use App\Http\Resources\Booking\BookingShowResource;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\ConsultationPackage;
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

final class ExpertConsultationPackageIntegrityTest extends TestCase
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
    public function expert_can_manage_consultation_packages_with_scope_of_work(): void
    {
        [$expert, $subCategory] = $this->createExpertWithSelectedSubCategory();

        // 1. Create a package
        $response = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Premium Consultation',
                'subcategory_id' => $subCategory->id,
                'description' => '<p>We will do a deep-dive analysis of your codebase.</p>',
                'duration_minutes' => 90,
                'price' => 750000,
                'pre_consultation_questions' => ['Question 1', 'Question 2'],
                'sort_order' => 1,
            ]);

        $response->assertRedirect(route('expert.packages.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultation_packages', [
            'expert_id' => $expert->id,
            'name' => 'Premium Consultation',
            'duration_minutes' => 90,
            'price' => 750000,
        ]);

        $package = ConsultationPackage::where('expert_id', $expert->id)->firstOrFail();
        $this->assertEquals(['Question 1', 'Question 2'], $package->pre_consultation_questions);

        // 2. Update the package
        $updateResponse = $this->actingAs($expert->user)
            ->put(route('expert.packages.update', $package), [
                'name' => 'Updated Premium Consultation',
                'subcategory_id' => $subCategory->id,
                'description' => '<p>Updated description content.</p>',
                'duration_minutes' => 60,
                'price' => 850000,
                'pre_consultation_questions' => ['Updated Question'],
                'sort_order' => 2,
            ]);

        $updateResponse->assertRedirect(route('expert.packages.index'));
        $updateResponse->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertEquals('Updated Premium Consultation', $package->name);
        $this->assertEquals(60, $package->duration_minutes);
        $this->assertEquals(850000, $package->price);
        $this->assertEquals(['Updated Question'], $package->pre_consultation_questions);
    }

    #[Test]
    public function expert_cannot_create_package_with_unselected_subcategory(): void
    {
        [$expert, $subCategory] = $this->createExpertWithSelectedSubCategory();
        $unselectedSubCategory = SubCategory::factory()->create();

        $response = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Invalid Package',
                'subcategory_id' => $unselectedSubCategory->id,
                'description' => 'Service description text.',
                'duration_minutes' => 60,
                'price' => 500000,
            ]);

        $response->assertSessionHasErrors('subcategory_id');
    }

    #[Test]
    public function creating_booking_creates_immutable_package_snapshot(): void
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->update(['onboarding_completed' => true]);
        $subCategory = SubCategory::factory()->create();
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill);

        $user = User::factory()->create();
        $user->assignRole('user');

        // Create package
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $subCategory->id,
            'name' => 'Advanced Consultation',
            'description' => '<p>1-on-1 Session with document review</p>',
            'duration_minutes' => 60,
            'price' => 1000000,
            'is_active' => true,
        ]);

        // Create availability for booking
        $availabilityDate = now()->addDays(2);
        $expert->availabilities()->create([
            'day_of_week' => $availabilityDate->dayOfWeek,
            'start_time' => '13:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        $action = app(CreateBookingAction::class);
        $appointment = $action->handle($user, $expert, [
            'expert_id' => $expert->id,
            'skill_id' => $skill->id,
            'consultation_package_id' => $package->id,
            'date' => $availabilityDate->format('Y-m-d'),
            'start_time' => '14:00',
            'description' => 'Need advice on cloud setup',
        ]);

        // Mutate original package
        $package->update([
            'name' => 'Renamed Package',
            'price' => 2000000,
            'duration_minutes' => 120,
        ]);

        // Assert snapshot retained original data
        $appointment->refresh();
        $this->assertEquals('Advanced Consultation', $appointment->package_snapshot['name']);
        $this->assertEquals(1000000, $appointment->package_snapshot['price']);
        $this->assertEquals(60, $appointment->package_snapshot['duration_minutes']);

        // Check resource representation
        $resourceData = (new BookingShowResource($appointment))->resolve();
        $this->assertEquals('Advanced Consultation', $resourceData['package']['name']);
        $this->assertEquals(1000000, $resourceData['package']['price']);
        $this->assertEquals(60, $resourceData['package']['durationMinutes']);
    }

    private function createExpertWithSelectedSubCategory(): array
    {
        $user = User::factory()->create(['onboarding_completed' => true]);
        $user->assignRole('expert');

        $expert = Expert::factory()->create([
            'user_id' => $user->id,
            'status' => ExpertStatus::Approved,
        ]);

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()->create(['category_id' => $category->id]);
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);

        $expert->skills()->attach($skill->id);

        return [$expert, $subCategory];
    }
}
