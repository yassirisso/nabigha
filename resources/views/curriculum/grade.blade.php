@extends('layouts.student')

@section('title', $grade->name_fr . ' - Nabigha')

@section('content')
    <nav class="breadcrumb" aria-label="Fil d’Ariane">
        <a href="{{ route('curriculum.home') }}#niveaux">Niveaux scolaires</a>
        <span aria-hidden="true">/</span><span aria-current="page">{{ $grade->name_fr }}</span>
    </nav>
    <section class="page-heading">
        <h1>{{ $grade->name_fr }}</h1>
        <p class="arabic" lang="ar" dir="rtl">{{ $grade->name_ar }}</p>
    </section>

    @forelse ($grade->specializations as $specialization)
        <section class="subject-section">
            <div class="section-heading">
                <div><h2>{{ $specialization->name_fr }}</h2><p class="arabic" lang="ar" dir="rtl">{{ $specialization->name_ar }}</p></div>
            </div>
            <div class="subject-grid">
                @forelse ($specialization->subjects as $subject)
                    <a class="subject-card" href="{{ route('curriculum.subject', ['grade' => $grade->slug, 'specializationSlug' => $specialization->slug, 'subjectSlug' => $subject->slug]) }}">
                        <div><h3>{{ $subject->name_fr }}</h3><span class="arabic" lang="ar" dir="rtl">{{ $subject->name_ar }}</span></div>
                        <span class="card-arrow" aria-hidden="true">→</span>
                    </a>
                @empty
                    <div class="card"><p>Aucune matière disponible.</p></div>
                @endforelse
            </div>
        </section>
    @empty
        <div class="card"><p>Aucune spécialisation disponible pour ce niveau.</p></div>
    @endforelse
@endsection
