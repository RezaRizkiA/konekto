<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentPreparation;
use App\Models\AppointmentPreparationDocument;
use App\Support\AppointmentAuditLogger;
use App\Support\AppointmentPreparationStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AppointmentPreparationController extends Controller
{
    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOwner($request, $appointment);

        $validated = $request->validate([
            'brief' => ['nullable', 'string', 'max:2000'],
            'goals' => ['nullable', 'string', 'max:2000'],
            'context' => ['nullable', 'string', 'max:2000'],
            'questions_for_expert' => ['nullable', 'string', 'max:2000'],
            'constraints' => ['nullable', 'string', 'max:2000'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['boolean'],
            'submitted' => ['nullable', 'boolean'],
        ]);

        $submitted = (bool) ($validated['submitted'] ?? false);
        $payload = [
            'brief' => $this->cleanText($validated['brief'] ?? null),
            'goals' => $this->cleanText($validated['goals'] ?? null),
            'context' => $this->cleanText($validated['context'] ?? null),
            'questions_for_expert' => $this->cleanText($validated['questions_for_expert'] ?? null),
            'constraints' => $this->cleanText($validated['constraints'] ?? null),
            'checklist' => AppointmentPreparationStatus::normalizeChecklist($validated['checklist'] ?? null),
        ];

        if ($submitted) {
            validator($payload, [
                'brief' => ['required', 'string', 'min:5'],
                'goals' => ['required', 'string', 'min:5'],
                'context' => ['required', 'string', 'min:5'],
                'questions_for_expert' => ['required', 'string', 'min:5'],
                'constraints' => ['required', 'string', 'min:3'],
            ])->validate();

            abort_unless(
                in_array(true, $payload['checklist'], true),
                422,
                'Checklist preparation perlu dicentang minimal satu item.',
            );

            $payload['submitted_at'] = now();
        }

        $preparation = AppointmentPreparation::query()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            $payload,
        );

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: $submitted ? AppointmentAuditLogger::PREPARATION_SUBMITTED : AppointmentAuditLogger::PREPARATION_UPDATED,
            actor: $request->user(),
            actorRole: 'user',
        );

        return response()->json([
            'preparation' => [
                'id' => $preparation->id,
                'submittedAt' => $preparation->submitted_at?->toISOString(),
            ],
        ]);
    }

    public function storeDocument(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOwner($request, $appointment);

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $preparation = AppointmentPreparation::query()->firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'brief' => $appointment->description,
                'checklist' => AppointmentPreparationStatus::normalizeChecklist(null),
            ],
        );

        abort_unless(
            $preparation->documents()->count() < 5,
            422,
            'Maksimal 5 dokumen preparation untuk satu booking.',
        );

        $file = $validated['file'];
        $path = $file->store("appointment-preparations/{$appointment->id}", 'local');

        $document = $preparation->documents()->create([
            'appointment_id' => $appointment->id,
            'uploaded_by_user_id' => $request->user()?->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize() ?: 0,
        ]);

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::DOCUMENT_UPLOADED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: ['document' => $file->getClientOriginalName()],
        );

        return response()->json([
            'document' => [
                'id' => $document->id,
                'name' => $document->original_name,
            ],
        ], 201);
    }

    public function download(Appointment $appointment, AppointmentPreparationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $appointment);
        abort_unless($document->appointment_id === $appointment->id, 404);
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function destroy(Request $request, Appointment $appointment, AppointmentPreparationDocument $document): JsonResponse
    {
        $this->authorizeOwner($request, $appointment);
        abort_unless($document->appointment_id === $appointment->id, 404);

        Storage::disk($document->disk)->delete($document->path);

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::DOCUMENT_DELETED,
            actor: $request->user(),
            actorRole: 'user',
            metadata: ['document' => $document->original_name],
        );

        $document->delete();

        return response()->json([], 204);
    }

    private function authorizeOwner(Request $request, Appointment $appointment): void
    {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->user_id === $request->user()?->id, 403);
        abort_unless(! $appointment->status?->isFinal(), 422, 'Booking final tidak bisa mengubah preparation.');
        abort_unless(
            $appointment->transaction()
                ->where('payment_status', PaymentStatus::Paid)
                ->exists(),
            403,
            'Preparation tersedia setelah pembayaran berhasil.',
        );
    }

    private function cleanText(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
