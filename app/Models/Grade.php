<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{

    protected $fillable = [
        'grade_number',
        'name_fr',
        'name_ar',
        'stage',
        'slug',
    ];
    
    public function specializations()
    {
        return $this->hasMany(Specialization::class);
    }
}
