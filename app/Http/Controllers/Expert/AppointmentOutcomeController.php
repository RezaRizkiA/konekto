<?php

declare(strict_types=1);

namespace App\Http\Controllers\Expert;

use App\Enums\AppointmentStatus;
use App\Events\AppointmentUpdated;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentOutcome;
use App\Models\AppointmentSessionArtifact;
use App\Support\AppointmentAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AppointmentOutcomeController extends Controller
{
    public function publish(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeExpert($request, $appointment);
        abort_unless($appointment->status === AppointmentStatus::Completed, 422, 'Outcome hanya bisa dipublikasikan setelah sesi selesai.');

        $validated = $request->validate([
            'summary' => ['required', 'string', 'min:10', 'max:5000'],
            'recommendations' => ['nullable', 'string', 'max:5000'],
            'action_items' => ['nullable', 'array', 'max:20'],
            'action_items.*' => ['string', 'max:500'],
            'follow_up_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        $outcome = AppointmentOutcome::query()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'summary' => trim($validated['summary']),
                'recommendations' => isset($validated['recommendations']) ? trim((string) $validated['recommendations']) : null,
                'action_items' => collect($validated['action_items'] ?? [])
                    ->map(fn (string $item): string => trim($item))
                    ->filter()
                    ->values()
                    ->all(),
                'follow_up_notes' => isset($validated['follow_up_notes']) ? trim((string) $validated['follow_up_notes']) : null,
                'published_by_user_id' => $request->user()->id,
                'published_at' => now(),
            ],
        );

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::OUTCOME_PUBLISHED,
            actor: $request->user(),
            metadata: ['outcome_id' => $outcome->id],
        );

        broadcast(new AppointmentUpdated($appointment->loadMissing('expert'), 'outcome_published'));

        return response()->json(['outcome' => ['id' => $outcome->id]]);
    }

    public function artifacts(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeExpert($request, $appointment);
        abort_unless($appointment->status === AppointmentStatus::Completed, 422, 'Artifacts hanya bisa diperbarui setelah sesi selesai.');

        $validated = $request->validate([
            'expert_notes' => ['nullable', 'string', 'max:5000'],
            'recording_url' => ['nullable', 'url', 'max:500'],
            'transcript_url' => ['nullable', 'url', 'max:500'],
            'ai_notes_status' => ['nullable', 'string', 'in:processing,ready,failed'],
        ]);

        $artifact = AppointmentSessionArtifact::query()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'expert_notes' => isset($validated['expert_notes']) ? trim((string) $validated['expert_notes']) : null,
                'recording_url' => $validated['recording_url'] ?? null,
                'transcript_url' => $validated['transcript_url'] ?? null,
                'ai_notes_status' => $validated['ai_notes_status'] ?? null,
            ],
        );

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::SESSION_ARTIFACTS_UPDATED,
            actor: $request->user(),
            metadata: ['session_artifact_id' => $artifact->id, 'kind' => 'session_artifacts'],
        );

        broadcast(new AppointmentUpdated($appointment->loadMissing('expert'), 'session_artifacts_updated'));

        return response()->json(['sessionArtifact' => ['id' => $artifact->id]]);
    }

    private function authorizeExpert(Request $request, Appointment $appointment): void
    {
        $appointment->loadMissing('expert');
        abort_unless($appointment->expert?->user_id === $request->user()?->id, 403);
    }
}
