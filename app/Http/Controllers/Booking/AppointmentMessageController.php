<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Events\AppointmentMessageSent;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentMessage;
use App\Support\AppointmentRealtimePayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AppointmentMessageController extends Controller
{
    public function index(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);
        $this->authorizePaidAppointment($appointment);

        $messages = $appointment->messages()
            ->with('user:id,name,avatar')
            ->oldest()
            ->get()
            ->map(fn (AppointmentMessage $message): array => AppointmentRealtimePayload::message($message, $request->user()->id));

        return response()->json([
            'messages' => $messages,
        ]);
    }

    public function store(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);
        $this->authorizePaidAppointment($appointment);
        $this->authorizeWritableAppointment($appointment);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $message = $appointment->messages()->create([
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        $message->load('user:id,name,avatar');
        broadcast(new AppointmentMessageSent($message))->toOthers();

        return response()->json([
            'message' => AppointmentRealtimePayload::message($message, $request->user()->id),
        ], 201);
    }

    private function authorizePaidAppointment(Appointment $appointment): void
    {
        abort_unless(
            $appointment->transaction()
                ->where('payment_status', PaymentStatus::Paid)
                ->exists(),
            403,
        );
    }

    private function authorizeWritableAppointment(Appointment $appointment): void
    {
        abort_unless(
            in_array($appointment->status, [
                AppointmentStatus::PendingExpert,
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ], true),
            403,
        );
    }
}
