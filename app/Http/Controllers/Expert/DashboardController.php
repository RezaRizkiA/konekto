<?php

namespace App\Http\Controllers\Expert;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentRescheduleRequest;
use App\Models\Transaction;
use App\Support\AppointmentSessionWindow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the expert dashboard.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $expert = $user->expert;

        // Get stats
        $stats = $this->getStats($expert);

        // Get incoming/pending appointments
        $pendingAppointments = $this->getPendingAppointments($expert);

        // Get upcoming appointments (confirmed)
        $upcomingAppointments = $this->getUpcomingAppointments($expert);

        $rescheduleRequests = $this->getPendingRescheduleRequests($expert);

        // Get earnings summary (using transactions)
        $earningsSummary = $this->getEarningsSummary($expert);

        return Inertia::render('Experts/Dashboard', [
            'expert' => [
                'name' => $user->name,
                'avatar' => $user->avatar ? "/storage/{$user->avatar}" : null,
                'hourly_rate' => $expert->hourly_rate,
                'rating' => $expert->rating,
                'total_reviews' => $expert->total_reviews,
                'isTrusted' => (bool) $expert->is_trusted,
                'status' => $expert->status?->value,
                'statusLabel' => $expert->status?->label() ?? 'Status belum tersedia',
            ],
            'stats' => $stats,
            'pendingAppointments' => $pendingAppointments,
            'upcomingAppointments' => $upcomingAppointments,
            'rescheduleRequests' => $rescheduleRequests,
            'earningsSummary' => $earningsSummary,
        ]);
    }

    /**
     * Get dashboard stats.
     */
    private function getStats($expert): array
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        // Get month earnings from transactions (net earnings after platform fee)
        $monthEarnings = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->sum('expert_earning');

        return [
            'pending_requests' => Appointment::where('expert_id', $expert->id)
                ->where('status', AppointmentStatus::PendingExpert)
                ->count(),

            'today_appointments' => Appointment::where('expert_id', $expert->id)
                ->whereDate('appointment_date', $now->toDateString())
                ->whereIn('status', [AppointmentStatus::Confirmed, AppointmentStatus::InProgress])
                ->count(),

            'month_completed' => Appointment::where('expert_id', $expert->id)
                ->where('status', AppointmentStatus::Completed)
                ->whereBetween('appointment_date', [$startOfMonth, $endOfMonth])
                ->count(),

            'month_earnings' => $monthEarnings,
            'total_completed' => $expert->total_appointments,
            'rating' => $expert->rating,
        ];
    }

    /**
     * Get pending appointment requests.
     */
    private function getPendingAppointments($expert): array
    {
        return Appointment::where('expert_id', $expert->id)
            ->where('status', AppointmentStatus::PendingExpert)
            ->whereHas('transaction', fn ($query) => $query->where('payment_status', PaymentStatus::Paid))
            ->with(['user:id,name,avatar', 'skill:id,name', 'transaction'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($apt): array {
                $sessionWindow = AppointmentSessionWindow::for($apt);

                return [
                    'id' => $apt->id,
                    'user_name' => $apt->user->name,
                    'user_avatar' => $apt->user->avatar
                        ? "/storage/{$apt->user->avatar}"
                        : null,
                    'skill' => $apt->skill?->name ?? 'Konsultasi Umum',
                    'title' => $apt->title,
                    'appointment_date' => Carbon::parse($apt->appointment_date)->format('d M Y'),
                    'start_time' => Carbon::parse($apt->start_time)->format('H:i'),
                    'end_time' => Carbon::parse($apt->end_time)->format('H:i'),
                    'price' => $apt->price,
                    'created_at' => $apt->created_at->diffForHumans(),
                    'expert_response_state' => $sessionWindow->expertResponseState($apt->status),
                    'detail_url' => route('bookings.show', ['appointment' => $apt->id], false),
                    'chat_url' => route('bookings.show', ['appointment' => $apt->id], false).'#appointment-chat',
                ];
            })
            ->toArray();
    }

    /**
     * Get upcoming confirmed appointments.
     */
    private function getUpcomingAppointments($expert): array
    {
        return Appointment::where('expert_id', $expert->id)
            ->whereIn('status', [AppointmentStatus::Confirmed, AppointmentStatus::InProgress])
            ->where('appointment_date', '>=', Carbon::now()->subDay()->toDateString())
            ->whereHas('transaction', fn ($query) => $query->where('payment_status', PaymentStatus::Paid))
            ->with(['user:id,name,avatar', 'skill:id,name', 'transaction'])
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(function ($apt): array {
                $sessionWindow = AppointmentSessionWindow::for($apt);
                $paymentIsPaid = $apt->transaction?->payment_status === PaymentStatus::Paid;
                $hasActiveRescheduleRequest = $apt->rescheduleRequests()
                    ->whereIn('status', ['open', 'in_review', 'pending_counterparty', 'pending_expert', 'pending_user'])
                    ->exists();
                $approvedExpertReschedules = $apt->rescheduleRequests()
                    ->where('requested_by_role', 'expert')
                    ->where('status', 'approved')
                    ->count();
                $canProposeReschedule = ! $hasActiveRescheduleRequest
                    && $sessionWindow->startsAt->copy()->subDay()->isFuture()
                    && $approvedExpertReschedules < 2
                    && ! $apt->status?->isFinal();
                $rescheduleDisabledReason = null;

                if ($hasActiveRescheduleRequest) {
                    $rescheduleDisabledReason = 'Request reschedule aktif sedang diproses.';
                } elseif ($approvedExpertReschedules >= 2) {
                    $rescheduleDisabledReason = 'Kuota reschedule expert sudah habis.';
                } elseif ($apt->status?->isFinal()) {
                    $rescheduleDisabledReason = 'Booking final tidak bisa di-reschedule.';
                } elseif (! $sessionWindow->startsAt->copy()->subDay()->isFuture()) {
                    $rescheduleDisabledReason = 'Proposal reschedule hanya tersedia maksimal H-24 sebelum sesi. Gunakan chat untuk koordinasi jadwal.';
                }

                return [
                    'id' => $apt->id,
                    'user_name' => $apt->user->name,
                    'user_avatar' => $apt->user->avatar
                        ? "/storage/{$apt->user->avatar}"
                        : null,
                    'skill' => $apt->skill?->name ?? 'Konsultasi Umum',
                    'title' => $apt->title,
                    'appointment_date' => Carbon::parse($apt->appointment_date)->format('d M Y'),
                    'start_time' => Carbon::parse($apt->start_time)->format('H:i'),
                    'end_time' => Carbon::parse($apt->end_time)->format('H:i'),
                    'starts_at' => $sessionWindow->startsAt->toISOString(),
                    'ends_at' => $sessionWindow->endsAt->toISOString(),
                    'server_now' => $sessionWindow->serverNow->toISOString(),
                    'join_available_at' => $sessionWindow->joinAvailableAt->toISOString(),
                    'show_countdown' => $sessionWindow->showCountdown($apt->status),
                    'countdown_target' => $sessionWindow->showCountdown($apt->status)
                        ? $sessionWindow->startsAt->toISOString()
                        : null,
                    'status' => $apt->status?->value,
                    'status_label' => $apt->status?->label(),
                    'meeting_link' => $apt->meeting_link,
                    'meeting_platform' => $apt->meeting_platform?->value,
                    'meeting_platform_label' => $apt->meeting_platform?->label(),
                    'can_join_meeting' => $sessionWindow->canJoin($apt->status, $apt->meeting_link, $paymentIsPaid),
                    'can_manage_meeting_link' => in_array($apt->status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true),
                    'can_complete' => $paymentIsPaid
                        && in_array($apt->status, [AppointmentStatus::Confirmed, AppointmentStatus::InProgress], true)
                        && $sessionWindow->serverNow->greaterThanOrEqualTo($sessionWindow->startsAt),
                    'can_propose_reschedule' => $canProposeReschedule,
                    'reschedule_disabled_reason' => $rescheduleDisabledReason,
                    'detail_url' => route('bookings.show', ['appointment' => $apt->id], false),
                    'chat_url' => route('bookings.show', ['appointment' => $apt->id], false).'#appointment-chat',
                ];
            })
            ->toArray();
    }

    private function getPendingRescheduleRequests($expert): array
    {
        return AppointmentRescheduleRequest::query()
            ->where('status', 'pending_expert')
            ->where('waiting_on', 'expert')
            ->whereHas('appointment', fn ($query) => $query->where('expert_id', $expert->id))
            ->with(['appointment.user:id,name,avatar', 'appointment.skill:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (AppointmentRescheduleRequest $request): array => [
                'id' => $request->id,
                'appointment_id' => $request->appointment_id,
                'user_name' => $request->appointment->user?->name,
                'user_avatar' => $request->appointment->user?->avatar
                    ? "/storage/{$request->appointment->user->avatar}"
                    : null,
                'skill' => $request->appointment->skill?->name ?? 'Konsultasi Umum',
                'title' => $request->appointment->title,
                'current_date' => Carbon::parse($request->old_appointment_date)->format('d M Y'),
                'current_time' => Carbon::parse($request->old_start_time)->format('H:i').' - '.Carbon::parse($request->old_end_time)->format('H:i'),
                'requested_date' => $request->requested_appointment_date?->format('d M Y'),
                'requested_time' => trim(
                    ($request->requested_start_time ? Carbon::parse($request->requested_start_time)->format('H:i') : '').
                    ' - '.
                    ($request->requested_end_time ? Carbon::parse($request->requested_end_time)->format('H:i') : ''),
                    ' -',
                ),
                'reason' => $request->reason,
                'detail_url' => route('bookings.show', ['appointment' => $request->appointment_id], false),
            ])
            ->toArray();
    }

    /**
     * Get earnings summary from transactions.
     */
    private function getEarningsSummary($expert): array
    {
        $now = Carbon::now();

        // Total earnings (all time, paid transactions)
        $totalEarnings = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->sum('expert_earning');

        // Pending balance (paid but not yet paid out)
        $pendingBalance = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->where('payout_status', PayoutStatus::Pending)
            ->sum('expert_earning');

        // Last 7 days
        $last7Days = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->where('paid_at', '>=', $now->copy()->subDays(7))
            ->sum('expert_earning');

        // This month
        $thisMonth = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ])
            ->sum('expert_earning');

        // Last month
        $lastMonth = Transaction::where('expert_id', $expert->id)
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->endOfMonth(),
            ])
            ->sum('expert_earning');

        return [
            'total_earnings' => $totalEarnings,
            'pending_balance' => $pendingBalance,
            'last_7_days' => $last7Days,
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
        ];
    }
}
