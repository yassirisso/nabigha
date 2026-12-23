<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = [
        'name_fr',
        'name_ar',
        'slug',
        'icon',
        'color',
    ];

    public function specializations()
    {
        return $this->belongsToMany(
            Specialization::class,
            'curriculum_subjects'
        )->withTimestamps();
    }
}
