<?php

namespace App\Filament\Teacher\Resources\Exercises\Pages;

use App\Filament\Teacher\Resources\Exercises\ExerciseResource;
use App\Models\Chapter;
use App\Models\Exercise;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExercise extends CreateRecord
{
    protected static string $resource = ExerciseResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(auth()->user()?->role === 'teacher', 403);

        abort_unless(
            Chapter::whereKey($data['chapter_id'])
                ->where('status', 'published')
                ->exists(),
            422
        );

        $data['author_id'] = auth()->id();
        $data['status'] = 'draft';
        $data['published_at'] = null;

        return Exercise::create($data);
    }
}
