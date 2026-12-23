<?php

namespace App\Filament\Resources\Exercises\Schemas;

use App\Models\Question;
use App\Models\AnswerOption;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use App\Models\Exercise;

class ExerciseForm
{
    public static function configure(
        Schema $schema,
        bool $teacherMode = false
    ): Schema {
        return $schema
            ->components([

                // Exercise information
                Section::make('Exercise Information')
                    ->schema([

                        Select::make('chapter_id')
                            ->label('Chapter')
                            ->relationship(
                                name: 'chapter',
                                titleAttribute: 'name_fr',
                                modifyQueryUsing: fn(Builder $query) =>
                                $teacherMode
                                    ? $query->where('status', 'published')
                                    : $query
                            )
                            ->searchable()
                            ->preload()
                            ->required(),

                        ...($teacherMode ? [] : [

                            Select::make('author_id')
                                ->label('Author')
                                ->relationship(
                                    name: 'author',
                                    titleAttribute: 'name',
                                    modifyQueryUsing: fn(Builder $query, ?Exercise $record) =>
                                    $query->whereIn(
                                        'role',
                                        $record?->author?->role === 'ai'
                                            ? ['admin', 'teacher', 'ai']
                                            : ['admin', 'teacher']
                                    )
                                )
                                ->default(fn() => auth()->id())
                                ->disabled(
                                    fn(?Exercise $record): bool =>
                                    $record?->author?->role === 'ai'
                                )
                                ->saved(
                                    fn(?Exercise $record): bool =>
                                    $record?->author?->role !== 'ai'
                                )
                                ->searchable()
                                ->preload()
                                ->required(),
                        ]),

                        TextInput::make('title_fr')
                            ->label('French title')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('title_ar')
                            ->label('Arabic title')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                modifyRuleUsing: fn(Unique $rule, Get $get) =>
                                $rule->where('chapter_id', $get('chapter_id'))
                            ),

                        Select::make('difficulty')
                            ->options([
                                'easy' => 'Easy',
                                'medium' => 'Medium',
                                'hard' => 'Hard',
                            ])
                            ->default('easy')
                            ->required(),

                        Select::make('kind')
                            ->label('Exercise type')
                            ->options([
                                'practice' => 'Practice',
                                'quiz' => 'Quiz',
                                'exam' => 'Exam',
                            ])
                            ->default('practice')
                            ->required(),

                        TextInput::make('duration_minutes')
                            ->label('Duration (minutes)')
                            ->integer()
                            ->minValue(1),

                        Textarea::make('description_fr')
                            ->label('French description')
                            ->rows(4),

                        Textarea::make('description_ar')
                            ->label('Arabic description')
                            ->rows(4),

                        Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'pending' => 'Pending Review',
                                'published' => 'Published',
                                'rejected' => 'Rejected',
                            ])
                            ->default('draft')
                            ->disabled()
                            ->saved(false),
                        Textarea::make('review_note')
                            ->label('Administrator feedback')
                            ->disabled()
                            ->saved(false)
                            ->columnSpanFull(),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // Questions
                Section::make('Questions')
                    ->schema([

                        Repeater::make('questions')
                            ->relationship()
                            ->orderColumn('position')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->collapsible()
                            ->addActionLabel('Add Question')
                            ->rules([
                                fn(): Closure => function (string $attribute, $value, Closure $fail): void {
                                    foreach (array_values($value ?? []) as $index => $question) {
                                        $type = $question['type'] ?? 'mcq';
                                        $options = collect($question['options'] ?? []);
                                        $correct = $options->filter(
                                            fn($option) => (bool) ($option['is_correct'] ?? false)
                                        )->count();
                                        $number = $index + 1;

                                        if (!in_array($type, ['mcq', 'multiple_select', 'true_false'], true)) {
                                            $fail("Question {$number}: invalid question type.");
                                        } elseif ($options->count() < 2) {
                                            $fail("Question {$number}: add at least two answer options.");
                                        } elseif ($type === 'multiple_select' && $correct < 2) {
                                            $fail("Question {$number}: select at least two correct answers.");
                                        } elseif ($type === 'true_false' && ($options->count() !== 2 || $correct !== 1)) {
                                            $fail("Question {$number}: True / False needs exactly two options and one correct answer.");
                                        } elseif ($type === 'true_false' && $options->contains(
                                            fn($option): bool => blank($option['answer_fr'] ?? null) || blank($option['answer_ar'] ?? null)
                                        )) {
                                            $fail("Question {$number}: both fixed answers must have French and Arabic labels. Switch to another type and back to True / False to reset them.");
                                        } elseif ($type === 'mcq' && $correct !== 1) {
                                            $fail("Question {$number}: select exactly one correct answer.");
                                        }
                                    }
                                },
                            ])
                            ->mutateRelationshipDataBeforeFillUsing(
                                function (array $data): array {
                                    return array_merge(
                                        $data,
                                        Question::findOrFail($data['id'])
                                            ->only([
                                                'explanation_fr',
                                                'explanation_ar',
                                            ])
                                    );
                                }
                            )
                            ->schema([

                                Textarea::make('question_fr')
                                    ->label('Question in French')
                                    ->required()
                                    ->rows(3),

                                Textarea::make('question_ar')
                                    ->label('Question in Arabic')
                                    ->required()
                                    ->rows(3),

                                Select::make('type')
                                    ->label('Question type')
                                    ->options([
                                        'mcq' => 'Single Choice (one correct answer)',
                                        'multiple_select' => 'Multiple Correct Answers',
                                        'true_false' => 'True / False',
                                    ])
                                    ->default('mcq')
                                    ->live()
                                    ->helperText(fn(Get $get): string => match ($get('type')) {
                                        'true_false' => 'Choose which of the two fixed answers is correct. Changing to True / False replaces the previous answer choices when saved.',
                                        'multiple_select' => 'Mark at least two correct answers. Students may select several options.',
                                        default => 'Mark exactly one correct answer.',
                                    })
                                    ->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set): void {
                                        if ($state === $old) {
                                            return;
                                        }

                                        if ($state === 'true_false') {
                                            // A relationship repeater uses unique keys for new rows.
                                            // Replace the previous options only in form state; the database
                                            // changes when the teacher saves the exercise.
                                            $set('options', [
                                                (string) Str::uuid() => [
                                                    'answer_fr' => 'Vrai',
                                                    'answer_ar' => 'صحيح',
                                                    'is_correct' => false,
                                                ],
                                                (string) Str::uuid() => [
                                                    'answer_fr' => 'Faux',
                                                    'answer_ar' => 'خطأ',
                                                    'is_correct' => false,
                                                ],
                                            ]);

                                            return;
                                        }

                                        // Preserve option text when switching between choice formats.
                                        // Multiple correct selections cannot carry over into single choice.
                                        if ($state === 'mcq') {
                                            $options = $get('options') ?? [];
                                            $correct = collect($options)->filter(
                                                fn(array $option): bool => (bool) ($option['is_correct'] ?? false)
                                            )->count();

                                            if ($correct > 1) {
                                                foreach ($options as $key => $option) {
                                                    $options[$key]['is_correct'] = false;
                                                }
                                                $set('options', $options);
                                            }
                                        }
                                    })
                                    ->required(),

                                TextInput::make('points')
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),

                                FileUpload::make('image_path')
                                    ->label('Question image')
                                    ->image()
                                    ->acceptedFileTypes([
                                        'image/jpeg',
                                        'image/png',
                                        'image/webp',
                                    ])
                                    ->disk('public')
                                    ->visibility('public')
                                    ->directory('questions')
                                    ->maxSize(2048)
                                    ->preventFilePathTampering()
                                    ->columnSpanFull(),

                                // Answer options
                                Repeater::make('options')
                                    ->relationship()
                                    ->orderColumn('position')
                                    ->defaultItems(4)
                                    ->minItems(2)
                                    ->label(fn(Get $get): string => $get('type') === 'true_false' ? 'Choose the correct answer' : 'Answer options')
                                    ->addable(fn(Get $get): bool => $get('type') !== 'true_false')
                                    ->deletable(fn(Get $get): bool => $get('type') !== 'true_false')
                                    ->reorderable(fn(Get $get): bool => $get('type') !== 'true_false')
                                    ->itemLabel(
                                        fn(array $state): ?string =>
                                        filled($state['answer_fr'] ?? null) && filled($state['answer_ar'] ?? null)
                                            ? $state['answer_fr'] . ' / ' . $state['answer_ar']
                                            : ($state['answer_fr'] ?? null)
                                    )
                                    ->addActionLabel('Add Answer')
                                    ->mutateRelationshipDataBeforeFillUsing(
                                        function (array $data): array {
                                            return array_merge(
                                                $data,
                                                AnswerOption::findOrFail($data['id'])
                                                    ->only(['is_correct'])
                                            );
                                        }
                                    )
                                    ->schema(function (Get $get): array {
                                        $type = $get('type');

                                        $correct = Toggle::make('is_correct')
                                            ->label('Correct answer')
                                            ->default(false)
                                            ->columnSpanFull();

                                        if ($type !== 'multiple_select') {
                                            // In single-choice and true/false, setting a correct
                                            // answer automatically clears the other correct toggle.
                                            $correct->fixIndistinctState();
                                        }

                                        if ($type === 'true_false') {
                                            // These predefined labels are still stored in answer_options.
                                            // The item header displays them; no answer text inputs are shown.
                                            return [
                                                Hidden::make('answer_fr'),
                                                Hidden::make('answer_ar'),
                                                $correct,
                                            ];
                                        }

                                        return [
                                            TextInput::make('answer_fr')
                                                ->label('Answer in French')
                                                ->required(),

                                            TextInput::make('answer_ar')
                                                ->label('Answer in Arabic')
                                                ->required(),

                                            $correct,
                                        ];
                                    })
                                    ->grid(fn(Get $get): array => $get('type') === 'true_false'
                                        ? ['default' => 1, 'md' => 2]
                                        : ['default' => 1])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                Textarea::make('explanation_fr')
                                    ->label('Explanation in French')
                                    ->required()
                                    ->rows(4),

                                Textarea::make('explanation_ar')
                                    ->label('Explanation in Arabic')
                                    ->required()
                                    ->rows(4),

                            ])
                            ->columns(2)
                            ->columnSpanFull(),

                    ])
                    ->columnSpanFull(),

            ]);
    }
}
