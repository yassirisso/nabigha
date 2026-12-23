<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExerciseReviewService
{
    public function transition(
        int $id,
        User $actor,
        string $action,
        ?string $note = null
    ): void {

        DB::transaction(function () use (
            $id,
            $actor,
            $action,
            $note
        ) {

            $exercise = Exercise::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($action === 'submit') {

                abort_unless(
                    $actor->role === 'teacher' &&
                        $exercise->author_id === $actor->id,
                    403
                );

                if (!in_array(
                    $exercise->status,
                    ['draft', 'rejected'],
                    true
                )) {
                    throw new DomainException(
                        'This exercise cannot be submitted.'
                    );
                }

                $this->validateContent($exercise);

                $exercise->update([
                    'status' => 'pending',
                    'submitted_at' => now(),
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'review_note' => null,
                ]);

                return;
            }

            abort_unless($actor->role === 'admin', 403);

            if ($action === 'approve') {

                $allowed = $exercise->status === 'pending'
                    || (
                        $exercise->status === 'draft' &&
                        in_array($exercise->author?->role, ['admin', 'ai'], true)
                    );

                if (!$allowed) {
                    throw new DomainException(
                        'This exercise is not ready for approval.'
                    );
                }

                $this->validateContent($exercise);

                $exercise->update([
                    'status' => 'published',
                    'published_at' => now(),
                    'first_published_at' =>
                    $exercise->first_published_at ?? now(),
                    'reviewed_at' => now(),
                    'reviewed_by' => $actor->id,
                    'review_note' => null,
                ]);

                return;
            }

            if ($action === 'reject') {

                if ($exercise->status !== 'pending') {
                    throw new DomainException(
                        'Only pending exercises can be rejected.'
                    );
                }

                if (blank($note)) {
                    throw new DomainException(
                        'Please provide a rejection reason.'
                    );
                }

                $exercise->update([
                    'status' => 'rejected',
                    'reviewed_at' => now(),
                    'reviewed_by' => $actor->id,
                    'review_note' => $note,
                    'published_at' => null,
                ]);

                return;
            }

            if ($action === 'unpublish') {

                if ($exercise->status !== 'published') {
                    throw new DomainException(
                        'This exercise is not published.'
                    );
                }

                $exercise->update([
                    'status' => 'draft',
                    'published_at' => null,
                ]);

                return;
            }

            throw new DomainException('Invalid review action.');
        });
    }

    private function validateContent(Exercise $exercise): void
    {
        $exercise->load(['chapter', 'questions.options']);

        if ($exercise->chapter?->status !== 'published') {
            throw new DomainException(
                'The chapter must be published first.'
            );
        }

        if (
            blank($exercise->title_fr) ||
            blank($exercise->title_ar) ||
            $exercise->questions->isEmpty()
        ) {
            throw new DomainException(
                'Add both titles and at least one question.'
            );
        }

        foreach ($exercise->questions as $question) {

            if (
                $question->type !== 'mcq' ||
                $question->points < 1 ||
                blank($question->question_fr) ||
                blank($question->question_ar) ||
                blank($question->explanation_fr) ||
                blank($question->explanation_ar) ||
                $question->options->count() < 2 ||
                $question->options->where('is_correct', true)->count() !== 1
            ) {
                throw new DomainException(
                    'Check all questions, answers, points and explanations.'
                );
            }

            foreach ($question->options as $option) {

                if (
                    blank($option->answer_fr) ||
                    blank($option->answer_ar)
                ) {
                    throw new DomainException(
                        'Every answer must contain French and Arabic text.'
                    );
                }
            }
        }
    }
}
