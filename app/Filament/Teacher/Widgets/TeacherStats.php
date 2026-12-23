<?php

namespace App\Filament\Teacher\Widgets;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TeacherStats extends BaseWidget
{
    protected function getStats(): array
    {
        $teacher = auth()->user();

        abort_unless($teacher?->role === 'teacher', 403);

        $exercises = Exercise::query()
            ->where('author_id', $teacher->id);

        $totalExercises = (clone $exercises)->count();

        $draftExercises = (clone $exercises)
            ->where('status', 'draft')
            ->count();

        $publishedExercises = (clone $exercises)
            ->where('status', 'published')
            ->count();

        $studentAttempts = ExerciseAttempt::query()
            ->where('author_id', $teacher->id)
            ->count();

        return [

            Stat::make('Total exercises', $totalExercises)
                ->color('primary'),

            Stat::make('Draft exercises', $draftExercises)
                ->color('warning'),

            Stat::make('Published exercises', $publishedExercises)
                ->color('success'),

            Stat::make('Student attempts', $studentAttempts)
                ->description('Recorded quiz attempts'),

        ];
    }
}
