@extends('layouts.student')

@section('title', $curriculum->subject->name_fr . ' - Nabigha')

@section('content')
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="{{ route('curriculum.home') }}#niveaux">Niveaux scolaires</a><span aria-hidden="true">/</span>
        <a href="{{ route('curriculum.grade', $grade->slug) }}">{{ $grade->name_fr }}</a><span aria-hidden="true">/</span>
        <span aria-current="page">{{ $curriculum->subject->name_fr }}</span>
    </nav>
    <section class="page-heading">
        <h1>{{ $curriculum->subject->name_fr }}</h1>
        <p>{{ $grade->name_fr }} — {{ $specialization->name_fr }}</p>
        <p class="arabic" lang="ar" dir="rtl">{{ $curriculum->subject->name_ar }}</p>
    </section>

    @forelse ($semesters as $chapters)
        <section style="margin-bottom: 30px;">
            <h2 class="semester-heading">{{ $chapters->first()->semester->name_fr }}</h2>
            @foreach ($chapters as $chapter)
                <article class="chapter-card">
                    <h3 class="chapter-title">{{ $chapter->name_fr }}</h3>
                    <p class="arabic" lang="ar" dir="rtl">{{ $chapter->name_ar }}</p>
                    @forelse ($chapter->exercises as $exercise)
                        <div class="exercise-entry">
                            <div class="exercise-copy">
                                <h3>{{ $exercise->title_fr }}</h3>
                                <p class="arabic" lang="ar" dir="rtl">{{ $exercise->title_ar }}</p>
                                @if (filled($exercise->description_fr))<p>{{ $exercise->description_fr }}</p>@endif
                                <div class="exercise-meta">
                                    <span class="meta-tag">{{ match ($exercise->kind) { 'practice' => 'Entraînement', 'quiz' => 'Quiz', 'exam' => 'Examen', default => $exercise->kind } }}</span>
                                    <span>{{ match ($exercise->difficulty) { 'easy' => 'Facile', 'medium' => 'Intermédiaire', 'hard' => 'Difficile', default => $exercise->difficulty } }}</span>
                                    @if ($exercise->duration_minutes)<span>· {{ $exercise->duration_minutes }} min</span>@endif
                                </div>
                            </div>
                            <a class="button" href="{{ route('quiz.show', $exercise->id) }}">Commencer <span aria-hidden="true">→</span></a>
                        </div>
                    @empty
                        <p>Aucun exercice disponible.</p>
                    @endforelse
                </article>
            @endforeach
        </section>
    @empty
        <div class="card"><h3>Les exercices arrivent bientôt !</h3><p>Aucun chapitre publié pour cette matière.</p></div>
    @endforelse
@endsection
