<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\BookAppointmentRequest;
use App\Models\Appointment;
use App\Models\Expert;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Create a new appointment booking.
     */
    public function store(BookAppointmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $expert = Expert::where('slug', $data['expert_slug'])
            ->active()
            ->verified()
            ->firstOrFail();

        // Calculate end time (1 hour session by default)
        $startTime = Carbon::parse($data['start_time']);
        $endTime = $startTime->copy()->addHour();

        // Calculate price based on hourly rate
        $price = $expert->hourly_rate;

        DB::transaction(function () use ($user, $expert, $data, $startTime, $endTime, $price) {
            Appointment::create([
                'user_id' => $user->id,
                'client_id' => null, // B2C - no client
                'expert_id' => $expert->id,
                'skill_id' => null, // Can be added later
                'type' => 'b2c',
                'title' => "Konsultasi dengan {$expert->user->name}",
                'description' => $data['description'],
                'appointment_date' => Carbon::parse($data['date']),
                'start_time' => $startTime->format('H:i'),
                'end_time' => $endTime->format('H:i'),
                'duration_minutes' => 60,
                'status' => 'pending_expert', // Expert needs to confirm
                'price' => $price,
                'currency' => 'IDR',
            ]);

            // TODO: Send notification to expert
            // TODO: Create payment/hold balance
        });

        return redirect()
            ->route('user.dashboard')
            ->with('success', 'Permintaan booking berhasil dikirim! Menunggu konfirmasi dari expert.');
    }
}
