<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Grade;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use RuntimeException;
use App\Models\Question;
use Illuminate\Support\Collection;

class AiExerciseGenerator
{
    public function __construct(
        private GroqService $groq
    ) {}

    public function generate(
        Chapter $chapter,
        string $difficulty = 'easy',
        int $questionCount = 5
    ): array {
        if ($questionCount < 1 || $questionCount > 5) {
            throw new InvalidArgumentException(
                'Generate between 1 and 5 questions at a time.'
            );
        }

        if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            throw new InvalidArgumentException('Invalid difficulty.');
        }

        $chapter->loadMissing([
            'curriculumSubject.subject',
            'curriculumSubject.specialization',
            'semester',
        ]);

        $subject = $chapter->curriculumSubject->subject;
        $specialization = $chapter->curriculumSubject->specialization;

        $grade = Grade::findOrFail($specialization->grade_id);

        if (blank($chapter->summary_fr) && blank($chapter->summary_ar)) {
            throw new RuntimeException(
                'The chapter must have a curriculum summary.'
            );
        }

        $existingQuestions = Question::query()
            ->whereHas(
                'exercise',
                fn($query) =>
                $query->where('chapter_id', $chapter->id)
            )
            ->latest('id')
            ->get(['question_fr', 'question_ar']);

        $context = [
            'grade' => $grade->name_fr,
            'subject' => $subject->name_fr,
            'semester' => $chapter->semester->name_fr,
            'chapter_fr' => $chapter->name_fr,
            'chapter_ar' => $chapter->name_ar,
            'summary_fr' => $chapter->summary_fr,
            'summary_ar' => $chapter->summary_ar,
            'difficulty' => $difficulty,
            'question_count' => $questionCount,
            'previous_questions' => $existingQuestions
                ->take(15)
                ->map(fn($question) => [
                    'fr' => $question->question_fr,
                    'ar' => $question->question_ar,
                ])
                ->values()
                ->all(),
        ];

        $systemPrompt = <<<'PROMPT'
You are an experienced Moroccan school teacher
creating educational exercises for Nabigha.

Follow the supplied grade and curriculum scope.
Generate content in French and Modern Standard Arabic.
Both language versions must have the same meaning.

Every question must:
- Be a multiple-choice question.
- Have exactly four different answer options.
- Have exactly one correct answer.
- Include a concise explanation in both languages.
- Be appropriate for the requested grade.
- Be solvable without external images or information.

Only cover skills explicitly listed in the chapter summary.
Do not repeat or merely rephrase previous questions.
Use different examples, numbers and scenarios.

Ensure every question has one unambiguous correct answer.
Avoid mathematically equivalent answer options unless
only one satisfies an explicitly stated condition.
For fraction simplification, ask for the irreducible form.

Verify all calculations and correct answers.

Return only the requested structured JSON.
PROMPT;

        $result = $this->groq->generateJson(
            $systemPrompt,
            json_encode(
                $context,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            $this->schema()
        );

        $validated = $this->validate($result, $questionCount);

        $this->ensureUniqueQuestions(
            $validated,
            $existingQuestions
        );

        return $validated;
    }

    private function schema(): array
    {
        $string = ['type' => 'string'];

        $option = $this->objectSchema([
            'answer_fr' => $string,
            'answer_ar' => $string,
            'is_correct' => ['type' => 'boolean'],
        ]);

        $question = $this->objectSchema([
            'question_fr' => $string,
            'question_ar' => $string,
            'explanation_fr' => $string,
            'explanation_ar' => $string,
            'options' => [
                'type' => 'array',
                'items' => $option,
            ],
        ]);

        return $this->objectSchema([
            'title_fr' => $string,
            'title_ar' => $string,
            'description_fr' => $string,
            'description_ar' => $string,
            'duration_minutes' => ['type' => 'integer'],
            'questions' => [
                'type' => 'array',
                'items' => $question,
            ],
        ]);
    }

    private function objectSchema(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    private function validate(
        array $data,
        int $questionCount
    ): array {
        $validated = Validator::make($data, [
            'title_fr' => 'required|string|max:255',
            'title_ar' => 'required|string|max:255',
            'description_fr' => 'required|string|max:2000',
            'description_ar' => 'required|string|max:2000',
            'duration_minutes' => 'required|integer|min:1|max:60',

            'questions' => "required|array|size:{$questionCount}",

            'questions.*.question_fr' => 'required|string',
            'questions.*.question_ar' => 'required|string',
            'questions.*.explanation_fr' => 'required|string',
            'questions.*.explanation_ar' => 'required|string',

            'questions.*.options' => 'required|array|size:4',
            'questions.*.options.*.answer_fr' => 'required|string',
            'questions.*.options.*.answer_ar' => 'required|string',
            'questions.*.options.*.is_correct' => 'required|boolean',
        ])->validate();

        foreach ($validated['questions'] as $question) {
            $correctAnswers = collect($question['options'])
                ->filter(fn($option) => $option['is_correct'] === true)
                ->count();

            if ($correctAnswers !== 1) {
                throw new RuntimeException(
                    'Each question must have exactly one correct answer.'
                );
            }

            foreach (['answer_fr', 'answer_ar'] as $language) {
                $uniqueOptions = collect($question['options'])
                    ->map(fn($option) => mb_strtolower(trim($option[$language])))
                    ->unique()
                    ->count();

                if ($uniqueOptions !== 4) {
                    throw new RuntimeException(
                        'Duplicate answer options detected.'
                    );
                }
            }
        }

        return $validated;
    }

    private function normalizeQuestion(?string $text): string
    {
        $normalized = mb_strtolower(
            trim((string) $text),
            'UTF-8'
        );

        $normalized = preg_replace(
            '/[\s\p{Z}]+/u',
            ' ',
            $normalized
        );

        return trim(
            preg_replace('/[?؟.]+$/u', '', $normalized)
        );
    }

    private function ensureUniqueQuestions(
        array $data,
        Collection $existingQuestions
    ): void {
        $frenchQuestions = $existingQuestions
            ->pluck('question_fr')
            ->map(fn($text) => $this->normalizeQuestion($text))
            ->filter()
            ->flip();

        $arabicQuestions = $existingQuestions
            ->pluck('question_ar')
            ->map(fn($text) => $this->normalizeQuestion($text))
            ->filter()
            ->flip();

        foreach ($data['questions'] as $question) {
            $french = $this->normalizeQuestion(
                $question['question_fr']
            );

            $arabic = $this->normalizeQuestion(
                $question['question_ar']
            );

            if (
                $frenchQuestions->has($french)
                || $arabicQuestions->has($arabic)
            ) {
                throw new RuntimeException(
                    'Duplicate question detected. Generate again.'
                );
            }

            $frenchQuestions->put($french, true);
            $arabicQuestions->put($arabic, true);
        }
    }
}
