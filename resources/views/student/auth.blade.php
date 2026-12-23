@extends('layouts.student')

@section('title', $register ? 'Inscription - Nabigha' : 'Connexion - Nabigha')

@section('content')

    <div class="card" style="
        max-width: 460px;
        margin: 30px auto;
        padding: 30px;
    ">

        <h1 style="color: #087f5b;">
            {{ $register ? 'Créer un compte' : 'Connexion' }}
        </h1>

        @if ($errors->any())

            <div style="color: #b91c1c; margin-bottom: 20px;">

                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach

            </div>

        @endif

        <form method="POST"
            action="{{ $register ? route('student.register') : route('student.login') }}">

            @csrf

            @if ($register)
                <label for="name">Prénom ou pseudonyme</label>

                <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="80"
                    class="auth-input" autocomplete="nickname">
            @endif

            <label for="email">Adresse email</label>

            <input type="email" id="email" name="email" value="{{ old('email') }}" required class="auth-input"
                autocomplete="email">

            <label for="password">Mot de passe</label>

            <input type="password" id="password" name="password" required class="auth-input"
                autocomplete="{{ $register ? 'new-password' : 'current-password' }}">

            @if ($register)
                <label for="password_confirmation">
                    Confirmer le mot de passe
                </label>

                <input type="password" id="password_confirmation" name="password_confirmation" required class="auth-input"
                    autocomplete="new-password">
            @endif

            <button type="submit" class="button"
                style="
                        width: 100%;
                        border: none;
                        cursor: pointer;
                    ">

                {{ $register ? "S'inscrire" : 'Se connecter' }}

            </button>

        </form>

        <p style="text-align: center; margin-top: 25px;">

            @if ($register)
                Déjà un compte ?

                <a href="{{ route('login') }}" style="color: #087f5b;">
                    Se connecter
                </a>
            @else
                Pas encore de compte ?

                <a href="{{ route('register') }}" style="color: #087f5b;">
                    S'inscrire
                </a>
            @endif

        </p>

    </div>

@endsection
