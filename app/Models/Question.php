<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'exercise_id',
        'question_fr',
        'question_ar',
        'type',
        'explanation_fr',
        'explanation_ar',
        'image_path',
        'points',
        'position',
    ];

    protected $hidden = [
        'explanation_fr',
        'explanation_ar',
    ];

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    public function options()
    {
        return $this->hasMany(AnswerOption::class)
            ->orderBy('position');
    }
}
