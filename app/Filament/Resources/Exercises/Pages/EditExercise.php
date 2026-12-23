<?php

namespace App\Filament\Resources\Exercises\Pages;

use App\Filament\Resources\Exercises\ExerciseResource;
use App\Models\Exercise;
use App\Services\ExerciseReviewService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditExercise extends EditRecord
{
    protected static string $resource = ExerciseResource::class;

    protected function getHeaderActions(): array
    {
        return [

            Action::make('approve')
                ->label('Approve & Publish')
                ->color('success')
                ->visible(
                    fn() =>
                    $this->getRecord()->status === 'pending'
                        || (
                            $this->getRecord()->status === 'draft' &&
                            in_array(
                                $this->getRecord()->author?->role,
                                ['admin', 'ai'],
                                true
                            )
                        )
                )
                ->requiresConfirmation()
                ->modalDescription(
                    'Approve the saved version of this exercise.'
                )
                ->action(
                    fn() =>
                    $this->reviewAction(
                        'approve',
                        'Exercise published successfully'
                    )
                ),

            Action::make('reject')
                ->label('Reject')
                ->color('danger')
                ->visible(
                    fn() =>
                    $this->getRecord()->status === 'pending'
                )
                ->schema([
                    Textarea::make('review_note')
                        ->label('Rejection reason')
                        ->required()
                        ->maxLength(1000),
                ])
                ->action(
                    fn(array $data) =>
                    $this->reviewAction(
                        'reject',
                        'Exercise returned for revision',
                        $data['review_note']
                    )
                ),

            Action::make('unpublish')
                ->label('Return to Draft')
                ->color('warning')
                ->visible(
                    fn() =>
                    $this->getRecord()->status === 'published'
                )
                ->requiresConfirmation()
                ->action(
                    fn() =>
                    $this->reviewAction(
                        'unpublish',
                        'Exercise returned to draft'
                    )
                ),

        ];
    }

    private function reviewAction(
        string $action,
        string $message,
        ?string $note = null
    ): void {

        try {

            app(ExerciseReviewService::class)->transition(
                $this->getRecord()->id,
                auth()->user(),
                $action,
                $note
            );
        } catch (DomainException $exception) {

            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title($message)
            ->success()
            ->send();

        $this->redirect(
            ExerciseResource::getUrl('index')
        );
    }

    protected function beforeSave(): void
    {
        $exercise = Exercise::query()
            ->lockForUpdate()
            ->findOrFail($this->getRecord()->id);

        abort_unless(
            auth()->user()?->role === 'admin' &&
                in_array(
                    $exercise->status,
                    ['draft', 'rejected'],
                    true
                ),
            403
        );
    }
}
