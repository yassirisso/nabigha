<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;

class StreakService
{
    public function forStudent(User $student): array
    {
        $timezone = 'Africa/Casablanca';

        $today = CarbonImmutable::now($timezone)
            ->startOfDay();

        $activeDays = [];

        $student->exerciseAttempts()
            ->select(['id', 'completed_at'])
            ->where('completed_at', '<=', now())
            ->chunkById(1000, function ($attempts) use (
                &$activeDays,
                $timezone
            ) {
                foreach ($attempts as $attempt) {

                    $date = $attempt->completed_at
                        ->copy()
                        ->setTimezone($timezone)
                        ->toDateString();

                    $activeDays[$date] = true;
                }
            });

        // Today's activity

        $practicedToday = isset(
            $activeDays[$today->toDateString()]
        );

        // Current streak

        $cursor = $practicedToday
            ? $today
            : $today->subDay();

        $currentStreak = 0;

        while (isset($activeDays[$cursor->toDateString()])) {

            $currentStreak++;

            $cursor = $cursor->subDay();
        }

        // Longest streak

        $longestStreak = 0;
        $runningStreak = 0;
        $previousDay = null;

        ksort($activeDays);

        foreach (array_keys($activeDays) as $date) {

            $day = CarbonImmutable::parse($date, $timezone);

            if (
                $previousDay &&
                $previousDay->addDay()->toDateString() === $date
            ) {
                $runningStreak++;
            } else {
                $runningStreak = 1;
            }

            $longestStreak = max(
                $longestStreak,
                $runningStreak
            );

            $previousDay = $day;
        }

        // Current week

        $week = [];

        $startOfWeek = $today->startOfWeek(
            CarbonImmutable::MONDAY
        );

        $labels = [
            'Lun',
            'Mar',
            'Mer',
            'Jeu',
            'Ven',
            'Sam',
            'Dim'
        ];

        foreach ($labels as $index => $label) {

            $day = $startOfWeek->addDays($index);

            $week[] = [
                'label' => $label,
                'date' => $day->format('d/m'),
                'completed' => isset(
                    $activeDays[$day->toDateString()]
                ),
                'is_today' => $day->isSameDay($today),
            ];
        }

        return [
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'practiced_today' => $practicedToday,
            'week' => $week,
        ];
    }
}
