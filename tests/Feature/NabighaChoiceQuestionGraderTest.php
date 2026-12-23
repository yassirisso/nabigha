<?php

namespace Tests\Feature;

use App\Models\AnswerOption;
use App\Models\Question;
use App\Support\ChoiceQuestionGrader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NabighaChoiceQuestionGraderTest extends TestCase
{
    private function question(string $type, array $correctFlags): Question
    {
        $question = new Question(['type' => $type, 'points' => 3]);
        $question->forceFill(['id' => 101]);

        $options = new Collection();
        foreach ($correctFlags as $index => $correct) {
            $option = new AnswerOption([
                'answer_fr' => 'Option ' . ($index + 1),
                'answer_ar' => 'الخيار ' . ($index + 1),
                'is_correct' => $correct,
            ]);
            $option->forceFill(['id' => $index + 11, 'question_id' => 101]);
            $options->push($option);
        }
        $question->setRelation('options', $options);
        return $question;
    }

    public function test_existing_single_choice_is_unchanged(): void
    {
        $q = $this->question('mcq', [false, true, false]);
        $result = ChoiceQuestionGrader::grade($q, '12');
        $this->assertTrue($result['is_correct']);
        $this->assertSame(12, $result['selected']->id);
        $this->assertFalse(ChoiceQuestionGrader::grade($q, '11')['is_correct']);
    }

    public function test_true_false_scores_one_correct_option(): void
    {
        $q = $this->question('true_false', [true, false]);
        $this->assertTrue(ChoiceQuestionGrader::grade($q, '11')['is_correct']);
        $this->assertFalse(ChoiceQuestionGrader::grade($q, '12')['is_correct']);
    }

    public function test_multi_select_requires_exact_set_and_stores_readable_snapshot(): void
    {
        $q = $this->question('multiple_select', [true, false, true]);
        $result = ChoiceQuestionGrader::grade($q, ['13', '11']);
        $this->assertTrue($result['is_correct']);
        $this->assertNull($result['selected']->id);
        $this->assertSame('Option 1 · Option 3', $result['selected']->answer_fr);
        $this->assertFalse(ChoiceQuestionGrader::grade($q, ['11'])['is_correct']);
        $this->assertFalse(ChoiceQuestionGrader::grade($q, ['11', '12', '13'])['is_correct']);
    }

    public function test_another_questions_option_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ChoiceQuestionGrader::grade($this->question('mcq', [true, false]), '99');
    }

    public function test_duplicate_ids_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ChoiceQuestionGrader::grade($this->question('multiple_select', [true, true]), ['11', '11']);
    }

    public function test_array_is_rejected_for_single_choice(): void
    {
        $this->expectException(ValidationException::class);
        ChoiceQuestionGrader::grade($this->question('mcq', [true, false]), ['11']);
    }

    public function test_scalar_is_rejected_for_multiple_select(): void
    {
        $this->expectException(ValidationException::class);
        ChoiceQuestionGrader::grade($this->question('multiple_select', [true, true]), '11');
    }
}
