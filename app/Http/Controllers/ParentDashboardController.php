<?php

namespace App\Http\Controllers;

use App\Services\StreakService;
use Illuminate\Http\Request;

class ParentDashboardController extends Controller
{
    public function index(
        Request $request,
        StreakService $streakService
    ) {
        $parent = $request->user();

        abort_unless($parent->role === 'parent', 403);

        $today = now('Africa/Casablanca')->toDateString();

        $children = $parent->children()
            ->where('users.role', 'student')
            ->withCount('exerciseAttempts')
            ->withSum(
                'exerciseAttempts as earned_points',
                'score'
            )
            ->withSum(
                'exerciseAttempts as possible_points',
                'total_points'
            )
            ->with([
                'studentActivities' => fn($query) =>
                $query->where('activity_date', $today),
            ])
            ->get();

        $streaks = [];

        foreach ($children as $child) {

            $streaks[$child->id] =
                $streakService->forStudent($child);
        }

        return view('parent.dashboard', compact(
            'parent',
            'children',
            'streaks'
        ));
    }
}
