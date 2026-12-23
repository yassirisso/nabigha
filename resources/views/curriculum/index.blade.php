@extends('layouts.student')

@section('title', 'Nabigha - Apprendre et réussir')

@section('content')
    <section class="home-hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow">Du primaire au baccalauréat</p>
            <h1 id="hero-title">Révise mieux.<br><span>Progresse chaque jour.</span></h1>
            <p class="hero-description">Des exercices interactifs en français et en arabe, adaptés au programme scolaire marocain.</p>
            <div class="hero-actions">
                <a class="button" href="#niveaux">Choisir mon niveau <span aria-hidden="true">→</span></a>
                @guest
                    <a class="button secondary" href="{{ route('register') }}">Créer un compte</a>
                @endguest
            </div>
        </div>
        <div class="hero-media">
            <img src="{{ asset('images/nabigha-hero.webp') }}" alt="Deux élèves révisent ensemble avec leurs cahiers et une tablette." width="1280" height="960" fetchpriority="high">
        </div>
    </section>

    <div class="feature-strip" aria-label="Fonctionnalités principales">
        <div class="feature"><span class="feature-mark" aria-hidden="true">✓</span><div><strong>Corrections expliquées</strong><p>Comprends tes réponses après chaque quiz.</p></div></div>
        <div class="feature"><span class="feature-mark" aria-hidden="true">✓</span><div><strong>Suivi de progression</strong><p>Retrouve tes scores et tes séries.</p></div></div>
        <div class="feature"><span class="feature-mark" aria-hidden="true">✓</span><div><strong>Espace parent</strong><p>Consulte les progrès de tes enfants.</p></div></div>
    </div>

    <section id="niveaux" aria-labelledby="grades-title">
        <div class="section-heading">
            <div><h2 id="grades-title">Choisis ton niveau</h2><p>Retrouve les matières et les exercices de ton programme.</p></div>
        </div>
        @php
            $stageStyles = ['Primaire' => 'stage-primary', 'Collège' => 'stage-middle', 'Lycée' => 'stage-high'];
            $stageArabic = ['Primaire' => 'التعليم الابتدائي', 'Collège' => 'التعليم الإعدادي', 'Lycée' => 'التعليم الثانوي التأهيلي'];
        @endphp
        @forelse ($grades as $stage => $levels)
            <section class="stage-section {{ $stageStyles[$stage] ?? '' }}">
                <div class="stage-heading">
                    <h3>{{ $stage }}</h3>
                    @if (isset($stageArabic[$stage]))
                        <span class="arabic" lang="ar" dir="rtl">{{ $stageArabic[$stage] }}</span>
                    @endif
                </div>
                <div class="level-grid">
                    @foreach ($levels as $grade)
                        <a class="level-card" href="{{ route('curriculum.grade', $grade->slug) }}">
                            <div><h4>{{ $grade->name_fr }}</h4><span class="arabic" lang="ar" dir="rtl">{{ $grade->name_ar }}</span></div>
                            <span class="card-arrow" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="card"><p>Aucun niveau disponible pour le moment.</p></div>
        @endforelse
    </section>
@endsection
