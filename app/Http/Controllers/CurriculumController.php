<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\CurriculumSubject;

class CurriculumController extends Controller
{
    public function index()
    {
        $grades = Grade::orderBy('grade_number')
            ->get()
            ->groupBy(fn(Grade $grade) => match (true) {
                $grade->grade_number <= 6 => 'Primaire',
                $grade->grade_number <= 9 => 'Collège',
                default => 'Lycée',
            });

        return view('curriculum.index', compact('grades'));
    }

    public function showGrade(Grade $grade)
    {
        $grade->load('specializations.subjects');

        return view('curriculum.grade', compact('grade'));
    }

    public function showSubject(
        Grade $grade,
        string $specializationSlug,
        string $subjectSlug
    ) {
        $specialization = $grade->specializations()
            ->where('slug', $specializationSlug)
            ->firstOrFail();

        $curriculum = CurriculumSubject::query()
            ->where('specialization_id', $specialization->id)
            ->whereHas('subject', function ($query) use ($subjectSlug) {
                $query->where('slug', $subjectSlug);
            })
            ->with([
                'subject',
                'chapters' => function ($query) {
                    $query->where('status', 'published')
                        ->orderBy('position')
                        ->with([
                            'semester',
                            'exercises' => function ($query) {
                                $query->where('status', 'published')
                                    ->where('published_at', '<=', now());
                            },
                        ]);
                },
            ])
            ->firstOrFail();

        $semesters = $curriculum->chapters
            ->groupBy('semester_id')
            ->sortBy(
                fn($chapters) =>
                $chapters->first()->semester->number
            );

        return view('curriculum.subject', compact(
            'grade',
            'specialization',
            'curriculum',
            'semesters'
        ));
    }
}
