/**
 * Real-time password strength analyzer, checklist updater, confirmation matcher,
 * and password visibility toggle.
 */
export function evaluatePasswordStrength(password) {
    const checks = {
        length: password.length >= 8,
        longLength: password.length >= 12,
        lower: /[a-z]/.test(password),
        upper: /[A-Z]/.test(password),
        number: /[0-9]/.test(password),
        symbol: /[^A-Za-z0-9]/.test(password),
    };

    if (password.length === 0) {
        return {
            score: 0,
            percent: 0,
            label: 'Belum diisi',
            barClass: 'bg-slate-200 dark:bg-slate-700',
            textClass: 'text-slate-400 dark:text-slate-500',
            checks,
        };
    }

    let rawScore = 0;
    if (checks.length) rawScore += 1;
    if (checks.lower) rawScore += 1;
    if (checks.upper) rawScore += 1;
    if (checks.number) rawScore += 1;
    if (checks.symbol) rawScore += 1;

    // Penalize passwords shorter than 8 characters even if they mix character classes.
    let score = checks.length ? rawScore : Math.min(rawScore, 1);

    // Promote to maximum strength only when meeting all 5 criteria or 4 criteria + length >= 12.
    if (score === 4 && checks.longLength) {
        score = 5;
    }

    const levels = {
        1: {
            percent: 20,
            label: 'Sangat Lemah',
            barClass: 'bg-rose-500',
            textClass: 'text-rose-600 dark:text-rose-400',
        },
        2: {
            percent: 40,
            label: 'Lemah',
            barClass: 'bg-orange-500',
            textClass: 'text-orange-600 dark:text-orange-400',
        },
        3: {
            percent: 60,
            label: 'Cukup',
            barClass: 'bg-amber-500',
            textClass: 'text-amber-600 dark:text-amber-400',
        },
        4: {
            percent: 80,
            label: 'Kuat',
            barClass: 'bg-teal-500',
            textClass: 'text-teal-600 dark:text-teal-400',
        },
        5: {
            percent: 100,
            label: 'Sangat Kuat',
            barClass: 'bg-emerald-600',
            textClass: 'text-emerald-700 dark:text-emerald-400',
        },
    };

    const level = levels[Math.max(1, Math.min(5, score))];

    return {
        score,
        percent: level.percent,
        label: level.label,
        barClass: level.barClass,
        textClass: level.textClass,
        checks,
    };
}

const ALL_BAR_CLASSES = [
    'bg-slate-200',
    'dark:bg-slate-700',
    'bg-rose-500',
    'bg-orange-500',
    'bg-amber-500',
    'bg-teal-500',
    'bg-emerald-600',
];

const ALL_TEXT_CLASSES = [
    'text-slate-400',
    'dark:text-slate-500',
    'text-rose-600',
    'dark:text-rose-400',
    'text-orange-600',
    'dark:text-orange-400',
    'text-amber-600',
    'dark:text-amber-400',
    'text-teal-600',
    'dark:text-teal-400',
    'text-emerald-700',
    'dark:text-emerald-400',
];

export function initPasswordStrengthMeters() {
    document.querySelectorAll('[data-password-strength-wrapper]').forEach((wrapper) => {
        const input = wrapper.querySelector('[data-password-strength-input]');
        const bar = wrapper.querySelector('[data-password-strength-bar]');
        const label = wrapper.querySelector('[data-password-strength-label]');
        const criteriaItems = wrapper.querySelectorAll('[data-password-criteria]');

        if (!input || !bar || !label) {
            return;
        }

        const confirmSelector = input.getAttribute('data-confirm-target');
        const confirmInput = confirmSelector ? document.querySelector(confirmSelector) : null;
        const matchFeedbackSelector = input.getAttribute('data-match-feedback');
        const matchFeedback = matchFeedbackSelector ? document.querySelector(matchFeedbackSelector) : null;

        const updateMatch = () => {
            if (!confirmInput || !matchFeedback) {
                return;
            }

            const pwd = input.value;
            const confirmVal = confirmInput.value;

            if (confirmVal.length === 0) {
                matchFeedback.textContent = '';
                matchFeedback.className = 'mt-1.5 text-[11px] font-semibold hidden';
                return;
            }

            if (pwd === confirmVal) {
                matchFeedback.textContent = '✓ Konfirmasi kata sandi cocok';
                matchFeedback.className = 'mt-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400';
            } else {
                matchFeedback.textContent = '✕ Konfirmasi kata sandi belum cocok';
                matchFeedback.className = 'mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400';
            }
        };

        const updateMeter = () => {
            const result = evaluatePasswordStrength(input.value);

            bar.style.width = `${result.percent}%`;
            bar.setAttribute('aria-valuenow', String(result.percent));
            bar.classList.remove(...ALL_BAR_CLASSES);
            bar.classList.add(...result.barClass.split(' '));

            label.textContent = result.label;
            label.classList.remove(...ALL_TEXT_CLASSES);
            label.classList.add(...result.textClass.split(' '));

            criteriaItems.forEach((item) => {
                const key = item.getAttribute('data-password-criteria');
                const met = Boolean(result.checks[key]);
                const icon = item.querySelector('[data-criteria-icon]');

                item.classList.toggle('text-emerald-700', met);
                item.classList.toggle('dark:text-emerald-400', met);
                item.classList.toggle('text-slate-500', !met);
                item.classList.toggle('dark:text-slate-400', !met);

                if (icon) {
                    icon.textContent = met ? '✓' : '○';
                    icon.classList.toggle('text-emerald-600', met);
                    icon.classList.toggle('dark:text-emerald-400', met);
                    icon.classList.toggle('text-slate-400', !met);
                    icon.classList.toggle('dark:text-slate-500', !met);
                }
            });

            updateMatch();
        };

        input.addEventListener('input', updateMeter);
        if (confirmInput) {
            confirmInput.addEventListener('input', updateMatch);
        }

        updateMeter();
    });

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-toggle-password');
            const target = targetId ? document.getElementById(targetId) : null;
            if (!target) {
                return;
            }

            const isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
            button.textContent = isPassword ? 'Sembunyikan' : 'Lihat';
        });
    });
}
