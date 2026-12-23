<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->role === 'admin',
            'teacher' => $this->role === 'teacher',
            default => false,
        };
    }

    public function exercises()
    {
        return $this->hasMany(Exercise::class, 'author_id');
    }

    public function exerciseAttempts()
    {
        return $this->hasMany(
            ExerciseAttempt::class,
            'student_id'
        );
    }

    public function studentActivities()
    {
        return $this->hasMany(
            StudentActivity::class,
            'student_id'
        );
    }

    public function children()
    {
        return $this->belongsToMany(
            User::class,
            'parent_student_links',
            'parent_id',
            'student_id'
        )->withTimestamps();
    }

    public function parents()
    {
        return $this->belongsToMany(
            User::class,
            'parent_student_links',
            'student_id',
            'parent_id'
        )->withTimestamps();
    }
}
