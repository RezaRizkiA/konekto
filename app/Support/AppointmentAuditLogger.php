<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentAuditEvent;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Static helper to consistently record immutable audit events
 * across all booking lifecycle actions.
 */
final class AppointmentAuditLogger
{
    /*
    |--------------------------------------------------------------------------
    | Event Type Constants
    |--------------------------------------------------------------------------
    */

    public const BOOKING_CREATED = 'booking_created';
    public const PAYMENT_COMPLETED = 'payment_completed';
    public const EXPERT_CONFIRMED = 'expert_confirmed';
    public const EXPERT_REJECTED = 'expert_rejected';
    public const BOOKING_CANCELLED = 'booking_cancelled';
    public const PREPARATION_UPDATED = 'preparation_updated';
    public const PREPARATION_SUBMITTED = 'preparation_submitted';
    public const DOCUMENT_UPLOADED = 'document_uploaded';
    public const DOCUMENT_DELETED = 'document_deleted';
    public const SUPPORT_OPENED = 'support_opened';
    public const SUPPORT_NOTE_ADDED = 'support_note_added';
    public const SUPPORT_RESOLVED = 'support_resolved';
    public const RESCHEDULE_REQUESTED = 'reschedule_requested';
    public const RESCHEDULE_APPROVED = 'reschedule_approved';
    public const RESCHEDULE_DECLINED = 'reschedule_declined';
    public const RESCHEDULE_APPLIED = 'reschedule_applied';
    public const REFUND_REQUESTED = 'refund_requested';
    public const REFUND_APPROVED = 'refund_approved';
    public const REFUND_DECLINED = 'refund_declined';
    public const REFUND_PROCESSED = 'refund_processed';
    public const MEETING_STARTED = 'meeting_started';
    public const MEETING_LINK_UPDATED = 'meeting_link_updated';
    public const MEETING_COMPLETED = 'meeting_completed';
    public const OUTCOME_PUBLISHED = 'outcome_published';
    public const SESSION_ARTIFACTS_UPDATED = 'session_artifacts_updated';
    public const DELIVERABLE_UPLOADED = 'deliverable_uploaded';
    public const DELIVERABLE_DELETED = 'deliverable_deleted';
    public const REVIEW_SUBMITTED = 'review_submitted';
    public const PAYMENT_EXPIRED = 'payment_expired';

    /*
    |--------------------------------------------------------------------------
    | Event Type Labels (Indonesian)
    |--------------------------------------------------------------------------
    */

    public static function eventLabel(string $eventType): string
    {
        return match ($eventType) {
            self::BOOKING_CREATED => 'Booking dibuat',
            self::PAYMENT_COMPLETED => 'Pembayaran berhasil',
            self::PAYMENT_EXPIRED => 'Pembayaran kedaluwarsa',
            self::EXPERT_CONFIRMED => 'Expert menyetujui booking',
            self::EXPERT_REJECTED => 'Expert menolak booking',
            self::BOOKING_CANCELLED => 'Booking dibatalkan',
            self::PREPARATION_UPDATED => 'Persiapan diperbarui',
            self::PREPARATION_SUBMITTED => 'Persiapan dikirim',
            self::DOCUMENT_UPLOADED => 'Dokumen diupload',
            self::DOCUMENT_DELETED => 'Dokumen dihapus',
            self::SUPPORT_OPENED => 'Support case dibuka',
            self::SUPPORT_NOTE_ADDED => 'Catatan support ditambahkan',
            self::SUPPORT_RESOLVED => 'Support case selesai',
            self::RESCHEDULE_REQUESTED => 'Reschedule diajukan',
            self::RESCHEDULE_APPROVED => 'Reschedule disetujui',
            self::RESCHEDULE_DECLINED => 'Reschedule ditolak',
            self::RESCHEDULE_APPLIED => 'Jadwal baru diterapkan',
            self::REFUND_REQUESTED => 'Refund diajukan',
            self::REFUND_APPROVED => 'Refund disetujui',
            self::REFUND_DECLINED => 'Refund ditolak',
            self::REFUND_PROCESSED => 'Refund diproses gateway',
            self::MEETING_STARTED => 'Sesi dimulai',
            self::MEETING_LINK_UPDATED => 'Link meeting diperbarui',
            self::MEETING_COMPLETED => 'Sesi selesai',
            self::OUTCOME_PUBLISHED => 'Outcome dipublikasikan',
            self::SESSION_ARTIFACTS_UPDATED => 'Session artifacts diperbarui',
            self::DELIVERABLE_UPLOADED => 'Deliverable diupload',
            self::DELIVERABLE_DELETED => 'Deliverable dihapus',
            self::REVIEW_SUBMITTED => 'Review dikirim',
            default => str($eventType)->replace(['_', '-'], ' ')->title()->toString(),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Event Icon Hints (for frontend)
    |--------------------------------------------------------------------------
    */

    public static function eventIcon(string $eventType): string
    {
        return match ($eventType) {
            self::BOOKING_CREATED => 'calendar-plus',
            self::PAYMENT_COMPLETED, self::PAYMENT_EXPIRED => 'credit-card',
            self::EXPERT_CONFIRMED, self::EXPERT_REJECTED => 'user-check',
            self::BOOKING_CANCELLED => 'x-circle',
            self::PREPARATION_UPDATED, self::PREPARATION_SUBMITTED => 'clipboard',
            self::DOCUMENT_UPLOADED, self::DOCUMENT_DELETED => 'file',
            self::SUPPORT_OPENED, self::SUPPORT_NOTE_ADDED, self::SUPPORT_RESOLVED => 'headphones',
            self::RESCHEDULE_REQUESTED, self::RESCHEDULE_APPROVED, self::RESCHEDULE_DECLINED, self::RESCHEDULE_APPLIED => 'refresh-cw',
            self::REFUND_REQUESTED, self::REFUND_APPROVED, self::REFUND_DECLINED, self::REFUND_PROCESSED => 'receipt',
            self::MEETING_STARTED, self::MEETING_LINK_UPDATED, self::MEETING_COMPLETED => 'video',
            self::OUTCOME_PUBLISHED, self::SESSION_ARTIFACTS_UPDATED, self::DELIVERABLE_UPLOADED, self::DELIVERABLE_DELETED => 'file-text',
            self::REVIEW_SUBMITTED => 'star',
            default => 'clock',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Recorder
    |--------------------------------------------------------------------------
    */

    public static function log(
        Appointment|int $appointment,
        string $eventType,
        ?User $actor = null,
        ?string $actorRole = null,
        ?array $metadata = null,
        ?Carbon $occurredAt = null,
    ): AppointmentAuditEvent {
        $appointmentId = $appointment instanceof Appointment ? $appointment->id : $appointment;

        return AppointmentAuditEvent::query()->create([
            'appointment_id' => $appointmentId,
            'event_type' => $eventType,
            'actor_id' => $actor?->id,
            'actor_role' => $actorRole ?? self::resolveActorRole($actor),
            'metadata' => $metadata,
            'occurred_at' => $occurredAt ?? now(),
        ]);
    }

    private static function resolveActorRole(?User $user): ?string
    {
        if ($user === null) {
            return 'system';
        }

        if ($user->hasRole('admin')) {
            return 'admin';
        }

        if ($user->hasRole('expert')) {
            return 'expert';
        }

        return 'user';
    }
}
