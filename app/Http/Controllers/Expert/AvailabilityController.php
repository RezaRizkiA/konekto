<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\ExpertAvailability;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    private const DAYS = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * Display the expert's availability schedule.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert;

        // Get existing availability
        $existingAvailability = ExpertAvailability::where('expert_id', $expert->id)
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week');

        // Build availability array for all days
        $availability = collect(self::DAYS)->map(function ($dayName, $dayOfWeek) use ($existingAvailability) {
            $existing = $existingAvailability->get($dayOfWeek);
            
            return [
                'day_of_week' => $dayOfWeek,
                'day_name' => $dayName,
                'is_available' => $existing?->is_available ?? false,
                'start_time' => $existing?->start_time 
                    ? Carbon::parse($existing->start_time)->format('H:i') 
                    : '09:00',
                'end_time' => $existing?->end_time 
                    ? Carbon::parse($existing->end_time)->format('H:i') 
                    : '17:00',
            ];
        })->values()->toArray();

        return Inertia::render('Expert/Availability/Index', [
            'availability' => $availability,
        ]);
    }

    /**
     * Update the expert's availability schedule.
     */
    public function update(Request $request): RedirectResponse
    {
        $expert = $request->user()->expert;

        $validated = $request->validate([
            'availability' => ['required', 'array', 'size:7'],
            'availability.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'availability.*.is_available' => ['required', 'boolean'],
            'availability.*.start_time' => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i'],
            'availability.*.end_time' => ['required_if:availability.*.is_available,true', 'nullable', 'date_format:H:i', 'after:availability.*.start_time'],
        ], [
            'availability.*.end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ]);

        foreach ($validated['availability'] as $slot) {
            ExpertAvailability::updateOrCreate(
                [
                    'expert_id' => $expert->id,
                    'day_of_week' => $slot['day_of_week'],
                ],
                [
                    'is_available' => $slot['is_available'],
                    'start_time' => $slot['is_available'] ? $slot['start_time'] : null,
                    'end_time' => $slot['is_available'] ? $slot['end_time'] : null,
                ]
            );
        }

        return redirect()
            ->route('expert.availability.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }
}
