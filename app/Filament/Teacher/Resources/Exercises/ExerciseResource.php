<?php

namespace App\Filament\Teacher\Resources\Exercises;

use App\Filament\Teacher\Resources\Exercises\Pages\CreateExercise;
use App\Filament\Teacher\Resources\Exercises\Pages\EditExercise;
use App\Filament\Teacher\Resources\Exercises\Pages\ListExercises;
use App\Filament\Teacher\Resources\Exercises\Schemas\ExerciseForm;
use App\Filament\Teacher\Resources\Exercises\Tables\ExercisesTable;
use App\Models\Exercise;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExerciseResource extends Resource
{
    protected static ?string $model = Exercise::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ExerciseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExercisesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExercises::route('/'),
            'create' => CreateExercise::route('/create'),
            'edit' => EditExercise::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('author_id', auth()->id());
    }

    public static function getNavigationLabel(): string
    {
        return 'My Exercises';
    }
}
