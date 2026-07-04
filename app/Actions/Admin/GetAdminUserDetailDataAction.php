<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Models\AdminUserAuditEvent;
use App\Models\Appointment;
use App\Models\AppointmentSupportCase;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;

final class GetAdminUserDetailDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(User $user): array
    {
        $user->load('roles:id,name');

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status?->value ?? (string) $user->status,
                'roles' => $user->roles->pluck('name')->values(),
                'emailVerifiedAt' => $user->email_verified_at?->format('d M Y H:i'),
                'lastLoginAt' => $user->last_login_at?->format('d M Y H:i'),
                'createdAt' => $user->created_at?->format('d M Y H:i'),
                'deletedAt' => $user->deleted_at?->format('d M Y H:i'),
                'inactiveAt' => $user->inactive_at?->format('d M Y H:i'),
                'suspendedAt' => $user->suspended_at?->format('d M Y H:i'),
                'suspensionReason' => $user->suspension_reason,
                'bannedAt' => $user->banned_at?->format('d M Y H:i'),
                'bannedReason' => $user->banned_reason,
                'timezone' => $user->timezone,
                'locale' => in_array($user->locale, ['id', 'en'], true) ? $user->locale : 'id',
            ],
            'counts' => [
                'appointments' => $user->appointments()->count(),
                'transactions' => $user->transactions()->count(),
                'reviews' => $user->reviews()->count(),
                'supportCases' => AppointmentSupportCase::query()->where('user_id', $user->id)->count(),
                'auditEvents' => $user->adminAuditEvents()->count(),
            ],
            'recentAppointments' => $this->appointments($user),
            'recentTransactions' => $this->transactions($user),
            'recentReviews' => $this->reviews($user),
            'supportCases' => $this->supportCases($user),
            'auditEvents' => $this->auditEvents($user),
            'localeOptions' => [
                ['value' => 'id', 'label' => 'Indonesia'],
                ['value' => 'en', 'label' => 'English'],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function appointments(User $user): array
    {
        return Appointment::query()
            ->select(['id', 'user_id', 'expert_id', 'title', 'appointment_date', 'start_time', 'status', 'price', 'currency', 'created_at'])
            ->with(['expert:id,user_id', 'expert.user:id,name'])
            ->where('user_id', $user->id)
            ->latest('appointment_date')
            ->limit(5)
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'bookingCode' => $appointment->bookingCode(),
                'title' => $appointment->title,
                'expertName' => $appointment->expert?->user?->name,
                'appointmentDate' => $appointment->appointment_date?->format('d M Y'),
                'startTime' => $appointment->start_time,
                'status' => $appointment->status?->value,
                'price' => (float) $appointment->price,
                'currency' => $appointment->currency,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function transactions(User $user): array
    {
        return Transaction::query()
            ->select(['id', 'appointment_id', 'user_id', 'amount', 'currency', 'payment_status', 'payment_gateway', 'paid_at', 'created_at'])
            ->with('appointment:id,title')
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'appointmentId' => $transaction->appointment_id,
                'appointmentTitle' => $transaction->appointment?->title,
                'amount' => (float) $transaction->amount,
                'currency' => $transaction->currency,
                'paymentStatus' => $transaction->payment_status?->value,
                'paymentGateway' => $transaction->payment_gateway,
                'paidAt' => $transaction->paid_at?->format('d M Y H:i'),
                'createdAt' => $transaction->created_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reviews(User $user): array
    {
        return Review::query()
            ->select(['id', 'appointment_id', 'user_id', 'expert_id', 'rating', 'comment', 'is_published', 'created_at'])
            ->with(['expert:id,user_id', 'expert.user:id,name'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Review $review): array => [
                'id' => $review->id,
                'expertName' => $review->expert?->user?->name,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'isPublished' => (bool) $review->is_published,
                'createdAt' => $review->created_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function supportCases(User $user): array
    {
        return AppointmentSupportCase::query()
            ->select(['id', 'appointment_id', 'user_id', 'type', 'status', 'subject', 'created_at', 'resolved_at'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(fn (AppointmentSupportCase $supportCase): array => [
                'id' => $supportCase->id,
                'appointmentId' => $supportCase->appointment_id,
                'type' => $supportCase->type,
                'status' => $supportCase->status,
                'subject' => $supportCase->subject,
                'createdAt' => $supportCase->created_at?->format('d M Y H:i'),
                'resolvedAt' => $supportCase->resolved_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function auditEvents(User $user): array
    {
        return AdminUserAuditEvent::query()
            ->select(['id', 'actor_id', 'target_user_id', 'action', 'reason', 'metadata', 'occurred_at'])
            ->with('actor:id,name,email')
            ->where('target_user_id', $user->id)
            ->latest('occurred_at')
            ->limit(20)
            ->get()
            ->map(fn (AdminUserAuditEvent $event): array => [
                'id' => $event->id,
                'action' => $event->action,
                'reason' => $event->reason,
                'actorName' => $event->actor?->name ?? (string) data_get($event->metadata, 'actor_snapshot.name', 'System'),
                'actorEmail' => $event->actor?->email ?? data_get($event->metadata, 'actor_snapshot.email'),
                'occurredAt' => $event->occurred_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();
    }
}
