<?php

namespace App\Filament\Resources\Exercises\Pages;

use App\Filament\Resources\Exercises\ExerciseResource;
use App\Models\Chapter;
use App\Models\Grade;
use App\Services\AiExerciseCreator;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListExercises extends ListRecords
{
    protected static string $resource = ExerciseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateWithAi')
                ->label('Generate with AI')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->visible(fn() => auth()->user()?->role === 'admin')
                ->modalHeading('Generate exercise with AI')
                ->modalDescription(
                    'Generate a French and Arabic exercise for administrator review.'
                )
                ->modalSubmitActionLabel('Generate draft')
                ->schema([
                    Select::make('chapter_id')
                        ->label('Chapter')
                        ->options(fn() => $this->getAiChapterOptions())
                        ->searchable()
                        ->required(),

                    Select::make('difficulty')
                        ->label('Difficulty')
                        ->options([
                            'easy' => 'Easy',
                            'medium' => 'Medium',
                            'hard' => 'Hard',
                        ])
                        ->default('easy')
                        ->required(),

                    Select::make('question_count')
                        ->label('Number of questions')
                        ->options([
                            1 => '1 question',
                            2 => '2 questions',
                            3 => '3 questions',
                            4 => '4 questions',
                            5 => '5 questions',
                        ])
                        ->default(5)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(
                        auth()->user()?->role === 'admin',
                        403
                    );

                    try {
                        $chapter = Chapter::findOrFail(
                            $data['chapter_id']
                        );

                        $exercise = app(AiExerciseCreator::class)
                            ->create(
                                $chapter,
                                $data['difficulty'],
                                (int) $data['question_count']
                            );

                        Notification::make()
                            ->title('AI exercise generated successfully')
                            ->body('Review the exercise before publishing.')
                            ->success()
                            ->send();

                        $this->redirect(
                            ExerciseResource::getUrl('edit', [
                                'record' => $exercise,
                            ])
                        );
                    } catch (Throwable $exception) {
                        report($exception);

                        Notification::make()
                            ->title('AI generation failed')
                            ->body('Check the Laravel logs and try again.')
                            ->danger()
                            ->send();
                    }
                }),

            CreateAction::make(),
        ];
    }

    private function getAiChapterOptions(): array
    {
        $grades = Grade::pluck('name_fr', 'id');

        return Chapter::with([
            'curriculumSubject.subject',
            'curriculumSubject.specialization',
        ])
            ->orderBy('id')
            ->get()
            ->filter(
                fn($chapter) =>
                filled($chapter->summary_fr)
                    || filled($chapter->summary_ar)
            )
            ->mapWithKeys(function ($chapter) use ($grades) {
                $gradeId = $chapter->curriculumSubject
                    ->specialization->grade_id;

                $grade = $grades[$gradeId] ?? 'Unknown grade';

                $subject = $chapter->curriculumSubject
                    ->subject->name_fr;

                return [
                    $chapter->id =>
                    "{$grade} — {$subject} — {$chapter->name_fr} ({$chapter->status})",
                ];
            })
            ->all();
    }
}
