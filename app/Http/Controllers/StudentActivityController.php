<?php

namespace App\Http\Controllers;

use App\Models\StudentActivity;
use Illuminate\Http\Request;

class StudentActivityController extends Controller
{
    public function heartbeat(Request $request)
    {
        $student = $request->user();

        abort_unless($student->role === 'student', 403);

        $validated = $request->validate([
            'kind' => ['required', 'in:quiz,browsing'],
        ]);

        $time = now('Africa/Casablanca');

        $slot = intdiv($time->timestamp, 30);

        $activity = StudentActivity::firstOrCreate([
            'student_id' => $student->id,
            'activity_date' => $time->toDateString(),
        ]);

        $column = $validated['kind'] === 'quiz'
            ? 'quiz_seconds'
            : 'browsing_seconds';

        StudentActivity::query()
            ->whereKey($activity->id)
            ->where('last_slot', '<', $slot)
            ->increment($column, 30, [
                'last_slot' => $slot,
            ]);

        return response()->noContent();
    }
}
