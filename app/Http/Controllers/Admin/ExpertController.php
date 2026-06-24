<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpertStatus;
use App\Http\Controllers\Controller;
use App\Models\Expert;
use App\Notifications\ExpertApprovedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpertController extends Controller
{
    /**
     * Display a listing of experts with filters.
     */
    public function index(Request $request): Response
    {
        $query = Expert::with(['user:id,name,email,avatar', 'skills:id,name'])
            ->withMin([
                'consultationPackages as starting_package_price' => fn ($query) => $query->active(),
            ], 'price')
            ->withCount([
                'consultationPackages as active_package_count' => fn ($query) => $query->active(),
            ])
            ->orderBy('created_at', 'desc');

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search by name or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $experts = $query->paginate(15)->through(function ($expert) {
            return [
                'id' => $expert->id,
                'slug' => $expert->slug,
                'name' => $expert->user->name,
                'email' => $expert->user->email,
                'avatar' => $expert->user->avatar
                    ? "/storage/{$expert->user->avatar}"
                    : null,
                'starting_package_price' => $expert->starting_package_price !== null
                    ? (float) $expert->starting_package_price
                    : null,
                'active_package_count' => $expert->active_package_count,
                'status' => $expert->status,
                'is_trusted' => (bool) $expert->is_trusted,
                'total_appointments' => $expert->total_appointments,
                'rating' => $expert->rating,
                'skills' => $expert->skills->pluck('name')->take(3),
                'created_at' => $expert->created_at->format('d M Y'),
            ];
        });

        return Inertia::render('Admin/Experts/Index', [
            'experts' => $experts,
            'filters' => [
                'status' => $request->status,
                'search' => $request->search,
            ],
            'stats' => [
                'total' => Expert::count(),
                'pending' => Expert::where('status', ExpertStatus::Pending)->count(),
                'active' => Expert::where('status', ExpertStatus::Approved)->count(),
                'suspended' => Expert::where('status', ExpertStatus::Suspended)->count(),
            ],
        ]);
    }

    /**
     * Display the expert details.
     */
    public function show(Expert $expert): Response
    {
        $expert->load([
            'user:id,name,email,avatar,phone,email_verified_at',
            'skills:id,name',
            'consultationPackages' => fn ($query) => $query
                ->active()
                ->ordered()
                ->select(['id', 'expert_id', 'name', 'price']),
            'availabilities',
            'reviews' => fn ($q) => $q->with('user:id,name')->latest()->limit(5),
        ]);
        $startingPackagePrice = $expert->consultationPackages->min('price');

        return Inertia::render('Admin/Experts/Show', [
            'expert' => [
                'id' => $expert->id,
                'slug' => $expert->slug,
                'user' => [
                    'name' => $expert->user->name,
                    'email' => $expert->user->email,
                    'avatar' => $expert->user->avatar
                        ? "/storage/{$expert->user->avatar}"
                        : null,
                    'phone' => $expert->user->phone,
                    'email_verified' => ! is_null($expert->user->email_verified_at),
                ],
                'bio' => $expert->bio,
                'starting_package_price' => $startingPackagePrice !== null
                    ? (float) $startingPackagePrice
                    : null,
                'active_package_count' => $expert->consultationPackages->count(),
                'packages' => $expert->consultationPackages->map(fn ($package) => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => $package->price,
                ]),
                'years_of_experience' => $expert->years_of_experience,
                'education' => $expert->education,
                'certifications' => $expert->certifications ?? [],
                'languages' => $expert->languages ?? [],
                'status' => $expert->status,
                'is_trusted' => (bool) $expert->is_trusted,
                'approved_at' => $expert->approved_at?->format('d M Y H:i'),
                'rating' => $expert->rating,
                'total_reviews' => $expert->total_reviews,
                'total_appointments' => $expert->total_appointments,
                'skills' => $expert->skills->pluck('name'),
                'availability' => $expert->availabilities->map(fn ($a) => [
                    'day' => $a->getDayName(),
                    'start' => $a->start_time?->format('H:i'),
                    'end' => $a->end_time?->format('H:i'),
                    'is_available' => $a->is_available,
                ]),
                'created_at' => $expert->created_at->format('d M Y'),
            ],
            'recent_reviews' => $expert->reviews->map(fn ($r) => [
                'rating' => $r->rating,
                'comment' => $r->comment,
                'user_name' => $r->is_anonymous ? 'Anonim' : $r->user->name,
                'created_at' => $r->created_at->diffForHumans(),
            ]),
        ]);
    }

    /**
     * Approve an expert.
     */
    public function approve(Expert $expert): RedirectResponse
    {
        if ($expert->status !== ExpertStatus::Pending) {
            return back()->withErrors(['status' => 'Expert sudah tidak dalam status pending.']);
        }

        $expert->update([
            'status' => ExpertStatus::Approved,
            'is_trusted' => true,
            'approved_at' => now(),
        ]);

        // Send notification
        $expert->user->notify(new ExpertApprovedNotification($expert));

        return back()->with('success', "Expert {$expert->user->name} berhasil disetujui.");
    }

    /**
     * Reject an expert.
     */
    public function reject(Request $request, Expert $expert): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($expert->status !== ExpertStatus::Pending) {
            return back()->withErrors(['status' => 'Expert sudah tidak dalam status pending.']);
        }

        $expert->update([
            'status' => ExpertStatus::Rejected,
            'suspension_reason' => $request->reason,
        ]);

        // TODO: Send rejection notification email

        return back()->with('success', "Expert {$expert->user->name} ditolak.");
    }

    /**
     * Suspend an expert.
     */
    public function suspend(Request $request, Expert $expert): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $expert->update([
            'status' => ExpertStatus::Suspended,
            'suspension_reason' => $request->reason,
            'suspended_at' => now(),
        ]);

        return back()->with('success', "Expert {$expert->user->name} telah disuspend.");
    }

    /**
     * Reactivate a suspended expert.
     */
    public function reactivate(Expert $expert): RedirectResponse
    {
        $expert->update([
            'status' => ExpertStatus::Approved,
            'is_trusted' => true,
            'suspension_reason' => null,
            'suspended_at' => null,
        ]);

        return back()->with('success', "Expert {$expert->user->name} telah diaktifkan kembali.");
    }
}
