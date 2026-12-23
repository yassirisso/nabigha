<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialization extends Model
{
    protected $fillable = [
        'grade_id',
        'name_fr',
        'name_ar',
        'slug',
    ];

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(
            Subject::class,
            'curriculum_subjects'
        )->withTimestamps();
    }
}
