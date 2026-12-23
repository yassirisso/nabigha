@extends('layouts.student')

@section('title', 'Mes réponses - Nabigha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/nabigha-learning.css') }}">
@endpush

@section('content')
    @php
        $percentage = $attempt->total_points > 0 ? round($attempt->score / $attempt->total_points * 100) : 0;
        $progress = max(0, min(100, (int) $percentage));
    @endphp
    <div class="learning-page learn-shell">
        <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="{{ route('student.dashboard') }}">← Mon espace</a></nav>
        <section class="results-header">
            <div class="score-dial" style="--score: {{ $progress }}%"><div class="score-dial-inner"><strong>{{ $percentage }}%</strong><small>{{ $attempt->score }} / {{ $attempt->total_points }} pts</small></div></div>
            <div><p class="learn-overline">Historique du quiz</p><h1>{{ $attempt->exercise_title_fr ?: $attempt->exercise_title_ar }}</h1><p>{{ $attempt->completed_at->copy()->timezone('Africa/Casablanca')->format('d/m/Y à H:i') }}</p><strong>{{ $attempt->correct_answers }} / {{ $attempt->question_count }} réponses correctes</strong></div>
        </section>
        <h2>Mes réponses</h2>
        @forelse ($attempt->answers as $answer)
            <article class="result-item {{ $answer->is_correct ? '' : 'incorrect' }}">
                <div class="result-heading"><h3>Question {{ $loop->iteration }}</h3><span class="outcome {{ $answer->is_correct ? '' : 'incorrect' }}">{{ $answer->is_correct ? '✓ Correct' : '✕ Incorrect' }}</span></div>
                <h3>{{ $answer->question_fr }}</h3><p class="arabic" lang="ar" dir="rtl">{{ $answer->question_ar }}</p>
                <div class="review-answers"><div class="review-answer"><span class="review-answer-label">Ta réponse</span><p>{{ $answer->selected_answer_fr }}</p>@if ($answer->selected_answer_ar !== $answer->selected_answer_fr)<span class="arabic" lang="ar" dir="rtl">{{ $answer->selected_answer_ar }}</span>@endif</div><div class="review-answer correct"><span class="review-answer-label">Bonne réponse</span><p>{{ $answer->correct_answer_fr }}</p>@if ($answer->correct_answer_ar !== $answer->correct_answer_fr)<span class="arabic" lang="ar" dir="rtl">{{ $answer->correct_answer_ar }}</span>@endif</div></div>
                <small>Points obtenus : {{ $answer->earned_points }} / {{ $answer->possible_points }}</small>
            </article>
        @empty
            <div class="learn-panel"><p>Aucune réponse enregistrée pour cette tentative.</p></div>
        @endforelse
        <a class="button secondary" href="{{ route('student.dashboard') }}">Retour à mon espace</a>
    </div>
@endsection
