<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Nabigha, exercices et révisions adaptés au programme scolaire marocain.">
    <title>@yield('title', 'Nabigha')</title>
    <link rel="stylesheet" href="{{ asset('css/nabigha.css') }}">
    @stack('styles')
</head>
<body class="site-body">
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <header class="site-header">
        <nav class="site-nav" aria-label="Navigation principale">
            <a href="{{ route('curriculum.home') }}" class="logo" aria-label="Nabigha, accueil">
                <span class="logo-mark" aria-hidden="true">n</span>
                <span class="logo-word">nabigha.</span>
                <span class="logo-ar" lang="ar" dir="rtl">نابغة</span>
            </a>
            <div class="nav-links">
                <a href="{{ route('curriculum.home') }}#niveaux">Niveaux scolaires</a>
                @guest
                    <a href="{{ url('/teacher/login') }}">Espace enseignant</a>
                @endguest
            </div>
            <div class="nav-actions">
                @guest
                    <a class="text-link" href="{{ route('login') }}">Connexion</a>
                    <a class="button" href="{{ route('register') }}">Inscription</a>
                @else
                    <span class="nav-name">{{ auth()->user()->name }}</span>
                    @if (in_array(auth()->user()->role, ["student", "admin"]))
                        <a class="text-link" href="{{ route('challenges') }}">Défis en direct</a>
                    @endif
                    @if (auth()->user()->role === 'student')
                        <a class="text-link" href="{{ route('student.dashboard') }}">Mon espace</a>
                    @elseif (auth()->user()->role === 'parent')
                        <a class="text-link" href="{{ route('parent.dashboard') }}">Espace parent</a>
                    @elseif (auth()->user()->role === 'teacher')
                        <a class="text-link" href="{{ url('/teacher') }}">Espace enseignant</a>
                    @elseif (auth()->user()->role === 'admin')
                        <a class="text-link" href="{{ url('/admin') }}">Administration</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="link-button" type="submit">Déconnexion</button>
                    </form>
                @endguest
            </div>
        </nav>
    </header>
    <main class="container" id="contenu">
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="footer-inner">
            <span>© {{ date('Y') }} Nabigha</span>
            <div class="footer-links">
                <a href="{{ route('curriculum.home') }}#niveaux">Niveaux scolaires</a>
                @guest
                    <a href="{{ route('login') }}">Connexion</a>
                    <a href="{{ url('/teacher/login') }}">Espace enseignant</a>
                @endguest
            </div>
        </div>
    </footer>

    {{-- Preserve the existing student activity tracking. --}}
    @if (auth()->check() && auth()->user()->role === 'student' && \Illuminate\Support\Facades\Route::has('student.activity.heartbeat'))
        @php
            $activityKind = request()->routeIs('quiz.show', 'quiz.check', 'student.attempt') ? 'quiz' : 'browsing';
        @endphp
        <script>
            (() => {
                const kind = @json($activityKind);
                const endpoint = @json(route('student.activity.heartbeat'));
                const csrfToken = @json(csrf_token());
                let lastInteraction = performance.now();
                let lastTick = performance.now();
                let activeMilliseconds = 0;
                let sending = false;

                function markActivity() { lastInteraction = performance.now(); }
                ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(event => {
                    document.addEventListener(event, markActivity, { passive: true });
                });
                window.addEventListener('focus', markActivity);
                document.addEventListener('visibilitychange', () => {
                    lastTick = performance.now();
                    if (!document.hidden) markActivity();
                });

                setInterval(async () => {
                    const currentTime = performance.now();
                    const elapsed = Math.min(currentTime - lastTick, 1000);
                    lastTick = currentTime;
                    if (document.hidden || !document.hasFocus() || currentTime - lastInteraction > 120000) return;
                    activeMilliseconds = Math.min(activeMilliseconds + elapsed, 30000);
                    if (activeMilliseconds < 30000 || sending) return;
                    activeMilliseconds = 0;
                    sending = true;
                    try {
                        await fetch(endpoint, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ kind: kind })
                        });
                    } catch (error) {
                        console.warn('Activity tracking unavailable.');
                    } finally {
                        sending = false;
                    }
                }, 1000);
            })();
        </script>
    @endif
    @stack('scripts')
</body>
</html>
