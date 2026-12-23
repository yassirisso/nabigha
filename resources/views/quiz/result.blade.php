@extends('layouts.student')

@section('title', 'Résultat - Nabigha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/nabigha-learning.css') }}">
@endpush

@section('content')
    @php
        $progress = max(0, min(100, (int) $percentage));
        $correctCount = count(array_filter($results, fn ($result) => $result['is_correct']));
    @endphp
    <div class="learning-page learn-shell">
        <section class="results-header">
            <div class="score-dial" style="--score: {{ $progress }}%" aria-label="Score : {{ $percentage }} pour cent"><div class="score-dial-inner"><strong>{{ $percentage }}%</strong><small>{{ $score }} / {{ $totalPoints }} pts</small></div></div>
            <div>
                <p class="learn-overline">Résultat du quiz</p>
                <h1>{{ $percentage >= 80 ? 'Excellent travail !' : ($percentage >= 50 ? 'Bon travail !' : 'Chaque essai te fait progresser.') }}</h1>
                <p>{{ $exercise->title_fr }}</p>
                <strong>{{ $correctCount }} / {{ count($results) }} réponses correctes</strong>
                @guest<p class="learn-muted"><a class="text-link" href="{{ route('register') }}">Créer un compte</a> pour conserver tes prochains résultats.</p>@endguest
            </div>
        </section>
        <h2>Correction détaillée</h2>
        @foreach ($results as $result)
            <article class="result-item {{ $result['is_correct'] ? '' : 'incorrect' }}">
                <div class="result-heading"><h3>Question {{ $loop->iteration }}</h3><span class="outcome {{ $result['is_correct'] ? '' : 'incorrect' }}">{{ $result['is_correct'] ? '✓ Correct' : '✕ Incorrect' }}</span></div>
                <h3>{{ $result['question']->question_fr }}</h3>
                <p class="arabic" lang="ar" dir="rtl">{{ $result['question']->question_ar }}</p>
                @if ($result['question']->image_path)<img class="question-image" src="{{ asset('storage/' . $result['question']->image_path) }}" alt="Illustration de la question">@endif
                <div class="review-answers">
                    <div class="review-answer"><span class="review-answer-label">Ta réponse</span><p>{{ $result['selected']->answer_fr }}</p>@if ($result['selected']->answer_ar !== $result['selected']->answer_fr)<span class="arabic" lang="ar" dir="rtl">{{ $result['selected']->answer_ar }}</span>@endif</div>
                    <div class="review-answer correct"><span class="review-answer-label">Bonne réponse</span><p>{{ $result['correct']->answer_fr }}</p>@if ($result['correct']->answer_ar !== $result['correct']->answer_fr)<span class="arabic" lang="ar" dir="rtl">{{ $result['correct']->answer_ar }}</span>@endif</div>
                </div>
                <div class="explanation-box"><h4>Explication</h4><p>{{ $result['question']->explanation_fr }}</p><p lang="ar" dir="rtl">{{ $result['question']->explanation_ar }}</p></div>
            </article>
        @endforeach
        <div class="result-actions">
            <a class="button" href="{{ route('quiz.show', $exercise->id) }}">Réessayer</a>
            @if (auth()->check() && auth()->user()->role === 'student')<a class="button secondary" href="{{ route('student.dashboard') }}">Mon espace</a>@endif
            <a class="button secondary" href="{{ route('curriculum.home') }}#niveaux">Choisir un autre exercice</a>
        </div>
    </div>
@endsection
