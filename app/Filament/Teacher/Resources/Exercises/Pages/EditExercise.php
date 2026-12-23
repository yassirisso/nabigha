<?php

namespace App\Filament\Teacher\Resources\Exercises\Pages;

use App\Filament\Teacher\Resources\Exercises\ExerciseResource;
use App\Models\Chapter;
use App\Models\Exercise;
use App\Services\ExerciseReviewService;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExercise extends EditRecord
{
    protected static string $resource = ExerciseResource::class;

    protected function getHeaderActions(): array
    {
        return [

            Action::make('submit')
                ->label('Submit for Review')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(
                    'Save your changes before submitting the exercise.'
                )
                ->visible(fn() => in_array(
                    $this->getRecord()->status,
                    ['draft', 'rejected'],
                    true
                ))
                ->action(function () {

                    try {

                        app(ExerciseReviewService::class)->transition(
                            $this->getRecord()->id,
                            auth()->user(),
                            'submit'
                        );
                    } catch (DomainException $exception) {

                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Exercise submitted for review')
                        ->success()
                        ->send();

                    $this->redirect(
                        ExerciseResource::getUrl('index')
                    );
                }),

        ];
    }

    protected function beforeSave(): void
    {
        $exercise = Exercise::query()
            ->lockForUpdate()
            ->findOrFail($this->getRecord()->id);

        abort_unless(
            auth()->user()?->role === 'teacher' &&
                $exercise->author_id === auth()->id() &&
                in_array(
                    $exercise->status,
                    ['draft', 'rejected'],
                    true
                ),
            403
        );
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset(
            $data['author_id'],
            $data['status'],
            $data['published_at'],
            $data['first_published_at'],
            $data['review_note'],
            $data['reviewed_by'],
            $data['reviewed_at'],
            $data['submitted_at']
        );

        abort_unless(
            Chapter::whereKey($data['chapter_id'])
                ->where('status', 'published')
                ->exists(),
            422
        );

        return $data;
    }
}
