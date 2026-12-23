<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;

class ExercisePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->role === 'teacher' ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === 'teacher';
    }

    public function view(User $user, Exercise $exercise): bool
    {
        return $user->role === 'teacher'
            && $exercise->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === 'teacher';
    }

    public function update(User $user, Exercise $exercise): bool
    {
        return $user->role === 'teacher'
            && $exercise->author_id === $user->id
            && in_array(
                $exercise->status,
                ['draft', 'rejected'],
                true
            );
    }

    public function delete(User $user, Exercise $exercise): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Exercise $exercise): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Exercise $exercise): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
