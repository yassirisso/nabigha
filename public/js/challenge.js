(() => {
    const game = document.querySelector('#game');
    const clock = document.querySelector('#clock');
    const error = document.querySelector('#error');
    const {token, home, code} = game.dataset;
    let pending, version, deadline, stopped = false, busy = false;

    function add(tag, text, parent = game, cls = '') {
        const el = document.createElement(tag);
        el.className = cls;
        el.textContent = text;
        el.dir = 'auto';
        parent.append(el);
        return el;
    }

    function tick() {
        clock.textContent = deadline ? Math.max(0, Math.ceil((deadline - performance.now()) / 1000)) + ' s' : '';
    }

    function draw(s) {
        deadline = s.left ? performance.now() + s.left : null;
        tick();
        const key = [s.phase, s.round, s.count, s.choice].join('/');
        if (version === key) {
            if (s.phase === 'question') document.querySelector('#count').textContent = s.answered + ' / ' + s.count + ' réponses';
            return;
        }
        version = key;
        game.replaceChildren();
        document.querySelector('#title').textContent = s.title;
        if (s.phase === 'waiting') {
            add('p', 'Code du défi');
            add('strong', code, game, 'pin');
            const link = add('input', '');
            link.readOnly = true;
            link.value = location.origin + location.pathname;
            if (window.qrcode) {
                const qr = qrcode(0, 'M');
                qr.addData(link.value);
                qr.make();
                const img = add('img', '');
                img.src = qr.createDataURL(5);
                img.alt = 'Scanner pour rejoindre la salle';
            }
            link.setAttribute('aria-label', 'Lien à partager');
            link.onclick = () => link.select();
            add('h3', s.count + ' / ' + s.limit + ' joueurs · ' + s.seconds + ' s par question');
            s.players.forEach(p => add('p', p.name));
            if (s.host) {
                const start = add('button', 'Lancer le défi', game, 'button');
                start.disabled = s.count < 2;
                start.onclick = () => sync({action:'start'});
            }
            add('p', s.count < 2 ? 'En attente d’un autre joueur…' : 'En attente du lancement…');
            return;
        }
        if (s.phase === 'question') {
            const q = s.question;
            add('p', 'Question ' + (s.round + 1) + ' / ' + s.total);
            add('h2', q.text);
            if (q.image) {
                const img = add('img', '');
                img.src = q.image;
                img.alt = 'Illustration de la question';
            }
            const tiles = add('div', '', game, 'tiles');
            Object.entries(q.options).forEach(([option, label]) => {
                const button = add('button', label, tiles, 'tile');
                button.disabled = s.choice !== null;
                if (+option === s.choice) button.classList.add('selected');
                button.onclick = () => sync({action:'answer', option, round:s.round});
            });
            if (s.choice !== null) add('p', 'Réponse enregistrée', game, 'accent');
            add('p', s.answered + ' / ' + s.count + ' réponses').id = 'count';
            return;
        }
        stopped = s.phase === 'finished';
        add('h2', stopped ? 'Classement final' : 'Correction · Question ' + (s.round + 1));
        function ranking() {
            const list = add('div', '');
            let rank;
            s.players.forEach((p, i) => {
                if (i === 0 || p.score !== s.players[i-1].score) rank = i+1;
                const row = add('div', '', list, 'rank');
                add('span', (['🥇','🥈','🥉'][rank-1] || rank + '.') + ' ' + p.name, row);
                add('strong', p.score + ' pts', row);
            });
        }
        if (stopped) {
            ranking();
            if (s.host) {
                const replay = add('form', '');
                replay.method = 'post';
                replay.action = home;
                const fields = {_token:token, exercise:game.dataset.exercise, seconds:s.seconds, limit:s.limit};
                for (const [name, value] of Object.entries(fields)) {
                    Object.assign(add('input', '', replay), {type:'hidden', name, value});
                }
                add('button', 'Rejouer avec un nouveau code', replay, 'button');
            }
            add('a', 'Historique des défis', game, 'button secondary').href = game.dataset.history;
            add('a', 'Retour aux défis', game, 'button').href = home;
        }
        s.reviews.forEach(q => {
            const card = add('article', '');
            add('h3', q.text, card);
            add('p', q.mine ? 'Votre réponse · ' + q.options[q.mine.option] : 'Sans réponse', card);
            add('p', 'Bonne réponse · ' + q.options[q.correct] + ' (+' + (q.mine?.points || 0) + ' pts)', card, 'accent');
            if (q.explanation) add('p', q.explanation, card);
        });
        if (!stopped) ranking();
    }

    async function sync(payload = {action:'poll'}) {
        if (stopped) return;
        if (busy) {
            if (payload.action !== "poll") pending ??= payload;
            return;
        }
        busy = true;
        try {
            const response = await fetch(location.pathname, {
                method:'POST', headers:{'X-CSRF-TOKEN':token, Accept:'application/json','Content-Type':'application/json'},
                body:JSON.stringify(payload), signal:AbortSignal.timeout(8000)
            });
            if (!response.ok) {
                if ([401,403,419,422].includes(response.status)) stopped = true;
                error.textContent = stopped ? 'Salle inaccessible. Rechargez la page.' : 'Actualisation en cours…';
                return;
            }
            draw(await response.json());
            error.textContent = '';
        } catch {
            error.textContent = 'Reconnexion en cours…';
        } finally {
            busy = false;
            if (pending) {
                const next = pending;
                pending = null;
                sync(next);
            }
        }
    }
    setInterval(tick, 150);
    setInterval(() => sync(), 1000);
    sync();
})();
