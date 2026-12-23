<?php

namespace App\Filament\Resources\Chapters\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use App\Models\CurriculumSubject;

class ChapterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('curriculum_subject_id')
                    ->label('Grade / Specialization / Subject')
                    ->options(fn() => CurriculumSubject::with([
                        'specialization.grade',
                        'subject',
                    ])->get()->mapWithKeys(fn($item) => [
                        $item->id =>
                        $item->specialization->grade->name_fr
                            . ' - ' . $item->specialization->name_fr
                            . ' - ' . $item->subject->name_fr,
                    ])->all())
                    ->searchable()
                    ->required(),
                Select::make('semester_id')
                    ->label('Semester')
                    ->relationship('semester', 'name_fr')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('name_fr')
                    ->required(),
                TextInput::make('name_ar')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('summary_fr')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('summary_ar')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('position')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
            ]);
    }
}
