<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use App\Models\UserOAuthCredential;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class GoogleCalendarService
{
    /**
     * Sinkronisasikan appointment ke Google Calendar (Create Event).
     */
    public function syncAppointment(Appointment $appointment): bool
    {
        $expertUser = $appointment->expert?->user;
        if ($expertUser === null || ! $expertUser->calendar_connected) {
            return false;
        }

        $accessToken = $this->getValidAccessToken($expertUser);
        if ($accessToken === null) {
            return false;
        }

        try {
            $startDateTime = Carbon::parse($appointment->appointment_date->toDateString() . ' ' . $appointment->start_time)->toRfc3339String();
            $endDateTime = Carbon::parse($appointment->appointment_date->toDateString() . ' ' . $appointment->end_time)->toRfc3339String();

            $description = "Konsultasi Konekto: " . $appointment->title;
            if ($appointment->meeting_link) {
                $description .= "\n\nLink Meeting: " . $appointment->meeting_link . " (" . ($appointment->meeting_platform?->label() ?? 'Online') . ")";
            }

            $response = Http::withToken($accessToken)
                ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                    'summary' => $appointment->title,
                    'description' => $description,
                    'start' => [
                        'dateTime' => $startDateTime,
                        'timeZone' => $expertUser->timezone ?? 'Asia/Jakarta',
                    ],
                    'end' => [
                        'dateTime' => $endDateTime,
                        'timeZone' => $expertUser->timezone ?? 'Asia/Jakarta',
                    ],
                ]);

            if ($response->successful()) {
                $eventData = $response->json();
                $appointment->update([
                    'google_calendar_event_id' => $eventData['id'] ?? null,
                ]);
                return true;
            }

            Log::error('Google Calendar Sync Failed (Create): ' . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error('Google Calendar Sync Error (Create): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Perbarui event yang ada di Google Calendar (Update Event).
     */
    public function updateEvent(Appointment $appointment): bool
    {
        $expertUser = $appointment->expert?->user;
        if ($expertUser === null || ! $expertUser->calendar_connected || ! $appointment->google_calendar_event_id) {
            return false;
        }

        $accessToken = $this->getValidAccessToken($expertUser);
        if ($accessToken === null) {
            return false;
        }

        try {
            $startDateTime = Carbon::parse($appointment->appointment_date->toDateString() . ' ' . $appointment->start_time)->toRfc3339String();
            $endDateTime = Carbon::parse($appointment->appointment_date->toDateString() . ' ' . $appointment->end_time)->toRfc3339String();

            $description = "Konsultasi Konekto: " . $appointment->title;
            if ($appointment->meeting_link) {
                $description .= "\n\nLink Meeting: " . $appointment->meeting_link . " (" . ($appointment->meeting_platform?->label() ?? 'Online') . ")";
            }

            $response = Http::withToken($accessToken)
                ->put("https://www.googleapis.com/calendar/v3/calendars/primary/events/{$appointment->google_calendar_event_id}", [
                    'summary' => $appointment->title,
                    'description' => $description,
                    'start' => [
                        'dateTime' => $startDateTime,
                        'timeZone' => $expertUser->timezone ?? 'Asia/Jakarta',
                    ],
                    'end' => [
                        'dateTime' => $endDateTime,
                        'timeZone' => $expertUser->timezone ?? 'Asia/Jakarta',
                    ],
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('Google Calendar Sync Failed (Update): ' . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error('Google Calendar Sync Error (Update): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hapus event dari Google Calendar (Delete Event).
     */
    public function deleteEvent(Appointment $appointment): bool
    {
        $expertUser = $appointment->expert?->user;
        if ($expertUser === null || ! $expertUser->calendar_connected || ! $appointment->google_calendar_event_id) {
            return false;
        }

        $accessToken = $this->getValidAccessToken($expertUser);
        if ($accessToken === null) {
            return false;
        }

        try {
            $response = Http::withToken($accessToken)
                ->delete("https://www.googleapis.com/calendar/v3/calendars/primary/events/{$appointment->google_calendar_event_id}");

            if ($response->successful() || $response->status() === 410 || $response->status() === 404) {
                $appointment->update([
                    'google_calendar_event_id' => null,
                ]);
                return true;
            }

            Log::error('Google Calendar Sync Failed (Delete): ' . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error('Google Calendar Sync Error (Delete): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mengambil daftar event dari Google Calendar untuk user tertentu dalam rentang waktu.
     *
     * @return array<int, array{start: Carbon, end: Carbon}>
     */
    public function getEvents(User $user, Carbon $startDate, Carbon $endDate): array
    {
        if (! $user->calendar_connected) {
            return [];
        }

        $accessToken = $this->getValidAccessToken($user);
        if ($accessToken === null) {
            return [];
        }

        try {
            $response = Http::withToken($accessToken)
                ->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                    'timeMin' => $startDate->toRfc3339String(),
                    'timeMax' => $endDate->toRfc3339String(),
                    'singleEvents' => 'true',
                    'orderBy' => 'startTime',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $items = $data['items'] ?? [];
                $events = [];

                foreach ($items as $item) {
                    $startDateTime = $item['start']['dateTime'] ?? $item['start']['date'] ?? null;
                    $endDateTime = $item['end']['dateTime'] ?? $item['end']['date'] ?? null;

                    if ($startDateTime && $endDateTime) {
                        $events[] = [
                            'start' => Carbon::parse($startDateTime),
                            'end' => Carbon::parse($endDateTime),
                        ];
                    }
                }

                return $events;
            }

            Log::error('Google Calendar Fetch Events Failed: ' . $response->body());
            return [];
        } catch (\Throwable $e) {
            Log::error('Google Calendar Fetch Events Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Mengambil access token yang valid, merefresh token jika sudah kedaluwarsa.
     */
    private function getValidAccessToken(User $user): ?string
    {
        $credential = UserOAuthCredential::query()
            ->where('user_id', $user->id)
            ->where('provider_name', 'google')
            ->first();

        if ($credential === null) {
            return null;
        }

        // Jika token belum kedaluwarsa (berikan margin aman 60 detik)
        if ($credential->expires_at !== null && $credential->expires_at->gt(now()->addSeconds(60))) {
            return $credential->access_token;
        }

        if (! $credential->refresh_token) {
            return null;
        }

        try {
            $response = Http::post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'refresh_token' => $credential->refresh_token,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $newAccessToken = $data['access_token'];
                $expiresIn = (int) ($data['expires_in'] ?? 3600);

                $credential->update([
                    'access_token' => $newAccessToken,
                    'expires_at' => now()->addSeconds($expiresIn),
                ]);

                return $newAccessToken;
            }

            Log::error('Google OAuth Token Refresh Failed: ' . $response->body());
            return null;
        } catch (\Throwable $e) {
            Log::error('Google OAuth Token Refresh Error: ' . $e->getMessage());
            return null;
        }
    }
}
