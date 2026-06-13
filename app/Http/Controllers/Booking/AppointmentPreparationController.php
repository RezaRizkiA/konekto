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
use App\Support\RichTextSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AppointmentPreparationController extends Controller
{
    private const RICH_TEXT_MAX_PLAIN_LENGTH = 2000;

    public function update(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeOwner($request, $appointment);

        $validated = $request->validate([
            'brief' => ['nullable', 'string', 'max:15000'],
            'goals' => ['nullable', 'string', 'max:15000'],
            'context' => ['nullable', 'string', 'max:15000'],
            'questions_for_expert' => ['nullable', 'string', 'max:15000'],
            'constraints' => ['nullable', 'string', 'max:15000'],
            'checklist' => ['nullable', 'array'],
            'checklist.*' => ['boolean'],
            'submitted' => ['nullable', 'boolean'],
        ]);

        $submitted = (bool) ($validated['submitted'] ?? false);
        $payload = [
            'brief' => RichTextSanitizer::clean($validated['brief'] ?? null),
            'goals' => RichTextSanitizer::clean($validated['goals'] ?? null),
            'context' => RichTextSanitizer::clean($validated['context'] ?? null),
            'questions_for_expert' => RichTextSanitizer::clean($validated['questions_for_expert'] ?? null),
            'constraints' => RichTextSanitizer::clean($validated['constraints'] ?? null),
            'checklist' => AppointmentPreparationStatus::normalizeChecklist($validated['checklist'] ?? null),
        ];

        $this->ensureRichTextLengthsAreValid($payload);

        if ($submitted) {
            $this->ensureSubmittedPreparationIsComplete($payload);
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

    /**
     * @param  array<string, mixed>  $payload
     */
    private function ensureRichTextLengthsAreValid(array $payload): void
    {
        $errors = [];

        foreach (['brief', 'goals', 'context', 'questions_for_expert', 'constraints'] as $field) {
            $plainText = RichTextSanitizer::plainText($payload[$field] ?? null);

            if (mb_strlen($plainText) > self::RICH_TEXT_MAX_PLAIN_LENGTH) {
                $errors[$field] = 'Maksimal '.self::RICH_TEXT_MAX_PLAIN_LENGTH.' karakter.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function ensureSubmittedPreparationIsComplete(array $payload): void
    {
        $rules = [
            'brief' => 5,
            'goals' => 5,
            'context' => 5,
            'questions_for_expert' => 5,
            'constraints' => 3,
        ];
        $errors = [];

        foreach ($rules as $field => $minimumLength) {
            if (mb_strlen(RichTextSanitizer::plainText($payload[$field] ?? null)) < $minimumLength) {
                $errors[$field] = 'Field ini wajib diisi sebelum submit preparation.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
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
        abort_unless(
            ! $appointment->preparation()
                ->whereNotNull('submitted_at')
                ->exists(),
            422,
            'Preparation yang sudah disubmit tidak bisa diubah.',
        );
    }
}
