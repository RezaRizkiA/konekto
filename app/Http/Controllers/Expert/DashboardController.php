<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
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

        // Get recent earnings
        $recentEarnings = $this->getRecentEarnings($expert);

        return Inertia::render('Expert/Dashboard', [
            'expert' => [
                'name' => $user->name,
                'avatar' => $user->avatar ? "/storage/{$user->avatar}" : null,
                'hourly_rate' => $expert->hourly_rate,
                'rating' => $expert->rating,
                'total_reviews' => $expert->total_reviews,
                'is_verified' => $expert->is_verified,
                'status' => $expert->status,
            ],
            'stats' => $stats,
            'pendingAppointments' => $pendingAppointments,
            'upcomingAppointments' => $upcomingAppointments,
            'recentEarnings' => $recentEarnings,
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

        return [
            'pending_requests' => Appointment::where('expert_id', $expert->id)
                ->where('status', 'pending')
                ->count(),

            'today_appointments' => Appointment::where('expert_id', $expert->id)
                ->whereDate('appointment_date', $now->toDateString())
                ->whereIn('status', ['confirmed', 'in_progress'])
                ->count(),

            'month_completed' => Appointment::where('expert_id', $expert->id)
                ->where('status', 'completed')
                ->whereBetween('appointment_date', [$startOfMonth, $endOfMonth])
                ->count(),

            'month_earnings' => Appointment::where('expert_id', $expert->id)
                ->where('status', 'completed')
                ->whereBetween('appointment_date', [$startOfMonth, $endOfMonth])
                ->sum('total_price'),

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
            ->where('status', 'pending')
            ->with(['user:id,name,avatar', 'skill:id,name'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(fn($apt) => [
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
                'total_price' => $apt->total_price,
                'created_at' => $apt->created_at->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Get upcoming confirmed appointments.
     */
    private function getUpcomingAppointments($expert): array
    {
        return Appointment::where('expert_id', $expert->id)
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where('appointment_date', '>=', Carbon::now()->toDateString())
            ->with(['user:id,name,avatar', 'skill:id,name'])
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(fn($apt) => [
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
                'status' => $apt->status,
                'meeting_url' => $apt->meeting_url,
            ])
            ->toArray();
    }

    /**
     * Get recent earnings summary.
     */
    private function getRecentEarnings($expert): array
    {
        $now = Carbon::now();
        
        // Last 7 days
        $last7Days = Appointment::where('expert_id', $expert->id)
            ->where('status', 'completed')
            ->where('appointment_date', '>=', $now->copy()->subDays(7))
            ->sum('total_price');

        // This month
        $thisMonth = Appointment::where('expert_id', $expert->id)
            ->where('status', 'completed')
            ->whereBetween('appointment_date', [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth()
            ])
            ->sum('total_price');

        // Last month
        $lastMonth = Appointment::where('expert_id', $expert->id)
            ->where('status', 'completed')
            ->whereBetween('appointment_date', [
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->endOfMonth()
            ])
            ->sum('total_price');

        return [
            'last_7_days' => $last7Days,
            'this_month' => $thisMonth,
            'last_month' => $lastMonth,
        ];
    }
}
