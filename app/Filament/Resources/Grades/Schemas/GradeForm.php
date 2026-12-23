<?php

namespace App\Filament\Resources\Grades\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GradeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('grade_number')
                    ->required()
                    ->numeric(),
                TextInput::make('name_fr')
                    ->required(),
                TextInput::make('name_ar')
                    ->required(),
                TextInput::make('stage')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
            ]);
    }
}
