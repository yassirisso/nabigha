@extends('layouts.student')

@section('title', 'Mon espace - Nabigha')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/nabigha-learning.css') }}">
@endpush

@section('content')
    @php
        $streakData = $streak ?? ['current_streak' => 0, 'longest_streak' => 0, 'practiced_today' => false, 'week' => []];
        $quizTime = (int) ($quizSecondsToday ?? 0);
        $browsingTime = (int) ($browsingSecondsToday ?? 0);
    @endphp
    <div class="learning-page">
        <section class="dashboard-lead">
            <div class="dashboard-welcome">
                <p class="learn-overline">Mon espace</p>
                <h1 class="learn-title">Bonjour, {{ $student->name }} !</h1>
                <p>Consulte tes résultats, révise à ton rythme et progresse chaque jour.</p>
                <a class="button" href="{{ route('curriculum.home') }}#niveaux">Continuer à apprendre <span aria-hidden="true">→</span></a>
                <a class="button secondary" href="{{ route('challenges.history') }}">Historique des défis</a>
            </div>
            <section class="learn-panel streak-panel" aria-label="Série d’apprentissage">
                <div class="streak-top">
                    <div class="streak-main">
                        <span class="streak-flame" aria-hidden="true">🔥</span>
                        <div><div class="streak-value">{{ $streakData['current_streak'] }} j</div><span class="streak-caption">Série actuelle</span></div>
                    </div>
                    <div class="streak-record">{{ $streakData['longest_streak'] }} j <span class="streak-caption">Record personnel</span></div>
                </div>
                <div class="streak-week">
                    @foreach ($streakData['week'] as $day)
                        <div class="streak-day" aria-label="{{ $day['label'] }} {{ $day['date'] }} : {{ $day['completed'] ? 'quiz terminé' : 'aucun quiz terminé' }}">
                            <span>{{ $day['label'] }}</span>
                            <span class="streak-circle {{ $day['completed'] ? 'done' : '' }} {{ $day['is_today'] ? 'today' : '' }}" aria-hidden="true">{{ $day['completed'] ? '✓' : '–' }}</span>
                            <span>{{ $day['date'] }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="streak-note {{ $streakData['practiced_today'] ? '' : 'pending' }}">{{ $streakData['practiced_today'] ? '✓ Objectif du jour atteint' : 'Un quiz aujourd’hui suffit pour continuer ta série.' }}</p>
            </section>
        </section>

        <div class="dashboard-section-heading"><h2>Mes statistiques</h2></div>
        <div class="metric-grid">
            @foreach ([['Quiz terminés', $totalAttempts], ['Points obtenus', $totalPoints], ['Taux de réussite', $successRate . '%'], ['Questions répondues', $answeredQuestions]] as [$label, $value])
                <article class="metric"><p class="metric-label">{{ $label }}</p><div class="metric-value">{{ $value }}</div></article>
            @endforeach
        </div>

        <div class="dashboard-section-heading"><h2>Mon activité aujourd’hui</h2></div>
        <div class="time-grid">
            <article class="learn-panel"><h3>Exercices et corrections</h3><span class="time-value">{{ intdiv($quizTime, 60) }} min {{ $quizTime % 60 }} s</span><p class="time-detail">Temps actif estimé</p></article>
            <article class="learn-panel"><h3>Navigation</h3><span class="time-value">{{ intdiv($browsingTime, 60) }} min {{ $browsingTime % 60 }} s</span><p class="time-detail">Temps actif estimé</p></article>
        </div>

        <div class="dashboard-section-heading"><h2>Historique des quiz</h2></div>
        <div class="history-list">
            @forelse ($attempts as $attempt)
                @php
                    $percentage = $attempt->total_points > 0 ? round($attempt->score / $attempt->total_points * 100) : 0;
                    $progress = max(0, min(100, (int) $percentage));
                @endphp
                <article class="history-row">
                    <div>
                        <h3 class="history-name">{{ $attempt->exercise_title_fr ?: $attempt->exercise_title_ar }}</h3>
                        <p class="history-meta">{{ $attempt->completed_at->copy()->timezone('Africa/Casablanca')->format('d/m/Y à H:i') }}</p>
                    </div>
                    <div class="history-progress">
                        <div class="history-score-line"><span class="history-score">{{ $attempt->score }}/{{ $attempt->total_points }}</span><small>{{ $percentage }}%</small></div>
                        <div class="learn-progress" role="progressbar" aria-label="Score" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"><span style="width:{{ $progress }}%"></span></div>
                    </div>
                    <a class="button secondary" href="{{ route('student.attempt', $attempt->id) }}">Mes réponses <span aria-hidden="true">→</span></a>
                </article>
            @empty
                <div class="learn-panel empty-state"><h3>Ton premier quiz t’attend</h3><p>Une fois un exercice terminé, tu retrouveras tes réponses ici.</p><a class="button" href="{{ route('curriculum.home') }}#niveaux">Choisir un exercice</a></div>
            @endforelse
        </div>
        @if ($attempts->hasPages())
            <nav class="pager" aria-label="Pages de l’historique">
                @if ($attempts->previousPageUrl())<a class="button secondary" href="{{ $attempts->previousPageUrl() }}">Précédent</a>@endif
                <span>Page {{ $attempts->currentPage() }} / {{ $attempts->lastPage() }}</span>
                @if ($attempts->nextPageUrl())<a class="button secondary" href="{{ $attempts->nextPageUrl() }}">Suivant</a>@endif
            </nav>
        @endif
    </div>
@endsection
