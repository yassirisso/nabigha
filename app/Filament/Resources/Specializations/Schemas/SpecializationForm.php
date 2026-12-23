<?php

namespace App\Filament\Resources\Specializations\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;

class SpecializationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('grade_id')
                    ->label('Grade')
                    ->relationship('grade', 'name_fr')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name_fr')
                    ->required(),
                TextInput::make('name_ar')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
            ]);
    }
}
