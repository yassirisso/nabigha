<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\StreakService;

class StudentDashboardController extends Controller
{
    public function index(
        Request $request,
        StreakService $streakService
    ) {
        $student = $request->user();

        abort_unless($student->role === 'student', 403);

        $stats = $student->exerciseAttempts()
            ->selectRaw('
                COUNT(*) as attempts_count,
                COALESCE(SUM(score), 0) as earned_points,
                COALESCE(SUM(total_points), 0) as possible_points,
                COALESCE(SUM(question_count), 0) as answered_questions
            ')
            ->first();

        $totalAttempts = (int) $stats->attempts_count;
        $totalPoints = (int) $stats->earned_points;
        $answeredQuestions = (int) $stats->answered_questions;

        $successRate = $stats->possible_points > 0
            ? round(
                ($stats->earned_points / $stats->possible_points) * 100
            )
            : 0;

        $attempts = $student->exerciseAttempts()
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate(10);

        $streak = $streakService->forStudent($student);

        $todayActivity = $student->studentActivities()
            ->where('activity_date', now('Africa/Casablanca')->toDateString())
            ->first();

        $quizSecondsToday = $todayActivity->quiz_seconds ?? 0;

        $browsingSecondsToday = $todayActivity->browsing_seconds ?? 0;

        return view('student.dashboard', compact(
            'student',
            'totalAttempts',
            'totalPoints',
            'answeredQuestions',
            'successRate',
            'attempts',
            'streak',
            'quizSecondsToday',
            'browsingSecondsToday'
        ));
    }

    public function showAttempt(Request $request, int $attempt)
    {
        $student = $request->user();

        abort_unless($student->role === 'student', 403);

        $attempt = $student->exerciseAttempts()
            ->with([
                'answers' => fn($query) =>
                $query->orderBy('id')
            ])
            ->findOrFail($attempt);

        return view('student.attempt', compact('attempt'));
    }
}
