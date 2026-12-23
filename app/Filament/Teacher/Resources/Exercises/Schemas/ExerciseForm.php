<?php

namespace App\Filament\Teacher\Resources\Exercises\Schemas;

use App\Filament\Resources\Exercises\Schemas\ExerciseForm as SharedExerciseForm;
use Filament\Schemas\Schema;

class ExerciseForm
{
    public static function configure(Schema $schema): Schema
    {
        return SharedExerciseForm::configure(
            $schema,
            teacherMode: true
        );
    }
}
