<?php

declare(strict_types=1);

namespace App\Http\Controllers\Booking;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentDeliverable;
use App\Support\AppointmentAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AppointmentDeliverableController extends Controller
{
    public function store(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorizeManager($request, $appointment);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip', 'max:20480'],
        ]);

        abort_unless($appointment->deliverables()->count() < 10, 422, 'Maksimal 10 deliverables untuk satu booking.');

        $file = $validated['file'];
        $path = $file->store("appointment-deliverables/{$appointment->id}", 'local');

        $deliverable = $appointment->deliverables()->create([
            'uploaded_by_user_id' => $request->user()?->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize() ?: 0,
        ]);

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::DELIVERABLE_UPLOADED,
            actor: $request->user(),
            metadata: ['deliverable_id' => $deliverable->id, 'name' => $deliverable->original_name],
        );

        $request->session()->flash('success', 'Deliverable berhasil diupload.');

        return response()->json(['deliverable' => ['id' => $deliverable->id, 'name' => $deliverable->original_name]], 201);
    }

    public function download(Appointment $appointment, AppointmentDeliverable $deliverable): StreamedResponse
    {
        Gate::authorize('view', $appointment);
        abort_unless($deliverable->appointment_id === $appointment->id, 404);
        abort_unless(Storage::disk($deliverable->disk)->exists($deliverable->path), 404);

        return Storage::disk($deliverable->disk)->download($deliverable->path, $deliverable->original_name);
    }

    public function destroy(Request $request, Appointment $appointment, AppointmentDeliverable $deliverable): JsonResponse
    {
        $this->authorizeManager($request, $appointment);
        abort_unless($deliverable->appointment_id === $appointment->id, 404);

        Storage::disk($deliverable->disk)->delete($deliverable->path);

        AppointmentAuditLogger::log(
            appointment: $appointment,
            eventType: AppointmentAuditLogger::DELIVERABLE_DELETED,
            actor: $request->user(),
            metadata: ['deliverable_id' => $deliverable->id, 'name' => $deliverable->original_name],
        );

        $deliverable->delete();

        $request->session()->flash('success', 'Deliverable berhasil dihapus.');

        return response()->json([], 204);
    }

    private function authorizeManager(Request $request, Appointment $appointment): void
    {
        Gate::authorize('view', $appointment);
        abort_unless($appointment->status === AppointmentStatus::Completed, 422, 'Deliverables hanya bisa dikelola setelah sesi selesai.');
        abort_unless(
            $request->user()?->hasRole('admin') || $appointment->expert?->user_id === $request->user()?->id,
            403,
        );
    }
}
