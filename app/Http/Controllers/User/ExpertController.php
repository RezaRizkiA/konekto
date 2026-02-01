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
     * Display a listing of the experts.
     */
    public function index(Request $request): Response
    {
        $experts = Expert::with(['user:id,name,avatar', 'skills:id,name'])
            ->active()
            ->verified()
            ->when($request->search, function ($query, $search) {
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                })->orWhereHas('skills', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                })->orWhere('bio', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Experts/Index', [
            'experts' => $experts->through(fn ($expert) => [
                'id' => $expert->id,
                'slug' => $expert->slug,
                'name' => $expert->user->name,
                'avatar' => $expert->user->avatar ? "/storage/{$expert->user->avatar}" : null,
                'title' => $expert->title ?? 'Expert Consultant',
                'company' => $expert->company ?? 'Independent',
                'bio' => str($expert->bio)->limit(100),
                'hourly_rate' => $expert->hourly_rate,
                'skills' => $expert->skills->take(3)->pluck('name'),
                'rating' => round((float) ($expert->rating ?? 0), 1),
                'total_reviews' => $expert->total_reviews,
            ]),
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Display expert profile page.
     */
    public function show(string $slug): Response
    {
        // TRY to find in DB first, but fallback to DUMMY DATA to support frontend refactor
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
            ->first();

        // MOCK DATA FALLBACK
        if (! $expert) {
            // Mock data matching Index.vue EXPERTS_DATA
            $mockName = ucwords(str_replace('-', ' ', $slug));
            
            return Inertia::render('User/ExpertProfile', [
                'expert' => [
                    'id' => rand(1, 1000),
                    'slug' => $slug,
                    'name' => $mockName,
                    'avatar' => "https://ui-avatars.com/api/?name={$slug}&background=random",
                    'title' => 'Senior Consultant', // Default mock
                    'company' => 'Tech Solutions', // Default mock
                    'bio' => "This is a dummy profile for {$mockName} to demonstrate the UI. The actual data is not in the database yet.",
                    'hourly_rate' => 1500000,
                    'rating' => 4.9,
                    'total_reviews' => 120,
                    'total_appointments' => 45,
                    'years_of_experience' => 10,
                    'education' => 'Master of Computer Science',
                    'certifications' => ['PMP', 'AWS Certified'],
                    'languages' => ['English', 'Indonesia'],
                    'is_available' => true,
                    'is_verified' => true,
                    'skills' => ['Strategy', 'Growth', 'Management'],
                    'timezone' => 'Asia/Jakarta',
                ],
                'reviews' => [], // Component handles empty or uses its own mock
                'availability' => [], // Component handles empty
            ]);
        }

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
                'title' => $expert->title ?? 'Expert Consultant',
                'company' => $expert->company ?? 'Independent',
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

            if (! isset($expertAvailability[$dayOfWeek])) {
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
                    return ! ($slotEnd <= $booked['start'] || $slotStart >= $booked['end']);
                });

                // Don't show past slots for today
                $isPast = $date->isToday() && $startTime->lt(Carbon::now());

                if (! $isBooked && ! $isPast) {
                    $daySlots[] = [
                        'start' => $slotStart,
                        'end' => $slotEnd,
                    ];
                }

                $startTime->addHour();
            }

            if (! empty($daySlots)) {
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
