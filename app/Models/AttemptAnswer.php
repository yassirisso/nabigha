<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttemptAnswer extends Model
{
    protected $fillable = [
        'exercise_attempt_id',
        'question_id',
        'answer_option_id',
        'question_fr',
        'question_ar',
        'selected_answer_fr',
        'selected_answer_ar',
        'correct_answer_fr',
        'correct_answer_ar',
        'is_correct',
        'earned_points',
        'possible_points',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function attempt()
    {
        return $this->belongsTo(
            ExerciseAttempt::class,
            'exercise_attempt_id'
        );
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function answerOption()
    {
        return $this->belongsTo(AnswerOption::class);
    }
}
