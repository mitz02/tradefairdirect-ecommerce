<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\Logistics\LogisticsRating;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LogisticsRatingController extends Controller
{
    /**
     * Display ratings and reviews
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        $logisticsUser = $user->logisticsUser;

        $query = $logisticsUser->ratings()
            ->with(['buyer', 'order'])
            ->latest();

        // Filter by rating
        if ($request->has('rating') && $request->rating) {
            $query->where('rating', $request->rating);
        }

        $ratings = $query->paginate(15);

        // Calculate average rating
        $averageRating = $logisticsUser->ratings()->avg('rating');
        $totalRatings = $logisticsUser->ratings()->count();

        return Inertia::render('logistics/ratings/Index', [
            'ratings' => $ratings,
            'averageRating' => round($averageRating, 1),
            'totalRatings' => $totalRatings,
            'filters' => $request->only(['rating']),
        ]);
    }
}
