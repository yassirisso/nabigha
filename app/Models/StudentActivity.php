<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentActivity extends Model
{
    protected $fillable = [
        'student_id',
        'activity_date',
        'quiz_seconds',
        'browsing_seconds',
        'last_slot',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
