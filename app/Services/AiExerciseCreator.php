<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiExerciseCreator
{
    public function __construct(
        private AiExerciseGenerator $generator
    ) {}

    public function create(
        Chapter $chapter,
        string $difficulty = 'easy',
        int $questionCount = 5,
        ?string $generationKey = null
    ): Exercise {
        if ($generationKey !== null) {
            $existing = Exercise::where(
                'ai_generation_key',
                $generationKey
            )->first();

            if ($existing) {
                return $existing->load('questions.options');
            }
        }
        $author = User::where('email', 'ai@nabigha.invalid')
            ->where('role', 'ai')
            ->firstOrFail();

        $data = $this->generator->generate(
            $chapter,
            $difficulty,
            $questionCount
        );

        return DB::transaction(function () use (
            $chapter,
            $author,
            $data,
            $difficulty,
            $questionCount,
            $generationKey
        ) {
            $slug = Str::limit(
                Str::slug($data['title_fr']) ?: 'ai-exercise',
                180,
                ''
            ) . '-' . Str::lower((string) Str::ulid());

            $minutesPerQuestion = match ($difficulty) {
                'easy' => 2,
                'medium' => 3,
                'hard' => 4,
            };

            $exercise = Exercise::create([
                'chapter_id' => $chapter->id,
                'author_id' => $author->id,

                'title_fr' => $data['title_fr'],
                'title_ar' => $data['title_ar'],

                'slug' => $slug,

                'description_fr' => $data['description_fr'],
                'description_ar' => $data['description_ar'],

                'difficulty' => $difficulty,
                'kind' => 'practice',
                'status' => 'draft',

                'duration_minutes' => min(
                    $data['duration_minutes'],
                    $questionCount * $minutesPerQuestion
                ),

                'published_at' => null,
                'ai_generation_key' => $generationKey,
                'ai_model' => config('services.groq.model'),
            ]);

            foreach ($data['questions'] as $index => $item) {
                $question = $exercise->questions()->create([
                    'question_fr' => $item['question_fr'],
                    'question_ar' => $item['question_ar'],

                    'type' => 'mcq',

                    'explanation_fr' => $item['explanation_fr'],
                    'explanation_ar' => $item['explanation_ar'],

                    'points' => 1,
                    'position' => $index + 1,
                ]);

                $options = $item['options'];

                shuffle($options);

                foreach ($options as $position => $option) {
                    $question->options()->create([
                        'answer_fr' => $option['answer_fr'],
                        'answer_ar' => $option['answer_ar'],
                        'is_correct' => $option['is_correct'],
                        'position' => $position + 1,
                    ]);
                }
            }

            return $exercise->load('questions.options');
        });
    }
}
