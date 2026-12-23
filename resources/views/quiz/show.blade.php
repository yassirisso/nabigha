@extends('layouts.student')

@section('title', $exercise->title_fr . ' - Nabigha')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/nabigha-questions-v1.css') }}">
    <script defer src="{{ asset('js/nabigha-quiz-v1.js') }}"></script>
    <div class="learning-page learn-shell">
        <nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="{{ route('curriculum.home') }}#niveaux">← Niveaux scolaires</a></nav>
        <header class="quiz-top">
            <h1 class="learn-title">{{ $exercise->title_fr }}</h1>
            <p class="arabic" lang="ar" dir="rtl">{{ $exercise->title_ar }}</p>
            <div class="quiz-meta"><span>{{ $exercise->questions->count() }} question(s)</span><span>{{ $exercise->questions->sum('points') }} point(s)</span>@if ($exercise->duration_minutes)<span>Durée indicative : {{ $exercise->duration_minutes }} min</span>@endif</div>
        </header>
        @if ($errors->any())
            <div class="quiz-error" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <form class="quiz-form" id="nabigha-quiz" method="POST" action="{{ route('quiz.check', $exercise->id) }}">
            @csrf
            @if (!empty($submissionToken))
                <input type="hidden" name="submission_token" value="{{ $submissionToken }}">
            @endif
            <section class="quiz-progress-panel" data-progress-panel hidden>
                <div class="quiz-progress-header"><span data-step-label>Question 1 / {{ $exercise->questions->count() }}</span><span class="quiz-progress-count" data-count-label>0 réponse(s)</span></div>
                <div class="learn-progress" data-progress role="progressbar" aria-label="Questions répondues" aria-valuemin="0" aria-valuemax="{{ $exercise->questions->count() }}" aria-valuenow="0"><span data-progress-fill style="width: 0%"></span></div>
            </section>
            @foreach ($exercise->questions as $question)
                @php
                    $multiple = $question->type === 'multiple_select';
                    $oldAnswer = old('answers.' . $question->id);
                @endphp
                <fieldset class="question-panel" data-question>
                    <legend>Question {{ $loop->iteration }} · {{ $question->points }} point(s)</legend>
                    <h2 class="question-title" tabindex="-1">{{ $question->question_fr }}</h2>
                    <p class="arabic" lang="ar" dir="rtl">{{ $question->question_ar }}</p>
                    @if ($question->image_path)
                        <img class="question-image" src="{{ asset('storage/' . $question->image_path) }}" alt="Illustration de la question">
                    @endif
                    @if ($multiple)
                        <p class="question-instruction">Plusieurs réponses possibles. Sélectionne toutes les bonnes réponses.</p>
                    @elseif ($question->type === 'true_false')
                        <p class="question-instruction">Vrai ou faux ?</p>
                    @endif
                    <div class="answer-list">
                        @foreach ($question->options as $option)
                            <label class="answer-choice">
                                @if ($multiple)
                                    <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $option->id }}"
                                        @checked(is_array($oldAnswer) && (in_array((string) $option->id, $oldAnswer, true) || in_array($option->id, $oldAnswer, true)))>
                                @else
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}"
                                        @checked(is_scalar($oldAnswer) && (string) $oldAnswer === (string) $option->id) required>
                                @endif
                                <span class="answer-letter" aria-hidden="true">{{ $loop->iteration <= 26 ? chr(64 + $loop->iteration) : $loop->iteration }}</span>
                                <span class="answer-copy">{{ $option->answer_fr }}@if ($option->answer_ar !== $option->answer_fr)<span class="arabic" lang="ar" dir="rtl">{{ $option->answer_ar }}</span>@endif</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <div class="quiz-controls" data-step-controls hidden>
                <p class="quiz-message" data-step-message aria-live="polite"></p>
                <button class="button secondary" type="button" data-prev>← Précédent</button>
                <button class="button" type="button" data-next>Suivant →</button>
                <button class="button" type="submit" data-submit hidden>Terminer le quiz</button>
            </div>
            <button type="submit" class="button" data-fallback-submit>Terminer le quiz</button>
        </form>
    </div>
@endsection
