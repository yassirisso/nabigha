<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    protected $fillable = [
        'curriculum_subject_id',
        'semester_id',
        'name_fr',
        'name_ar',
        'slug',
        'summary_fr',
        'summary_ar',
        'position',
        'status',
    ];

    public function curriculumSubject()
    {
        return $this->belongsTo(CurriculumSubject::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function exercises()
    {
        return $this->hasMany(Exercise::class);
    }
}
