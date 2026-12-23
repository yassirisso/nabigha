<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    protected $fillable = [
        'chapter_id',
        'author_id',
        'title_fr',
        'title_ar',
        'slug',
        'description_fr',
        'description_ar',
        'difficulty',
        'kind',
        'status',
        'duration_minutes',
        'published_at',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'review_note',
        'first_published_at',
        'ai_generation_key',
        'ai_model',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'first_published_at' => 'datetime',
    ];

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)
            ->orderBy('position');
    }

    public function attempts()
    {
        return $this->hasMany(ExerciseAttempt::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
