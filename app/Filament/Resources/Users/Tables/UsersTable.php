<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable(),

                TextColumn::make('role')
                    ->badge()
                    ->color(
                        fn(string $state): string =>
                        match ($state) {
                            'student' => 'info',
                            'parent' => 'warning',
                            'teacher' => 'success',
                            default => 'gray',
                        }
                    ),

                TextColumn::make('created_at')
                    ->label('Registration date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

            ])

            ->filters([

                SelectFilter::make('role')
                    ->options([
                        'student' => 'Student',
                        'parent' => 'Parent',
                        'teacher' => 'Teacher',
                    ]),

            ])

            ->recordActions([
                EditAction::make(),
            ])

            ->defaultSort('created_at', 'desc');
    }
}
