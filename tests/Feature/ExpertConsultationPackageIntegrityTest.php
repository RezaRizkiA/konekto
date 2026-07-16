<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Bookings\CreateBookingAction;
use App\Enums\AppointmentStatus;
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

        // 1. Create a package with scope of work
        $response = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Premium Consultation',
                'subcategory_id' => $subCategory->id,
                'tier' => 'standard',
                'subtitle' => 'Detailed strategy planning',
                'description' => 'We will do a deep-dive analysis of your codebase.',
                'duration_minutes' => 90,
                'price' => 750000,
                'features' => ['Code Review', 'Architecture Blueprint'],
                'revisions_count' => 3,
                'deliverables' => ['PDF Report', 'Diagram Source File'],
                'follow_up_days' => 14,
                'is_popular' => true,
                'sort_order' => 1,
            ]);

        $response->assertRedirect(route('expert.packages.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultation_packages', [
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => 'Premium Consultation',
            'revisions_count' => 3,
            'follow_up_days' => 14,
        ]);

        $package = ConsultationPackage::where('expert_id', $expert->id)->where('tier', 'standard')->firstOrFail();
        $this->assertEquals(['Code Review', 'Architecture Blueprint'], $package->features);
        $this->assertEquals(['PDF Report', 'Diagram Source File'], $package->deliverables);

        // 2. Update the package with new scope of work details
        $updateResponse = $this->actingAs($expert->user)
            ->put(route('expert.packages.update', $package), [
                'name' => 'Premium Consultation V2',
                'subcategory_id' => $subCategory->id,
                'tier' => 'standard',
                'subtitle' => 'Even more detail',
                'description' => 'Updated package description.',
                'duration_minutes' => 90,
                'price' => 850000,
                'features' => ['Code Review', 'Architecture Blueprint', 'Deployment Guide'],
                'revisions_count' => 5,
                'deliverables' => ['PDF Report v2', 'Diagram Source File', 'Scripts'],
                'follow_up_days' => 30,
                'is_popular' => true,
                'sort_order' => 1,
            ]);

        $updateResponse->assertRedirect(route('expert.packages.index'));
        $updateResponse->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame('Premium Consultation V2', $package->name);
        $this->assertSame(850000.0, (float) $package->price);
        $this->assertSame(5, $package->revisions_count);
        $this->assertSame(30, $package->follow_up_days);
        $this->assertEquals(['PDF Report v2', 'Diagram Source File', 'Scripts'], $package->deliverables);
    }

    #[Test]
    public function package_create_and_update_require_a_selected_subcategory(): void
    {
        [$expert, $subCategory] = $this->createExpertWithSelectedSubCategory();
        $unselectedSubCategory = SubCategory::factory()
            ->forCategory(Category::factory()->create())
            ->create();

        $missingResponse = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Basic Review',
                'tier' => 'basic',
                'duration_minutes' => 30,
                'price' => 150000,
            ]);

        $missingResponse->assertSessionHasErrors('subcategory_id');
        $this->assertDatabaseMissing('consultation_packages', [
            'expert_id' => $expert->id,
            'name' => 'Basic Review',
        ]);

        $mismatchedResponse = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Mismatched Basic Review',
                'subcategory_id' => $unselectedSubCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 30,
                'price' => 150000,
            ]);

        $mismatchedResponse->assertSessionHasErrors('subcategory_id');
        $this->assertDatabaseMissing('consultation_packages', [
            'expert_id' => $expert->id,
            'name' => 'Mismatched Basic Review',
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $subCategory->id,
            'tier' => 'basic',
            'name' => 'Existing Basic Review',
            'duration_minutes' => 30,
            'price' => 150000,
            'is_active' => true,
        ]);

        $updateResponse = $this->actingAs($expert->user)
            ->put(route('expert.packages.update', $package), [
                'name' => 'Existing Basic Review Updated',
                'subcategory_id' => $unselectedSubCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 45,
                'price' => 175000,
            ]);

        $updateResponse->assertSessionHasErrors('subcategory_id');
        $this->assertSame($subCategory->id, $package->fresh()->subcategory_id);
    }

    #[Test]
    public function duplicate_tier_is_scoped_to_the_same_expert_and_subcategory(): void
    {
        [$expert, $firstSubCategory] = $this->createExpertWithSelectedSubCategory();
        $secondSubCategory = SubCategory::factory()
            ->forCategory($firstSubCategory->category)
            ->create();
        $secondSkill = Skill::factory()->create(['sub_category_id' => $secondSubCategory->id]);
        $expert->skills()->attach($secondSkill->id);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $firstSubCategory->id,
            'tier' => 'basic',
            'name' => 'First Domain Basic',
            'duration_minutes' => 30,
            'price' => 150000,
            'is_active' => true,
        ]);

        $sameDomainResponse = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Duplicate First Domain Basic',
                'subcategory_id' => $firstSubCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 30,
                'price' => 175000,
            ]);

        $sameDomainResponse->assertSessionHasErrors('tier');

        $differentDomainResponse = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Second Domain Basic',
                'subcategory_id' => $secondSubCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 30,
                'price' => 175000,
            ]);

        $differentDomainResponse
            ->assertRedirect(route('expert.packages.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultation_packages', [
            'expert_id' => $expert->id,
            'subcategory_id' => $secondSubCategory->id,
            'tier' => 'basic',
            'name' => 'Second Domain Basic',
        ]);
    }

    #[Test]
    public function creating_booking_creates_immutable_package_snapshot(): void
    {
        $expert = Expert::factory()->approved()->create();
        $subCategory = SubCategory::factory()->create();
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);
        $expert->skills()->attach($skill);

        $user = User::factory()->create();
        $user->assignRole('user');

        // Create package
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $subCategory->id,
            'tier' => 'advanced',
            'name' => 'Advanced Consultation',
            'duration_minutes' => 60,
            'price' => 1000000,
            'features' => ['1-on-1 Session', 'Document Review'],
            'revisions_count' => 2,
            'deliverables' => ['Action Plan'],
            'follow_up_days' => 7,
            'is_active' => true,
        ]);

        // Create availability for booking
        $availabilityDate = now()->addDays(2);
        $expert->availabilities()->create([
            'day_of_week' => $availabilityDate->dayOfWeek,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'is_available' => true,
        ]);

        // Use action to book
        $action = app(CreateBookingAction::class);
        $appointment = $action->handle($user, $expert, [
            'consultation_package_id' => $package->id,
            'skill_id' => $skill->id,
            'date' => $availabilityDate->toDateString(),
            'start_time' => '13:00',
            'description' => 'Need help with systems architecture.',
        ]);

        // Verify package snapshot
        $this->assertNotNull($appointment->package_snapshot);
        $this->assertSame('Advanced Consultation', $appointment->package_snapshot['name']);
        $this->assertSame('advanced', $appointment->package_snapshot['tier']);
        $this->assertSame(1000000.0, (float) $appointment->package_snapshot['price']);
        $this->assertSame(2, $appointment->package_snapshot['revisions_count']);
        $this->assertSame(7, $appointment->package_snapshot['follow_up_days']);
        $this->assertEquals(['Action Plan'], $appointment->package_snapshot['deliverables']);
        $this->assertEquals(['1-on-1 Session', 'Document Review'], $appointment->package_snapshot['features']);
    }

    #[Test]
    public function soft_deleted_packages_do_not_cause_integrity_issues_and_allow_tier_recreation(): void
    {
        [$expert, $subCategory] = $this->createExpertWithSelectedSubCategory();

        // 1. Create a basic package
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $subCategory->id,
            'tier' => 'basic',
            'name' => 'Basic Q&A',
            'duration_minutes' => 30,
            'price' => 150000,
            'is_active' => true,
        ]);

        // 2. Attempt to create another active basic package should fail due to uniqueness validation
        $response = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'Another Basic package',
                'subcategory_id' => $subCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 30,
                'price' => 200000,
            ]);
        $response->assertSessionHasErrors('tier');

        // 3. Soft delete the original package
        $deleteResponse = $this->actingAs($expert->user)
            ->delete(route('expert.packages.destroy', $package));
        $deleteResponse->assertRedirect(route('expert.packages.index'));

        $this->assertSoftDeleted('consultation_packages', [
            'id' => $package->id,
        ]);

        // 4. Now we should be able to create a new package with 'basic' tier without any errors
        $response2 = $this->actingAs($expert->user)
            ->post(route('expert.packages.store'), [
                'name' => 'New Basic Q&A',
                'subcategory_id' => $subCategory->id,
                'tier' => 'basic',
                'duration_minutes' => 45,
                'price' => 250000,
            ]);
        $response2->assertRedirect(route('expert.packages.index'));
        $response2->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultation_packages', [
            'expert_id' => $expert->id,
            'subcategory_id' => $subCategory->id,
            'tier' => 'basic',
            'name' => 'New Basic Q&A',
            'deleted_at' => null,
        ]);
    }

    #[Test]
    public function booking_details_api_resource_uses_snapshot_data_as_primary_and_falls_back_to_relation(): void
    {
        $expert = Expert::factory()->approved()->create();
        $user = User::factory()->create();

        // Package
        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'tier' => 'standard',
            'name' => 'Standard Strategy Session',
            'duration_minutes' => 60,
            'price' => 400000,
            'features' => ['Features list'],
            'revisions_count' => 1,
            'deliverables' => ['Strategic Doc'],
            'follow_up_days' => 3,
            'is_active' => true,
        ]);

        // Appointment with snapshot
        $appointmentWithSnapshot = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'package_snapshot' => [
                'id' => $package->id,
                'name' => 'Strategic Session (Original Snapshot)',
                'tier' => 'standard',
                'price' => 400000,
                'duration_minutes' => 60,
                'features' => ['Original Feature'],
                'revisions_count' => 4,
                'deliverables' => ['Original Doc'],
                'follow_up_days' => 5,
            ],
            'type' => 'consultation',
            'title' => 'Standard Strategy Session',
            'appointment_date' => now()->addDays(1)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 400000,
            'currency' => 'IDR',
        ]);

        // Appointment without snapshot (representing legacy data)
        $appointmentLegacy = Appointment::query()->create([
            'user_id' => $user->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'package_snapshot' => null,
            'type' => 'consultation',
            'title' => 'Legacy Session',
            'appointment_date' => now()->addDays(2)->toDateString(),
            'start_time' => '11:00',
            'end_time' => '12:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 400000,
            'currency' => 'IDR',
        ]);

        // 1. Assert resource serialization with snapshot
        $resourceWithSnapshot = (new BookingShowResource($appointmentWithSnapshot))->resolve();
        $this->assertSame('Strategic Session (Original Snapshot)', $resourceWithSnapshot['title']);
        $this->assertSame('Strategic Session (Original Snapshot)', $resourceWithSnapshot['packageName']);
        $this->assertSame('Strategic Session (Original Snapshot)', $resourceWithSnapshot['package']['name']);
        $this->assertSame(4, $resourceWithSnapshot['package']['revisionsCount']);
        $this->assertEquals(['Original Doc'], $resourceWithSnapshot['package']['deliverables']);
        $this->assertSame(5, $resourceWithSnapshot['package']['followUpDays']);

        // 2. Assert resource serialization fallback to relation (legacy data)
        $resourceLegacy = (new BookingShowResource($appointmentLegacy))->resolve();
        $this->assertSame('Standard Strategy Session', $resourceLegacy['title']);
        $this->assertSame('Standard Strategy Session', $resourceLegacy['packageName']);
        $this->assertSame('Standard Strategy Session', $resourceLegacy['package']['name']);
        $this->assertSame(1, $resourceLegacy['package']['revisionsCount']);
        $this->assertEquals(['Strategic Doc'], $resourceLegacy['package']['deliverables']);
        $this->assertSame(3, $resourceLegacy['package']['followUpDays']);

        // 3. Soft delete the package
        $package->delete();

        // 4. Appointment with snapshot still loads snapshot perfectly after soft delete
        $resourceWithSnapshotAfterDelete = (new BookingShowResource($appointmentWithSnapshot))->resolve();
        $this->assertSame('Strategic Session (Original Snapshot)', $resourceWithSnapshotAfterDelete['title']);

        // 5. Legacy appointment still loads soft-deleted package details thanks to withTrashed() fallback relation
        $resourceLegacyAfterDelete = (new BookingShowResource($appointmentLegacy->refresh()))->resolve();
        $this->assertSame('Standard Strategy Session', $resourceLegacyAfterDelete['title']);
    }

    /**
     * @return array{0: Expert, 1: SubCategory}
     */
    private function createExpertWithSelectedSubCategory(): array
    {
        $expert = Expert::factory()->approved()->create();
        $expert->user->assignRole('expert');

        $category = Category::factory()->create();
        $subCategory = SubCategory::factory()
            ->forCategory($category)
            ->create();
        $skill = Skill::factory()->create(['sub_category_id' => $subCategory->id]);

        $expert->skills()->attach($skill->id);

        return [$expert, $subCategory];
    }
}
