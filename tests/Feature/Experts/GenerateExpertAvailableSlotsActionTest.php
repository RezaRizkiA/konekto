<?php

namespace Tests\Feature\Experts;

use App\Actions\Experts\GenerateExpertAvailableSlotsAction;
use App\Actions\Experts\GetExpertShowDataAction;
use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Models\Appointment;
use App\Models\ConsultationPackage;
use App\Models\Expert;
use App\Models\ExpertAvailability;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

final class GenerateExpertAvailableSlotsActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_includes_remaining_available_slots_today_for_profile_preview(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 02:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '05:00',
            'end_time' => '10:00',
            'is_available' => true,
        ]);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Booked slot',
            'appointment_date' => '2026-06-01',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Confirmed,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $slots = collect(app(GenerateExpertAvailableSlotsAction::class)->handle($expert, 7))
            ->where('dateIso', '2026-06-01')
            ->values();

        $this->assertFalse($slots->contains(fn (array $slot): bool => $slot['startTime'] === '05:00'));
        $this->assertFalse($slots->contains(fn (array $slot): bool => $slot['startTime'] === '06:00'));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['startTime'] === '07:00' &&
            $slot['isAvailable'] === true &&
            $slot['isSoldOut'] === false
        )));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['startTime'] === '08:00' &&
            $slot['isAvailable'] === false &&
            $slot['isSoldOut'] === true
        )));

        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['startTime'] === '09:00' &&
            $slot['isAvailable'] === true &&
            $slot['isSoldOut'] === false
        )));
    }

    public function test_it_keeps_the_next_available_day_when_today_has_no_slots(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-05 18:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 6,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'is_available' => true,
        ]);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $firstAvailableSlot = collect(app(GenerateExpertAvailableSlotsAction::class)->handle($expert, 7))
            ->firstWhere('isAvailable', true);

        $this->assertSame('2026-06-06', $firstAvailableSlot['dateIso']);
        $this->assertSame('09:00', $firstAvailableSlot['startTime']);
    }

    public function test_it_generates_package_specific_preview_slots_using_package_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 04:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        foreach ([1, 2] as $dayOfWeek) {
            ExpertAvailability::query()->create([
                'expert_id' => $expert->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'is_available' => true,
            ]);
        }

        $shortPackage = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Short Consultation',
            'duration_minutes' => 30,
            'price' => 250000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $longPackage = ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Long Consultation',
            'duration_minutes' => 60,
            'price' => 750000,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Partial slot conflict',
            'appointment_date' => '2026-06-01',
            'start_time' => '09:30',
            'end_time' => '10:00',
            'duration_minutes' => 30,
            'status' => AppointmentStatus::Confirmed,
            'price' => 250000,
            'currency' => 'IDR',
        ]);

        $shortNearestSlot = collect(app(GenerateExpertAvailableSlotsAction::class)->handle($expert, 7, $shortPackage))
            ->firstWhere('isAvailable', true);
        $longNearestSlot = collect(app(GenerateExpertAvailableSlotsAction::class)->handle($expert, 7, $longPackage))
            ->firstWhere('isAvailable', true);

        $this->assertSame('2026-06-01', $shortNearestSlot['dateIso']);
        $this->assertSame('09:00', $shortNearestSlot['startTime']);
        $this->assertSame(30, $shortNearestSlot['durationMinutes']);

        $this->assertSame('2026-06-02', $longNearestSlot['dateIso']);
        $this->assertSame('09:00', $longNearestSlot['startTime']);
        $this->assertSame(60, $longNearestSlot['durationMinutes']);
    }

    public function test_expert_show_payload_attaches_nearest_available_slot_to_each_package(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 04:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        foreach ([1, 2] as $dayOfWeek) {
            ExpertAvailability::query()->create([
                'expert_id' => $expert->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'is_available' => true,
            ]);
        }

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Short Consultation',
            'duration_minutes' => 30,
            'price' => 250000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Long Consultation',
            'duration_minutes' => 60,
            'price' => 750000,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Appointment::query()->create([
            'user_id' => User::factory()->create()->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Partial slot conflict',
            'appointment_date' => '2026-06-01',
            'start_time' => '09:30',
            'end_time' => '10:00',
            'duration_minutes' => 30,
            'status' => AppointmentStatus::Confirmed,
            'price' => 250000,
            'currency' => 'IDR',
        ]);

        $payload = app(GetExpertShowDataAction::class)->handle($expert);
        $packages = collect($payload['packages'])->keyBy('name');

        $this->assertSame('2026-06-01', $packages['Short Consultation']['nearestAvailableSlot']['dateIso']);
        $this->assertSame('09:00', $packages['Short Consultation']['nearestAvailableSlot']['startTime']);
        $this->assertSame(30, $packages['Short Consultation']['nearestAvailableSlot']['durationMinutes']);

        $this->assertSame('2026-06-02', $packages['Long Consultation']['nearestAvailableSlot']['dateIso']);
        $this->assertSame('09:00', $packages['Long Consultation']['nearestAvailableSlot']['startTime']);
        $this->assertSame(60, $packages['Long Consultation']['nearestAvailableSlot']['durationMinutes']);
    }

    public function test_it_hides_today_slots_that_start_within_minimum_lead_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01 08:00:00', 'Asia/Jakarta'));

        $expert = Expert::factory()->approved()->create();

        ExpertAvailability::query()->create([
            'expert_id' => $expert->id,
            'day_of_week' => 1,
            'start_time' => '07:00',
            'end_time' => '16:00',
            'is_available' => true,
        ]);

        ConsultationPackage::query()->create([
            'expert_id' => $expert->id,
            'name' => 'Standard Consultation',
            'duration_minutes' => 60,
            'price' => 500000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $slots = collect(app(GenerateExpertAvailableSlotsAction::class)->handle($expert, 1))
            ->where('dateIso', '2026-06-01')
            ->values();

        $this->assertFalse($slots->contains(fn (array $slot): bool => $slot['startTime'] === '12:00'));
        $this->assertTrue($slots->contains(fn (array $slot): bool => (
            $slot['startTime'] === '13:00' &&
            $slot['isAvailable'] === true
        )));
    }
}
