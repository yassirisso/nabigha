<?php

namespace App\Filament\Resources\CurriculumSubjects\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use App\Models\Specialization;

class CurriculumSubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('specialization_id')
                    ->label('Grade / Specialization')
                    ->options(fn() => Specialization::with('grade')
                        ->get()
                        ->mapWithKeys(fn($item) => [
                            $item->id => $item->grade->name_fr
                                . ' - ' . $item->name_fr,
                        ])->all())
                    ->searchable()
                    ->required(),
                Select::make('subject_id')
                    ->label('Subject')
                    ->relationship('subject', 'name_fr')
                    ->searchable()
                    ->preload()
                    ->required(),
            ]);
    }
}
