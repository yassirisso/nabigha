<?php

namespace App\Filament\Teacher\Resources\Exercises\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExercisesTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('title_fr')
                    ->label('Exercise')
                    ->searchable(),

                TextColumn::make('chapter.name_fr')
                    ->label('Chapter'),

                TextColumn::make('kind')
                    ->badge(),

                TextColumn::make('difficulty')
                    ->badge(),

                TextColumn::make('status')
                    ->badge()
                    ->color(
                        fn(string $state): string =>
                        match ($state) {
                            'draft' => 'gray',
                            'published' => 'success',
                            'pending' => 'warning',
                            'rejected' => 'danger',
                            default => 'gray',
                        }
                    ),

                TextColumn::make('created_at')
                    ->dateTime('d/m/Y')
                    ->sortable(),

            ])

            ->recordActions([
                EditAction::make(),
            ])

            ->defaultSort('created_at', 'desc');
    }
}
