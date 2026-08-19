<?php

namespace Tests\Feature\Booking;

use App\Actions\Bookings\CreateBookingAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\Category;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\PlatformFee;
use App\Models\Skill;
use App\Models\SubCategory;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AvailableSlotsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function booked_slots_are_returned_as_sold_out_instead_of_hidden(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 04:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'product-strategy',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Existing booking',
            'appointment_date' => '2026-06-01',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'payment_expires_at' => now()->addMinutes(15),
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $package->id,
            'days' => 7,
        ]));

        $response->assertOk();

        $slots = collect($response->json('slots'));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['dateIso'] === '2026-06-01' &&
            $slot['startTime'] === '10:00' &&
            $slot['isAvailable'] === false &&
            $slot['isSoldOut'] === true
        )));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['dateIso'] === '2026-06-01' &&
            $slot['startTime'] === '11:00' &&
            $slot['isAvailable'] === true &&
            $slot['isSoldOut'] === false
        )));
    }

    #[Test]
    public function pending_reschedule_requested_slots_are_returned_as_sold_out(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 03:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'reschedule-hold',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Existing booking',
            'appointment_date' => '2026-06-01',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Confirmed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        AppointmentRescheduleRequest::query()->create([
            'appointment_id' => $appointment->id,
            'requested_by_user_id' => $appointment->user_id,
            'requested_by_role' => 'user',
            'old_appointment_date' => '2026-06-01',
            'old_start_time' => '08:00',
            'old_end_time' => '09:00',
            'requested_appointment_date' => '2026-06-01',
            'requested_start_time' => '10:00',
            'requested_end_time' => '11:00',
            'reason' => 'Hold slot for two-way consent.',
            'status' => 'pending_expert',
            'waiting_on' => 'expert',
            'expires_at' => now()->addHours(2),
        ]);

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $package->id,
            'days' => 7,
        ]));

        $response->assertOk();

        $slots = collect($response->json('slots'));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['dateIso'] === '2026-06-01' &&
            $slot['startTime'] === '10:00' &&
            $slot['isAvailable'] === false &&
            $slot['isSoldOut'] === true
        )));
    }

    #[Test]
    public function slot_start_times_use_package_duration_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 03:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'growth-strategy',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $standardPackage = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $advancedPackage = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Advanced Consultation',
            'price' => 1000000,
            'is_active' => true,
        ]);

        $standardSlots = collect($this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $standardPackage->id,
            'days' => 7,
        ]))->json('slots'))
            ->where('dateIso', '2026-06-01')
            ->pluck('startTime')
            ->all();

        $advancedSlots = collect($this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $advancedPackage->id,
            'days' => 7,
        ]))->json('slots'))
            ->where('dateIso', '2026-06-01')
            ->pluck('startTime')
            ->all();

        $expectedSlots = ['08:00', '09:00', '10:00', '11:00'];

        $this->assertSame($expectedSlots, $standardSlots);
        $this->assertSame($expectedSlots, $advancedSlots);
    }

    #[Test]
    public function booking_duration_is_stored_from_package_duration_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 02:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'career-coach',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Advanced Consultation',
            'duration_minutes' => 60,
            'price' => 1000000,
            'is_active' => true,
        ]);

        $appointment = app(CreateBookingAction::class)->handle(
            user: User::factory()->create(),
            expert: $expert,
            data: [
                'consultation_package_id' => $package->id,
                'date' => '2026-06-01',
                'start_time' => '08:00',
                'description' => 'Career strategy consultation.',
            ],
        );

        $this->assertSame(60, $appointment->duration_minutes);
        $this->assertSame($package->name, $appointment->title);
        $this->assertSame('08:00', Carbon::parse($appointment->start_time)->format('H:i'));
        $this->assertSame('09:00', Carbon::parse($appointment->end_time)->format('H:i'));
    }

    #[Test]
    public function booking_rejects_unowned_skills_and_skill_package_subcategory_mismatches(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 07:00:00', 'Asia/Jakarta'));

        [$expert, $selectedSkill, $otherDomainPackage] = $this->createExpertSkillAndMismatchedPackage();
        $unownedSkill = Skill::factory()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        try {
            app(CreateBookingAction::class)->handle(
                user: User::factory()->create(),
                expert: $expert,
                data: [
                    'consultation_package_id' => $otherDomainPackage->id,
                    'skill_id' => $unownedSkill->id,
                    'date' => '2026-06-01',
                    'start_time' => '08:00',
                    'description' => 'Need help.',
                ],
            );

            $this->fail('Expected validation exception for an unowned skill.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('skill_id', $exception->errors());
        }

        try {
            app(CreateBookingAction::class)->handle(
                user: User::factory()->create(),
                expert: $expert,
                data: [
                    'consultation_package_id' => $otherDomainPackage->id,
                    'skill_id' => $selectedSkill->id,
                    'date' => '2026-06-01',
                    'start_time' => '08:00',
                    'description' => 'Need help.',
                ],
            );

            $this->fail('Expected validation exception for a mismatched package.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('consultation_package_id', $exception->errors());
        }

        $this->assertDatabaseMissing('appointments', [
            'expert_id' => $expert->id,
            'consultation_package_id' => $otherDomainPackage->id,
            'appointment_date' => '2026-06-01',
        ]);
    }

    #[Test]
    public function available_slots_reject_skill_package_subcategory_mismatches(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 07:00:00', 'Asia/Jakarta'));

        [$expert, $selectedSkill, $otherDomainPackage] = $this->createExpertSkillAndMismatchedPackage();

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $otherDomainPackage->id,
            'skill_id' => $selectedSkill->id,
            'days' => 7,
        ]));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('consultation_package_id');
    }

    #[Test]
    public function store_creates_pending_transaction_and_redirects_to_checkout(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 02:00:00', 'Asia/Jakarta'));

        PlatformFee::query()->create([
            'fee_type' => 'fixed',
            'fee_value' => 25000,
            'applies_to' => 'all',
            'is_active' => true,
            'effective_from' => now()->subDay(),
        ]);

        $expert = Expert::factory()->approved()->create([
            'slug' => 'leadership-coach',
        ]);

        $skill = Skill::factory()->create();
        $expert->skills()->attach($skill);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $skill->sub_category_id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this
            ->actingAs($user)
            ->post(route('experts.bookings.store', $expert), [
                'consultation_package_id' => $package->id,
                'skill_id' => $skill->id,
                'date' => '2026-06-01',
                'start_time' => '08:00',
                'description' => 'Need a leadership strategy session.',
            ]);

        $appointment = Appointment::query()->where('user_id', $user->id)->firstOrFail();

        $response->assertRedirect(route('bookings.checkout', $appointment, absolute: false));

        $transaction = Transaction::query()->where('appointment_id', $appointment->id)->firstOrFail();

        $this->assertSame('pending', $transaction->payment_status->value);
        $this->assertSame(529440.0, (float) $transaction->amount);
        $this->assertSame(25000.0, (float) $transaction->platform_fee_amount);
        $this->assertSame(4440.0, (float) $transaction->payment_gateway_fee);
        $this->assertSame(500000.0, (float) $transaction->expert_earning);
        $this->assertSame(4000.0, (float) $transaction->metadata['payment_gateway_fee_base']);
        $this->assertSame(440.0, (float) $transaction->metadata['payment_gateway_fee_vat']);
        $this->assertSame(11.0, (float) $transaction->metadata['payment_gateway_fee_vat_rate']);
        $this->assertNotNull($appointment->payment_expires_at);
        $this->assertNotNull($transaction->expires_at);
    }

    #[Test]
    public function percentage_platform_fee_is_stored_on_transaction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 02:00:00', 'Asia/Jakarta'));

        PlatformFee::query()->create([
            'fee_type' => 'percentage',
            'fee_value' => 5,
            'applies_to' => 'all',
            'is_active' => true,
            'effective_from' => now()->subDay(),
        ]);

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = app(CreateBookingAction::class)->handle(
            user: User::factory()->create(),
            expert: $expert,
            data: [
                'consultation_package_id' => $package->id,
                'date' => '2026-06-01',
                'start_time' => '08:00',
            ],
        );

        $transaction = Transaction::query()->where('appointment_id', $appointment->id)->firstOrFail();

        $this->assertSame(5.0, (float) $transaction->platform_fee_percentage);
        $this->assertSame(25000.0, (float) $transaction->platform_fee_amount);
        $this->assertSame(529440.0, (float) $transaction->amount);
    }

    #[Test]
    public function expired_pending_payment_slots_are_available_again(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 04:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'finance-coach',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Expired booking',
            'appointment_date' => '2026-06-01',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingPayment,
            'payment_expires_at' => now()->subMinute(),
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $package->id,
            'days' => 7,
        ]));

        $response->assertOk();

        $slots = collect($response->json('slots'));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['dateIso'] === '2026-06-01' &&
            $slot['startTime'] === '10:00' &&
            $slot['isAvailable'] === true &&
            $slot['isSoldOut'] === false
        )));
    }

    #[Test]
    public function direct_booking_for_past_time_today_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 10:30:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'past-time-coach',
        ]);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        try {
            app(CreateBookingAction::class)->handle(
                user: User::factory()->create(),
                expert: $expert,
                data: [
                    'consultation_package_id' => $package->id,
                    'date' => '2026-06-01',
                    'start_time' => '10:00',
                ],
            );

            $this->fail('Expected a validation exception for a past booking time.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('start_time', $exception->errors());
        }

        $this->assertDatabaseMissing('appointments', [
            'expert_id' => $expert->id,
            'consultation_package_id' => $package->id,
            'appointment_date' => '2026-06-01',
            'start_time' => '10:00',
        ]);
    }

    #[Test]
    public function available_slots_request_is_limited_to_thirty_days(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 09:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create([
            'slug' => 'thirty-day-window',
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $package->id,
            'days' => 31,
        ]));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('days');
    }

    #[Test]
    public function direct_booking_for_unapproved_expert_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 07:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->pending()->create([
            'slug' => 'pending-coach',
        ]);

        $skill = Skill::factory()->create();
        $expert->skills()->attach($skill);

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $skill->sub_category_id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole('user');

        $response = $this
            ->actingAs($user)
            ->post(route('experts.bookings.store', $expert), [
                'consultation_package_id' => $package->id,
                'skill_id' => $skill->id,
                'date' => '2026-06-01',
                'start_time' => '08:00',
                'description' => 'Test description',
            ]);

        $response->assertNotFound();
        $this->assertDatabaseMissing('appointments', [
            'expert_id' => $expert->id,
            'user_id' => $user->id,
        ]);
    }

    #[Test]
    public function slots_beginning_within_minimum_lead_time_are_not_offered(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 08:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '16:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $response = $this->getJson(route('experts.available-slots', [
            'expert' => $expert,
            'consultation_package_id' => $package->id,
            'days' => 7,
        ]));

        $response->assertOk();

        $todaySlots = collect($response->json('slots'))->where('dateIso', '2026-06-01');

        $this->assertFalse($todaySlots->contains(fn (array $slot): bool => $slot['startTime'] === '12:00'));
        $this->assertTrue($todaySlots->contains(fn (array $slot): bool => $slot['startTime'] === '13:00'));
    }

    #[Test]
    public function booking_within_minimum_lead_time_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 08:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '18:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        try {
            app(CreateBookingAction::class)->handle(
                user: User::factory()->create(),
                expert: $expert,
                data: [
                    'consultation_package_id' => $package->id,
                    'date' => '2026-06-01',
                    'start_time' => '12:00',
                    'description' => 'Too early.',
                ],
            );

            $this->fail('Expected a validation exception for a booking within the minimum lead time.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('start_time', $exception->errors());
        }
    }

    #[Test]
    public function booking_at_exactly_minimum_lead_time_is_allowed(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 08:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '18:00',
            'is_available' => true,
        ]);

        $package = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'price' => 500000,
            'is_active' => true,
        ]);

        $appointment = app(CreateBookingAction::class)->handle(
            user: User::factory()->create(),
            expert: $expert,
            data: [
                'consultation_package_id' => $package->id,
                'date' => '2026-06-01',
                'start_time' => '13:00',
                'description' => 'Exactly H-5.',
            ],
        );

        $this->assertSame('13:00', Carbon::parse($appointment->start_time)->format('H:i'));
    }

    /**
     * @return array{0: Expert, 1: Skill, 2: ConsultationPackage}
     */
    private function createExpertSkillAndMismatchedPackage(): array
    {
        $expert = Expert::factory()->approved()->create([
            'slug' => 'domain-mismatch',
        ]);

        $category = Category::factory()->create();
        $selectedSubCategory = SubCategory::factory()
            ->forCategory($category)
            ->create();
        $otherSubCategory = SubCategory::factory()
            ->forCategory($category)
            ->create();

        $selectedSkill = Skill::factory()->create([
            'sub_category_id' => $selectedSubCategory->id,
        ]);
        $otherSkill = Skill::factory()->create([
            'sub_category_id' => $otherSubCategory->id,
        ]);

        $expert->skills()->attach([$selectedSkill->id, $otherSkill->id]);

        $otherDomainPackage = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'subcategory_id' => $otherSubCategory->id,
            'name' => 'Other Domain Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
        ]);

        return [$expert, $selectedSkill, $otherDomainPackage];
    }
}
