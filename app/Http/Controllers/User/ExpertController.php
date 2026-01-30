<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Expert;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpertController extends Controller
{
    /**
     * Display expert profile page.
     */
    public function show(string $slug): Response
    {
        $expert = Expert::with([
            'user:id,name,avatar',
            'skills:id,name',
            'reviews' => function ($query) {
                $query->published()
                    ->with('user:id,name,avatar')
                    ->latest()
                    ->limit(10);
            },
        ])
        ->where('slug', $slug)
        ->active()
        ->verified()
        ->firstOrFail();

        // Get availability for the next 14 days
        $availability = $this->getAvailabilitySlots($expert);

        return Inertia::render('User/ExpertProfile', [
            'expert' => [
                'id' => $expert->id,
                'slug' => $expert->slug,
                'name' => $expert->user->name,
                'avatar' => $expert->user->avatar 
                    ? "/storage/{$expert->user->avatar}" 
                    : null,
                'bio' => $expert->bio,
                'hourly_rate' => $expert->hourly_rate,
                'rating' => round((float) ($expert->rating ?? 0), 1),
                'total_reviews' => $expert->total_reviews,
                'total_appointments' => $expert->total_appointments,
                'years_of_experience' => $expert->years_of_experience,
                'education' => $expert->education,
                'certifications' => $expert->certifications ?? [],
                'languages' => $expert->languages ?? ['Indonesia'],
                'is_available' => $expert->availability_status === 'available',
                'is_verified' => $expert->is_verified,
                'skills' => $expert->skills->pluck('name'),
                'timezone' => $expert->timezone ?? 'Asia/Jakarta',
            ],
            'reviews' => $expert->reviews->map(function ($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'is_anonymous' => $review->is_anonymous,
                    'user_name' => $review->is_anonymous 
                        ? 'Anonim' 
                        : $review->user->name,
                    'user_avatar' => $review->is_anonymous 
                        ? null 
                        : ($review->user->avatar ? "/storage/{$review->user->avatar}" : null),
                    'expert_response' => $review->expert_response,
                    'created_at' => $review->created_at->diffForHumans(),
                ];
            }),
            'availability' => $availability,
        ]);
    }

    /**
     * Get availability slots for the next 14 days.
     */
    private function getAvailabilitySlots(Expert $expert): array
    {
        $expertAvailability = $expert->availability()
            ->where('is_available', true)
            ->get()
            ->keyBy('day_of_week');

        $slots = [];
        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays(14);

        // Get existing appointments for this period
        $existingAppointments = $expert->appointments()
            ->whereBetween('appointment_date', [$startDate, $endDate])
            ->whereIn('status', ['confirmed', 'pending_expert', 'pending_internal_approval'])
            ->get()
            ->groupBy(function ($apt) {
                return $apt->appointment_date->format('Y-m-d');
            })
            ->map(function ($apts) {
                return $apts->map(function ($apt) {
                    return [
                        'start' => $apt->start_time->format('H:i'),
                        'end' => $apt->end_time->format('H:i'),
                    ];
                })->toArray();
            })
            ->toArray();

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dayOfWeek = $date->dayOfWeek;
            $dateString = $date->format('Y-m-d');
            
            if (!isset($expertAvailability[$dayOfWeek])) {
                continue;
            }

            $dayAvailability = $expertAvailability[$dayOfWeek];
            $bookedSlots = $existingAppointments[$dateString] ?? [];

            // Generate hourly slots
            $startTime = Carbon::parse($dayAvailability->start_time);
            $endTime = Carbon::parse($dayAvailability->end_time);
            
            $daySlots = [];
            while ($startTime->lt($endTime)) {
                $slotStart = $startTime->format('H:i');
                $slotEnd = $startTime->copy()->addHour()->format('H:i');
                
                // Check if slot is booked
                $isBooked = collect($bookedSlots)->contains(function ($booked) use ($slotStart, $slotEnd) {
                    return !($slotEnd <= $booked['start'] || $slotStart >= $booked['end']);
                });

                // Don't show past slots for today
                $isPast = $date->isToday() && $startTime->lt(Carbon::now());

                if (!$isBooked && !$isPast) {
                    $daySlots[] = [
                        'start' => $slotStart,
                        'end' => $slotEnd,
                    ];
                }

                $startTime->addHour();
            }

            if (!empty($daySlots)) {
                $slots[] = [
                    'date' => $dateString,
                    'day_name' => $date->locale('id')->dayName,
                    'day_short' => $date->locale('id')->shortDayName,
                    'date_formatted' => $date->format('d M'),
                    'is_today' => $date->isToday(),
                    'slots' => $daySlots,
                ];
            }
        }

        return $slots;
    }
}
