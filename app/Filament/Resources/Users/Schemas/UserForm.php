<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('name')
                ->required()
                ->maxLength(80),

            TextInput::make('email')
                ->email()
                ->required()
                ->unique()
                ->maxLength(255),

            TextInput::make('password')
                ->password()
                ->minLength(8)
                ->afterStateHydrated(
                    fn(TextInput $component) =>
                    $component->state(null)
                )
                ->dehydrateStateUsing(
                    fn(string $state): string => Hash::make($state)
                )
                ->saved(fn(?string $state): bool => filled($state))
                ->required(
                    fn(string $operation): bool =>
                    $operation === 'create'
                )
                ->helperText('Leave empty to keep the current password.'),

            Select::make('role')
                ->options([
                    'student' => 'Student',
                    'parent' => 'Parent',
                    'teacher' => 'Teacher',
                ])
                ->default('student')
                ->required()
                ->disabled(
                    fn(string $operation): bool =>
                    $operation === 'edit'
                )
                ->saved(
                    fn(string $operation): bool =>
                    $operation === 'create'
                ),

            Select::make('children')
                ->label('Linked students')
                ->multiple()
                ->relationship(
                    name: 'children',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn(Builder $query) =>
                    $query->where('users.role', 'student')
                )
                ->getOptionLabelFromRecordUsing(
                    fn(User $record): string =>
                    $record->name . ' (' . $record->email . ')'
                )
                ->searchable(['name', 'email'])
                ->visible(
                    fn(?User $record): bool =>
                    $record?->role === 'parent'
                )
                ->helperText('Link only authorized children. Remove a student to revoke access.')
                ->columnSpanFull(),

        ]);
    }
}
