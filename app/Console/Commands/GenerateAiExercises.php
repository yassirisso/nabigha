<?php

namespace App\Console\Commands;

use App\Models\Chapter;
use App\Models\Exercise;
use App\Services\AiExerciseCreator;
use Illuminate\Console\Command;
use Throwable;

class GenerateAiExercises extends Command
{
    protected $signature = 'nabigha:generate-ai-exercises
        {--dry-run : Preview generation without calling AI}
        {--chapter= : Generate a test draft for a specific chapter}';

    protected $description =
    'Generate daily AI-assisted exercises for Nabigha';

    public function handle(AiExerciseCreator $creator): int
    {
        $date = now('Africa/Casablanca')->toDateString();

        if ($this->option('chapter') !== null) {
            $chapter = Chapter::findOrFail(
                $this->option('chapter')
            );

            $jobs = [
                [
                    'chapter' => $chapter,
                    'key' => "test:{$date}:chapter-{$chapter->id}",
                ],
            ];
        } else {
            $jobs = $this->dailyPlan($date);
        }

        if (empty($jobs)) {
            $this->warn(
                'No eligible published chapters found.'
            );

            return self::SUCCESS;
        }

        $generated = 0;
        $skipped = 0;
        $failed = 0;
        $attempted = false;

        foreach ($jobs as $job) {
            $chapter = $job['chapter'];
            $key = $job['key'];

            $this->info("Chapter: {$chapter->name_fr}");

            if (
                Exercise::where('ai_generation_key', $key)
                ->exists()
            ) {
                $this->warn('Already generated. Skipping.');
                $skipped++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Would generate: {$key}");

                continue;
            }

            // Space out API requests to respect free-tier limits.
            if ($attempted) {
                $this->line('Waiting 65 seconds...');
                sleep(65);
            }

            $attempted = true;

            try {
                $exercise = $creator->create(
                    $chapter,
                    'easy',
                    5,
                    $key
                );

                $this->info(
                    "Generated draft #{$exercise->id}"
                );

                $generated++;
            } catch (Throwable $exception) {
                report($exception);

                $this->error(
                    "Generation failed: {$exception->getMessage()}"
                );

                $failed++;
            }
        }

        $this->newLine();

        $this->table(
            ['Generated', 'Skipped', 'Failed'],
            [[$generated, $skipped, $failed]]
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }

    private function dailyPlan(string $date): array
    {
        $chapters = Chapter::query()
            ->where('status', 'published')

            ->whereHas(
                'curriculumSubject.specialization',
                fn($query) =>
                $query->whereIn('grade_id', [7, 8, 9])
            )

            ->whereHas(
                'curriculumSubject.subject',
                fn($query) =>
                $query->whereIn('slug', [
                    'mathematics',
                    'physics',
                    'svt',
                ])
            )

            ->with([
                'curriculumSubject.specialization',
                'curriculumSubject.subject',
            ])

            ->withMax([
                'exercises as last_ai_generation' =>
                fn($query) =>
                $query->whereHas(
                    'author',
                    fn($author) =>
                    $author->where('role', 'ai')
                ),
            ], 'created_at')

            ->orderBy('position')
            ->orderBy('id')
            ->get()

            ->filter(
                fn($chapter) =>
                filled($chapter->summary_fr)
                    || filled($chapter->summary_ar)
            );

        $groups = $chapters->groupBy(function ($chapter) {
            $gradeId = $chapter->curriculumSubject
                ->specialization->grade_id;

            $subjectId = $chapter->curriculumSubject
                ->subject_id;

            return "{$gradeId}:{$subjectId}";
        });

        $jobs = [];

        foreach ($groups as $group) {
            $chapter = $group
                ->sortBy(
                    fn($chapter) =>
                    $chapter->last_ai_generation ?? ''
                )
                ->first();

            $gradeId = $chapter->curriculumSubject
                ->specialization->grade_id;

            $subjectId = $chapter->curriculumSubject
                ->subject_id;

            $jobs[] = [
                'chapter' => $chapter,
                'key' => "daily:{$date}:grade-{$gradeId}:subject-{$subjectId}",
            ];
        }

        return $jobs;
    }
}
