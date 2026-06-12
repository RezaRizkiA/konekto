<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Expert;
use App\Models\Review;
use App\Support\AppointmentAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AppointmentReviewController extends Controller
{
    public function store(Request $request, Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()?->id, 403);
        abort_unless($appointment->status === AppointmentStatus::Completed, 422, 'Review hanya bisa dikirim setelah sesi selesai.');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $review = Review::query()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'user_id' => $appointment->user_id,
                'expert_id' => $appointment->expert_id,
                'rating' => $validated['rating'],
                'comment' => isset($validated['comment']) ? trim((string) $validated['comment']) : null,
                'is_anonymous' => (bool) ($validated['is_anonymous'] ?? false),
                'is_published' => true,
            ],
        );

        Expert::query()
            ->whereKey($appointment->expert_id)
            ->update([
                'rating' => round((float) Review::query()->where('expert_id', $appointment->expert_id)->avg('rating'), 2),
                'total_reviews' => Review::query()->where('expert_id', $appointment->expert_id)->count(),
            ]);

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::REVIEW_SUBMITTED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: ['review_id' => $review->id, 'rating' => $review->rating],
        );

        return response()->json(['review' => ['id' => $review->id]]);
    }
}
