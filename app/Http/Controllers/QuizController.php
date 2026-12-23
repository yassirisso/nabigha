<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\ExerciseAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuizController extends Controller
{
    private function publishedExercise(int $id): Exercise
    {
        return Exercise::query()
            ->where('status', 'published')
            ->where('published_at', '<=', now())
            ->whereHas('chapter', function ($query) {
                $query->where('status', 'published');
            })
            ->findOrFail($id);
    }

    public function show(Request $request, int $exercise)
    {
        $exercise = $this->publishedExercise($exercise);

        $exercise->load([
            'questions:id,exercise_id,question_fr,question_ar,image_path,points,position,type',
            'questions.options:id,question_id,answer_fr,answer_ar,position',
        ]);

        abort_if($exercise->questions->isEmpty(), 404);

        $submissionToken = null;

        if ($request->user()?->role === 'student') {

            $submissionToken = (string) Str::uuid();

            $request->session()->put(
                'quiz_tokens.' . $exercise->id,
                [
                    'token' => $submissionToken,
                    'student_id' => $request->user()->id,
                    'expires_at' => now()->addHours(4)->timestamp,
                ]
            );
        }

        return view('quiz.show', compact(
            'exercise',
            'submissionToken'
        ));
    }

    public function check(Request $request, int $exercise)
    {
        $exercise = $this->publishedExercise($exercise);
        $exercise->load('questions.options');
        abort_if($exercise->questions->isEmpty(), 404);

        $validated = $request->validate([
            'answers' => ['required', 'array'],
        ]);
        $answers = $validated['answers'];

        if (count($answers) !== $exercise->questions->count()) {
            throw ValidationException::withMessages([
                'answers' => 'Veuillez répondre à toutes les questions.',
            ]);
        }

        $score = 0;
        $totalPoints = 0;
        $results = [];

        foreach ($exercise->questions as $question) {
            $result = \App\Support\ChoiceQuestionGrader::grade(
                $question,
                $answers[$question->id] ?? null
            );
            $totalPoints += $question->points;
            if ($result['is_correct']) {
                $score += $question->points;
            }
            $results[] = $result;
        }

        $percentage = $totalPoints > 0
            ? round(($score / $totalPoints) * 100)
            : 0;

        $this->saveStudentAttempt(
            $request,
            $exercise,
            $results,
            $score,
            $totalPoints
        );

        return view('quiz.result', compact(
            'exercise',
            'score',
            'totalPoints',
            'percentage',
            'results'
        ));
    }


    private function saveStudentAttempt(
        Request $request,
        Exercise $exercise,
        array $results,
        int $score,
        int $totalPoints
    ): void {

        $student = $request->user();

        if (!$student || $student->role !== 'student') {
            return;
        }

        $validated = $request->validate([
            'submission_token' => ['required', 'uuid'],
        ]);

        $token = $validated['submission_token'];

        $sessionKey = 'quiz_tokens.' . $exercise->id;

        $issued = $request->session()->get($sessionKey);

        if (
            !is_array($issued) ||
            $issued['student_id'] !== $student->id ||
            $issued['expires_at'] < now()->timestamp ||
            !hash_equals($issued['token'], $token)
        ) {
            throw ValidationException::withMessages([
                'answers' => 'Cette session a expiré. Veuillez recommencer le quiz.',
            ]);
        }

        DB::transaction(function () use (
            $student,
            $exercise,
            $results,
            $score,
            $totalPoints,
            $token
        ) {

            $attempt = ExerciseAttempt::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'submission_token' => $token,
                ],
                [
                    'exercise_id' => $exercise->id,
                    'author_id' => $exercise->author_id,

                    'exercise_title_fr' => $exercise->title_fr,
                    'exercise_title_ar' => $exercise->title_ar,

                    'score' => $score,
                    'total_points' => $totalPoints,

                    'correct_answers' => count(array_filter(
                        $results,
                        fn($result) => $result['is_correct']
                    )),

                    'question_count' => count($results),
                    'completed_at' => now(),
                ]
            );

            if (!$attempt->wasRecentlyCreated) {
                throw ValidationException::withMessages([
                    'answers' => 'Ce quiz a déjà été enregistré.',
                ]);
            }

            foreach ($results as $result) {

                $question = $result['question'];
                $selected = $result['selected'];
                $correct = $result['correct'];

                $attempt->answers()->create([

                    'question_id' => $question->id,
                    'answer_option_id' => $selected->id,

                    'question_fr' => $question->question_fr,
                    'question_ar' => $question->question_ar,

                    'selected_answer_fr' => $selected->answer_fr,
                    'selected_answer_ar' => $selected->answer_ar,

                    'correct_answer_fr' => $correct->answer_fr,
                    'correct_answer_ar' => $correct->answer_ar,

                    'is_correct' => $result['is_correct'],

                    'earned_points' => $result['is_correct']
                        ? $question->points
                        : 0,

                    'possible_points' => $question->points,
                ]);
            }
        });

        $request->session()->forget($sessionKey);
    }
}
