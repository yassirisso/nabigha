@extends('layouts.student')

@section('title', 'Espace parent - Nabigha')

@section('content')

    <section class="hero">

        <h1>Bonjour, {{ $parent->name }} !</h1>

        <p>Suivez les progrès de vos enfants.</p>

    </section>

    <h2>Mes enfants</h2>

    @forelse ($children as $child)

        @php
            $activity = $child->studentActivities->first();

            $quizSeconds = $activity->quiz_seconds ?? 0;

            $browsingSeconds = $activity->browsing_seconds ?? 0;

            $successRate =
                $child->possible_points > 0 ? round(($child->earned_points / $child->possible_points) * 100) : 0;
        @endphp

        <section class="card" style="margin-bottom: 25px;">

            <h2>{{ $child->name }}</h2>

            <div class="grid">

                @foreach ([['Quiz terminés', $child->exercise_attempts_count], ['Points obtenus', $child->earned_points ?? 0], ['Taux de réussite', $successRate . '%'], ['Série actuelle', $streaks[$child->id]['current_streak'] . ' jours'], ['Exercices et corrections aujourd’hui', intdiv($quizSeconds, 60) . ' min'], ['Navigation aujourd’hui', intdiv($browsingSeconds, 60) . ' min']] as [$label, $value])
                    <div class="card">

                        <h3>{{ $label }}</h3>

                        <div
                            style="
                            color: #087f5b;
                            font-size: 26px;
                            font-weight: bold;
                        ">
                            {{ $value }}
                        </div>

                    </div>
                @endforeach

            </div>

            <small>
                Les durées affichées sont des estimations
                de l'activité sur Nabigha.
            </small>

        </section>

    @empty

        <div class="card">

            <h3>Aucun enfant associé</h3>

            <p>
                Contactez l'administration pour associer
                le compte de votre enfant.
            </p>

        </div>

    @endforelse

@endsection
