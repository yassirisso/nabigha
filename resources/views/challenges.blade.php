@extends('layouts.student')
@section('title','Défis en direct · Nabigha')
@push('styles')
<style>
.live{max-width:760px;margin:3rem auto;overflow-wrap:anywhere}
.live section,.live form,.live article{background:white;border:1px solid var(--line);border-radius:20px;padding:clamp(16px,4vw,32px);margin:16px 0;box-shadow:var(--shadow)}
.live label{display:block;font-weight:600;margin-bottom:16px}
.live input,.live select{display:block;width:100%;border:1px solid #abc7bc;border-radius:12px;padding:12px;margin-top:6px;background:white}
.live .tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:14px}
.live .tile{padding:24px;border:0;border-radius:16px;background:#185e50;color:white;font-weight:700;font-size:1.2rem}
.live .tile:nth-child(3n+2){background:#3e5094}
.live .tile:nth-child(3n){background:#953d54}
.live .tile:nth-child(4n){background:#955112}
.live :disabled{cursor:default;opacity:.55}
.live .tile.selected{opacity:1;outline:4px solid #ffbf38}
.live .rank{display:flex;justify-content:space-between;gap:10px;padding:12px;border-bottom:1px solid var(--line)}
.live .rank:first-child{background:var(--warm);border-radius:10px}
.live .accent{color:var(--brand);font-weight:bold}
.live #clock{float:right;background:var(--mint);border-radius:25px;padding:5px 15px}
.live img{max-height:230px;margin:12px auto}
.live [role=alert]{color:#973045}
.live .pin{font-size:2rem;letter-spacing:.14em;display:block}
</style>
@endpush
@section('content')
<div class="live">
    <div class="accent">NABIGHA LIVE</div>
    @if(isset($history))
        <h1>Historique des défis</h1>
        <a class="text-link" href="{{ route('challenges') }}">← Retour aux défis</a>
        @forelse($history as $result)
            <article>
                <p>{{ $result['date'] }} (Casablanca) · Défi {{ $result['code'] }}</p>
                <h2 dir="auto">{{ $result['title'] }}</h2>
                <div class="tiles">
                    <strong class="accent">Rang {{ $result['rank'] }} sur {{ $result['count'] }}</strong>
                    <strong>{{ $result['score'] }} points</strong>
                </div>
                <p>Bonnes réponses · {{ $result['correct'] }} / {{ $result['total'] }}</p>
                <a class="button" href="{{ route('challenge.room', $result['code']) }}">Revoir le classement et mes réponses</a>
            </article>
        @empty
            <section>Aucun défi terminé pour le moment. Tes résultats apparaîtront ici après ta première partie.</section>
        @endforelse
        @if($history->previousPageUrl())
            <a class="button secondary" href="{{ $history->previousPageUrl() }}">Précédent</a>
        @endif
        @if($history->nextPageUrl())
            <a class="button secondary" href="{{ $history->nextPageUrl() }}">Suivant</a>
        @endif
    @elseif(isset($code))
        <strong id="clock"></strong>
        <h2 id="title">Connexion…</h2>
        <p role="alert" id="error"></p>
        <section id="game" data-token="{{ csrf_token() }}" data-exercise="{{ $exerciseId }}" data-history="{{ route('challenges.history') }}" data-home="{{ route('challenges') }}" data-code="{{ $code }}"></section>
        <script src="{{ asset('js/qrcode-2.0.4.js') }}" defer></script>
        <script src="{{ asset('js/challenge.js') }}" defer></script>
    @else
        <h1>Défis en direct</h1>
        <a class="button secondary" href="{{ route('challenges.history') }}">Historique des défis</a>
        <p>Répondez ensemble à chaque question. Une bonne réponse vaut 500 points, avec jusqu’à 500 points de rapidité.</p>
        @if($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        @if(auth()->user()->role === 'student')
            <form method="post" action="{{ url('/defis/rejoindre') }}">
                @csrf
                <h2>Rejoindre un défi</h2>
                <label>Code à six chiffres<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" value="{{ old('code', request('code')) }}" required></label>
                <button class="button">Rejoindre</button>
            </form>
        @endif
        <form method="post" action="{{ route('challenges') }}">
            @csrf
            <h2>Créer un défi</h2>
            @if($exercises->isEmpty())
                Aucun exercice publié pour le moment.
            @else
                <label>Exercice
                    <select name="exercise">
                        @foreach($exercises as $exercise)
                            <option value="{{ $exercise->id }}">{{ $exercise->chapter->name_fr }} · {{ $exercise->title_fr ?: $exercise->title_ar }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="tiles">
                    <label>Temps par question
                        <select name="seconds">
                            @foreach([15,30,45,60] as $seconds)
                                <option value="{{ $seconds }}" @selected($seconds===30)>{{ $seconds }} secondes</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Joueurs maximum, vous inclus<input type="number" name="limit" min="2" max="10" value="6" required></label>
                </div>
                <button class="button">Créer la salle</button>
            @endif
        </form>
    @endif
</div>
@endsection
