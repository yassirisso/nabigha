<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseAttempt extends Model
{
    protected $fillable = [
        'student_id',
        'exercise_id',
        'author_id',
        'exercise_title_fr',
        'exercise_title_ar',
        'submission_token',
        'score',
        'total_points',
        'correct_answers',
        'question_count',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function answers()
    {
        return $this->hasMany(AttemptAnswer::class);
    }
}
