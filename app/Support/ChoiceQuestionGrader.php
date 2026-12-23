<?php

namespace App\Support;

use App\Models\Question;
use Illuminate\Validation\ValidationException;

final class ChoiceQuestionGrader
{
    public static function grade(Question $question, mixed $rawAnswer): array
    {
        $type = $question->type === 'multiple_choice' ? 'mcq' : $question->type;
        abort_unless(in_array($type, ['mcq', 'multiple_select', 'true_false'], true), 409);

        $options = $question->options->keyBy(fn ($option) => (string) $option->id);
        $correct = $options->filter(fn ($option) => $option->is_correct)->values();

        abort_unless($options->count() >= 2, 409);
        if ($type === 'multiple_select') {
            abort_unless($correct->count() >= 2, 409);
            if (!is_array($rawAnswer) || !array_is_list($rawAnswer) || count($rawAnswer) < 1 || count($rawAnswer) > $options->count()) {
                self::invalid($question);
            }
            $rawIds = $rawAnswer;
        } else {
            abort_unless($correct->count() === 1, 409);
            if ($type === 'true_false') {
                abort_unless($options->count() === 2, 409);
            }
            $rawIds = [$rawAnswer];
        }

        $ids = [];
        foreach ($rawIds as $rawId) {
            if ((!is_string($rawId) && !is_int($rawId)) ||
                !preg_match('/^[1-9][0-9]*$/D', (string) $rawId)) {
                self::invalid($question);
            }
            $id = (string) $rawId;
            if (!$options->has($id) || in_array($id, $ids, true)) {
                self::invalid($question);
            }
            $ids[] = $id;
        }

        $correctIds = $correct->map(fn ($option) => (string) $option->id)->all();
        sort($ids, SORT_STRING);
        sort($correctIds, SORT_STRING);
        $isCorrect = $ids === $correctIds;

        if ($type !== 'multiple_select') {
            return [
                'question' => $question,
                'selected' => $options->get($ids[0]),
                'correct' => $correct->first(),
                'is_correct' => $isCorrect,
            ];
        }

        // Stable display order; the attempt stores readable bilingual snapshots,
        // not a fake answer option ID for a collection of choices.
        $selected = $options->filter(fn ($option) => in_array((string) $option->id, $ids, true))->values();
        return [
            'question' => $question,
            'selected' => self::snapshot($selected),
            'correct' => self::snapshot($correct),
            'is_correct' => $isCorrect,
        ];
    }

    private static function snapshot($options): object
    {
        return (object) [
            'id' => null,
            'answer_fr' => $options->map(fn ($option) => ($option->answer_fr !== null && $option->answer_fr !== '') ? $option->answer_fr : $option->answer_ar)->implode(' · '),
            'answer_ar' => $options->map(fn ($option) => ($option->answer_ar !== null && $option->answer_ar !== '') ? $option->answer_ar : $option->answer_fr)->implode(' · '),
        ];
    }

    private static function invalid(Question $question): never
    {
        throw ValidationException::withMessages([
            'answers.' . $question->id => 'Sélectionne une réponse valide pour cette question.',
        ]);
    }
}
