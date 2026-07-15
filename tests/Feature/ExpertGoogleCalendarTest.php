<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\User;
use App\Models\UserOAuthCredential;
use App\Services\GoogleCalendarService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class ExpertGoogleCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->seed(RolePermissionSeeder::class);
        Config::set('scout.driver', 'null');
        Config::set('services.google.client_id', 'google-client-id');
        Config::set('services.google.client_secret', 'google-client-secret');
    }

    public function test_sync_appointment_creates_google_calendar_event(): void
    {
        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response([
                'id' => 'google-event-id-123',
            ], 200),
        ]);

        $expertUser = User::factory()->create(['calendar_connected' => true]);
        $expertUser->assignRole('expert');
        $expert = Expert::factory()->approved()->create(['user_id' => $expertUser->id]);

        UserOAuthCredential::query()->create([
            'user_id' => $expertUser->id,
            'provider_name' => 'google',
            'access_token' => 'valid-access-token',
            'expires_at' => now()->addHour(),
        ]);

        $clientUser = User::factory()->create();
        $clientUser->assignRole('user');

        $appointment = Appointment::query()->create([
            'user_id' => $clientUser->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Tanya Ahli Sesi 1',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $service = new GoogleCalendarService();
        $result = $service->syncAppointment($appointment);

        $this->assertTrue($result);
        $this->assertEquals('google-event-id-123', $appointment->fresh()->google_calendar_event_id);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer valid-access-token')
                && str_contains($request['summary'], 'Tanya Ahli Sesi 1');
        });
    }

    public function test_sync_refreshes_expired_access_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'new-refreshed-access-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response([
                'id' => 'google-event-id-456',
            ], 200),
        ]);

        $expertUser = User::factory()->create(['calendar_connected' => true]);
        $expertUser->assignRole('expert');
        $expert = Expert::factory()->approved()->create(['user_id' => $expertUser->id]);

        $credential = UserOAuthCredential::query()->create([
            'user_id' => $expertUser->id,
            'provider_name' => 'google',
            'access_token' => 'expired-access-token',
            'refresh_token' => 'valid-refresh-token',
            'expires_at' => now()->subMinutes(5),
        ]);

        $clientUser = User::factory()->create();
        $clientUser->assignRole('user');

        $appointment = Appointment::query()->create([
            'user_id' => $clientUser->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Tanya Ahli Sesi 2',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '12:00',
            'end_time' => '13:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::PendingExpert,
            'price' => 500000,
            'currency' => 'IDR',
        ]);

        $service = new GoogleCalendarService();
        $result = $service->syncAppointment($appointment);

        $this->assertTrue($result);
        $this->assertEquals('google-event-id-456', $appointment->fresh()->google_calendar_event_id);
        $this->assertEquals('new-refreshed-access-token', $credential->fresh()->access_token);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://oauth2.googleapis.com/token'
                && $request['refresh_token'] === 'valid-refresh-token';
        });

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events'
                && $request->hasHeader('Authorization', 'Bearer new-refreshed-access-token');
        });
    }

    public function test_delete_event_removes_from_google_calendar(): void
    {
        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/google-event-id-123' => Http::response(null, 200),
        ]);

        $expertUser = User::factory()->create(['calendar_connected' => true]);
        $expertUser->assignRole('expert');
        $expert = Expert::factory()->approved()->create(['user_id' => $expertUser->id]);

        UserOAuthCredential::query()->create([
            'user_id' => $expertUser->id,
            'provider_name' => 'google',
            'access_token' => 'valid-access-token',
            'expires_at' => now()->addHour(),
        ]);

        $clientUser = User::factory()->create();
        $clientUser->assignRole('user');

        $appointment = Appointment::query()->create([
            'user_id' => $clientUser->id,
            'expert_id' => $expert->id,
            'type' => AppointmentType::Consultation,
            'title' => 'Tanya Ahli Sesi 3',
            'appointment_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_minutes' => 60,
            'status' => AppointmentStatus::Confirmed,
            'price' => 500000,
            'currency' => 'IDR',
            'google_calendar_event_id' => 'google-event-id-123',
        ]);

        $service = new GoogleCalendarService();
        $result = $service->deleteEvent($appointment);

        $this->assertTrue($result);
        $this->assertNull($appointment->fresh()->google_calendar_event_id);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://www.googleapis.com/calendar/v3/calendars/primary/events/google-event-id-123'
                && $request->method() === 'DELETE';
        });
    }
}
