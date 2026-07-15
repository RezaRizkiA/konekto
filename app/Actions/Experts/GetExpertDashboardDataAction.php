<?php

declare(strict_types=1);

namespace App\Actions\Experts;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Http\Resources\Expert\ExpertDashboardRecentAppointmentResource;
use App\Http\Resources\Expert\ExpertDashboardRescheduleRequestResource;
use App\Http\Resources\Expert\ExpertDashboardUpcomingAppointmentResource;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\Expert;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AppointmentWorkflowStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class GetExpertDashboardDataAction
{
    /**
     * @return array<string, mixed>
     */
    public function handle(User $user): array
    {
        $expert = $user->expert;
        abort_unless($expert instanceof Expert, 403);

        $expert->load([
            'consultationPackages' => fn ($query) => $query
                ->active()
                ->withCount('clickLogs')
                ->select(['id', 'expert_id', 'price', 'name', 'tier']),
        ]);
        $activePackages = $expert->consultationPackages;
        $startingPackagePrice = $activePackages->min('price');

        return [
            'expert' => [
                'name' => $user->name,
                'avatar' => $user->avatar ? "/storage/{$user->avatar}" : null,
                'starting_package_price' => $startingPackagePrice !== null
                    ? (float) $startingPackagePrice
                    : null,
                'active_package_count' => $activePackages->count(),
                'rating' => $expert->rating,
                'total_reviews' => $expert->total_reviews,
                'isTrusted' => (bool) $expert->is_trusted,
                'status' => $expert->status?->value,
                'statusLabel' => $expert->status?->label() ?? 'Status belum tersedia',
                'calendar_connected' => (bool) $user->calendar_connected,
            ],
            'stats' => $this->stats($expert),
            'packages' => $activePackages->map(fn ($pkg) => [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'price' => (float) $pkg->price,
                'tier' => $pkg->tier instanceof \App\Enums\PackageTier ? $pkg->tier->value : $pkg->tier,
                'checkout_url' => route('packages.checkout', ['package' => $pkg->id]),
                'clicks_count' => (int) $pkg->click_logs_count,
            ])->toArray(),
            'recentAppointments' => ExpertDashboardRecentAppointmentResource::collection(
                $this->recentAppointments($expert),
            )->resolve(),
            'upcomingAppointments' => ExpertDashboardUpcomingAppointmentResource::collection(
                $this->upcomingAppointments($expert),
            )->resolve(),
            'rescheduleRequests' => ExpertDashboardRescheduleRequestResource::collection(
                $this->pendingRescheduleRequests($expert),
            )->resolve(),
            'earningsSummary' => $this->earningsSummary($expert),
            'completedWithoutDeliverables' => $this->completedWithoutDeliverables($expert),
        ];
    }

    /**
     * @return array<string, int|float|string|null>
     */
    private function stats(Expert $expert): array
    {
        $now = CarbonImmutable::now();

        return [
            'pending_requests' => $this->paidPendingAppointmentQuery($expert)->count(),
            'today_appointments' => Appointment::query()
                ->where('expert_id', $expert->id)
                ->whereDate('appointment_date', $now->toDateString())
                ->whereIn('status', [
                    AppointmentStatus::Confirmed,
                    AppointmentStatus::InProgress,
                ])
                ->count(),
            'month_completed' => Appointment::query()
                ->where('expert_id', $expert->id)
                ->where('status', AppointmentStatus::Completed)
                ->whereBetween('appointment_date', [
                    $now->startOfMonth()->toDateString(),
                    $now->endOfMonth()->toDateString(),
                ])
                ->count(),
            'month_earnings' => Transaction::query()
                ->where('expert_id', $expert->id)
                ->where('payment_status', PaymentStatus::Paid)
                ->whereBetween('paid_at', [$now->startOfMonth(), $now->endOfMonth()])
                ->sum('expert_earning'),
            'total_completed' => $expert->total_appointments,
            'rating' => $expert->rating,
        ];
    }

    /**
     * @return Builder<Appointment>
     */
    private function paidPendingAppointmentQuery(Expert $expert): Builder
    {
        return Appointment::query()
            ->where('expert_id', $expert->id)
            ->where('status', AppointmentStatus::PendingExpert)
            ->whereHas(
                'transaction',
                fn (Builder $query): Builder => $query
                    ->where('payment_status', PaymentStatus::Paid),
            );
    }

    /**
     * @return Collection<int, Appointment>
     */
    private function recentAppointments(Expert $expert): Collection
    {
        return Appointment::query()
            ->where('expert_id', $expert->id)
            ->select([
                'id',
                'user_id',
                'expert_id',
                'consultation_package_id',
                'title',
                'appointment_date',
                'start_time',
                'end_time',
                'status',
                'price',
                'created_at',
            ])
            ->with([
                'user:id,name,avatar',
                'consultationPackage:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }

    /**
     * @return Collection<int, Appointment>
     */
    private function upcomingAppointments(Expert $expert): Collection
    {
        return Appointment::query()
            ->select([
                'id',
                'user_id',
                'expert_id',
                'skill_id',
                'consultation_package_id',
                'title',
                'appointment_date',
                'start_time',
                'end_time',
                'status',
                'meeting_link',
                'meeting_platform',
            ])
            ->where('expert_id', $expert->id)
            ->whereIn('status', [
                AppointmentStatus::Confirmed,
                AppointmentStatus::InProgress,
            ])
            ->where('appointment_date', '>=', now()->subDay()->toDateString())
            ->whereHas(
                'transaction',
                fn (Builder $query): Builder => $query
                    ->where('payment_status', PaymentStatus::Paid),
            )
            ->with([
                'user:id,name,avatar',
                'skill:id,name',
                'consultationPackage:id,name',
                'transaction' => fn ($query) => $query->select([
                    'transactions.id',
                    'transactions.appointment_id',
                    'transactions.payment_status',
                ]),
            ])
            ->withExists([
                'rescheduleRequests as has_active_reschedule_request' => fn (Builder $query): Builder => $query
                    ->whereIn('status', AppointmentWorkflowStatus::activeRequestStatuses()),
            ])
            ->withCount([
                'rescheduleRequests as approved_expert_reschedules_count' => fn (Builder $query): Builder => $query
                    ->where('requested_by_role', 'expert')
                    ->where('status', 'approved'),
            ])
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, AppointmentRescheduleRequest>
     */
    private function pendingRescheduleRequests(Expert $expert): Collection
    {
        return AppointmentRescheduleRequest::query()
            ->select([
                'id',
                'appointment_id',
                'old_appointment_date',
                'old_start_time',
                'old_end_time',
                'requested_appointment_date',
                'requested_start_time',
                'requested_end_time',
                'reason',
                'created_at',
            ])
            ->where('status', 'pending_expert')
            ->where('waiting_on', 'expert')
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->whereHas(
                'appointment',
                fn (Builder $query): Builder => $query->where('expert_id', $expert->id),
            )
            ->with([
                'appointment:id,user_id,skill_id,consultation_package_id,title',
                'appointment.user:id,name,avatar',
                'appointment.skill:id,name',
                'appointment.consultationPackage:id,name',
            ])
            ->latest()
            ->limit(5)
            ->get();
    }

    /**
     * @return array<string, int|float|string|null>
     */
    private function earningsSummary(Expert $expert): array
    {
        $now = CarbonImmutable::now();
        $paidTransactions = Transaction::query()
            ->where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid);

        return [
            'total_earnings' => (clone $paidTransactions)->sum('expert_earning'),
            'pending_balance' => (clone $paidTransactions)
                ->where('payout_status', PayoutStatus::Pending)
                ->sum('expert_earning'),
            'last_7_days' => (clone $paidTransactions)
                ->where('paid_at', '>=', $now->subDays(7))
                ->sum('expert_earning'),
            'this_month' => (clone $paidTransactions)
                ->whereBetween('paid_at', [$now->startOfMonth(), $now->endOfMonth()])
                ->sum('expert_earning'),
            'last_month' => (clone $paidTransactions)
                ->whereBetween('paid_at', [
                    $now->subMonth()->startOfMonth(),
                    $now->subMonth()->endOfMonth(),
                ])
                ->sum('expert_earning'),
        ];
    }

    /**
     * Find the most recent completed appointment that has no deliverables.
     *
     * @return array<string, mixed>|null
     */
    private function completedWithoutDeliverables(Expert $expert): ?array
    {
        $appointment = Appointment::query()
            ->where('expert_id', $expert->id)
            ->where('status', AppointmentStatus::Completed)
            ->whereDoesntHave('deliverables')
            ->with('user:id,name,avatar')
            ->orderByDesc('updated_at')
            ->first();

        if ($appointment === null) {
            return null;
        }

        return [
            'id' => $appointment->id,
            'title' => $appointment->title,
            'user_name' => $appointment->user?->name,
            'user_avatar' => $appointment->user?->avatar
                ? "/storage/{$appointment->user->avatar}"
                : null,
            'show_url' => route('expert.appointments.index'),
        ];
    }
}
