(() => {
    'use strict';
    const form = document.getElementById('nabigha-quiz');
    if (!form) return;

    const questions = Array.from(form.querySelectorAll('[data-question]'));
    const controls = form.querySelector('[data-step-controls]');
    const progressPanel = form.querySelector('[data-progress-panel]');
    const progress = form.querySelector('[data-progress]');
    const fill = form.querySelector('[data-progress-fill]');
    const stepLabel = form.querySelector('[data-step-label]');
    const countLabel = form.querySelector('[data-count-label]');
    const message = form.querySelector('[data-step-message]');
    const prev = form.querySelector('[data-prev]');
    const next = form.querySelector('[data-next]');
    const submit = form.querySelector('[data-submit]');
    const fallback = form.querySelector('[data-fallback-submit]');

    if (!questions.length || !controls || !progressPanel || !progress || !fill || !stepLabel || !countLabel || !message || !prev || !next || !submit || !fallback) return;

    let current = 0;
    const answered = panel => !!panel.querySelector('input[type="radio"]:checked, input[type="checkbox"]:checked');
    const firstUnanswered = () => questions.findIndex(panel => !answered(panel));

    function updateProgress() {
        const count = questions.filter(answered).length;
        stepLabel.textContent = `Question ${current + 1} / ${questions.length}`;
        countLabel.textContent = `${count} / ${questions.length} répondues`;
        progress.setAttribute('aria-valuenow', String(count));
        fill.style.width = `${count / questions.length * 100}%`;
    }

    function render(focus = false) {
        questions.forEach((panel, index) => { panel.hidden = index !== current; });
        prev.disabled = current === 0;
        next.hidden = current === questions.length - 1;
        submit.hidden = current !== questions.length - 1;
        message.textContent = '';
        updateProgress();
        if (focus) {
            const heading = questions[current].querySelector('h2');
            if (heading) heading.focus({ preventScroll: true });
            questions[current].scrollIntoView({ block: 'start', behavior: 'auto' });
        }
    }

    prev.addEventListener('click', () => {
        if (current > 0) { current--; render(true); }
    });

    next.addEventListener('click', () => {
        if (!answered(questions[current])) {
            message.textContent = 'Choisis une réponse pour continuer.';
            questions[current].querySelector('input[type="radio"], input[type="checkbox"]')?.focus();
            return;
        }
        if (current < questions.length - 1) { current++; render(true); }
    });

    form.addEventListener('change', event => {
        if (event.target.matches('input[type="radio"], input[type="checkbox"]')) {
            message.textContent = '';
            updateProgress();
        }
    });

    form.addEventListener('submit', event => {
        const missing = firstUnanswered();
        if (missing !== -1) {
            event.preventDefault();
            current = missing;
            render(true);
            message.textContent = 'Réponds à toutes les questions avant de terminer.';
            questions[current].querySelector('input[type="radio"], input[type="checkbox"]')?.focus();
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Envoi en cours…';
    });

    // Progressive enhancement: without JavaScript, the original all-question form works.
    form.noValidate = true;
    progressPanel.hidden = false;
    controls.hidden = false;
    fallback.hidden = true;
    render();
})();
