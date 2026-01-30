<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /**
     * Display the expert's reviews.
     */
    public function index(Request $request): Response
    {
        $expert = $request->user()->expert;

        $reviews = Review::where('expert_id', $expert->id)
            ->with(['user:id,name,avatar', 'appointment:id,title,skill_id', 'appointment.skill:id,name'])
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->through(fn($review) => [
                'id' => $review->id,
                'user_name' => $review->user->name,
                'user_avatar' => $review->user->avatar 
                    ? "/storage/{$review->user->avatar}" 
                    : null,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'service_title' => $review->appointment?->title,
                'skill_name' => $review->appointment?->skill?->name,
                'created_at' => Carbon::parse($review->created_at)->format('d M Y'),
                'created_at_human' => $review->created_at->diffForHumans(),
            ]);

        // Stats
        $stats = [
            'total' => Review::where('expert_id', $expert->id)->count(),
            'average' => round(Review::where('expert_id', $expert->id)->avg('rating') ?? 0, 1),
            'distribution' => $this->getRatingDistribution($expert->id),
        ];

        return Inertia::render('Expert/Reviews/Index', [
            'reviews' => $reviews,
            'stats' => $stats,
        ]);
    }

    /**
     * Get rating distribution (5 stars to 1 star).
     */
    private function getRatingDistribution(int $expertId): array
    {
        $total = Review::where('expert_id', $expertId)->count();
        
        if ($total === 0) {
            return array_fill(1, 5, ['count' => 0, 'percentage' => 0]);
        }

        $distribution = [];
        for ($i = 5; $i >= 1; $i--) {
            $count = Review::where('expert_id', $expertId)->where('rating', $i)->count();
            $distribution[$i] = [
                'count' => $count,
                'percentage' => round(($count / $total) * 100),
            ];
        }

        return $distribution;
    }
}
