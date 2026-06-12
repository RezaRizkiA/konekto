<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentSupportCase;
use App\Support\AppointmentAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SupportCaseOperationsController extends Controller
{
    public function storeNote(Request $request, AppointmentSupportCase $supportCase): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $note = $supportCase->notes()->create([
            'author_user_id' => $request->user()?->id,
            'visibility' => 'internal',
            'body' => trim($validated['body']),
        ]);

        AppointmentAuditLogger::log(
            appointment: $supportCase->appointment_id,
            eventType: AppointmentAuditLogger::SUPPORT_NOTE_ADDED,
            actor: $request->user(),
            actorRole: 'admin',
            metadata: ['support_case_id' => $supportCase->id, 'note_id' => $note->id],
        );

        return back()->with('success', 'Catatan support ditambahkan.');
    }

    public function resolve(Request $request, AppointmentSupportCase $supportCase): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $supportCase->forceFill([
            'status' => 'resolved',
            'resolved_by_user_id' => $request->user()?->id,
            'resolved_at' => now(),
        ])->save();

        $note = $supportCase->notes()->create([
            'author_user_id' => $request->user()?->id,
            'visibility' => 'internal',
            'body' => trim($validated['reason']),
        ]);

        AppointmentAuditLogger::log(
            appointment: $supportCase->appointment_id,
            eventType: AppointmentAuditLogger::SUPPORT_RESOLVED,
            actor: $request->user(),
            actorRole: 'admin',
            metadata: ['support_case_id' => $supportCase->id, 'note_id' => $note->id],
        );

        return back()->with('success', 'Support case diselesaikan.');
    }
}
