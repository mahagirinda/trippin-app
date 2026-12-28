/**
 * Tripin Currency / Numeric Input Formatter
 *
 * Menampilkan pemisah ribuan titik (1000000 -> 1.000.000) pada input tampilan,
 * sementara input hidden pendamping mengirimkan angka mentah (1000000) ke backend.
 */

export function normalizeRawDigits(value) {
    const digits = String(value ?? '').replace(/\D+/g, '');
    if (digits === '') {
        return '';
    }

    return digits.replace(/^0+(?=\d)/, '');
}

export function formatIndonesianNumber(value) {
    const raw = normalizeRawDigits(value);
    if (raw === '') {
        return '';
    }

    return raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function findCaretPositionForDigitIndex(formattedValue, digitCountBeforeCaret) {
    if (digitCountBeforeCaret <= 0) {
        return 0;
    }

    let seenDigits = 0;
    for (let i = 0; i < formattedValue.length; i++) {
        if (/\d/.test(formattedValue[i])) {
            seenDigits++;
            if (seenDigits === digitCountBeforeCaret) {
                return i + 1;
            }
        }
    }

    return formattedValue.length;
}

function getHiddenInput(displayInput) {
    if (!displayInput) return null;
    if (displayInput._currencyHiddenInput) {
        return displayInput._currencyHiddenInput;
    }

    const parent = displayInput.parentElement;
    if (!parent) return null;

    const targetId = displayInput.id || '';
    if (targetId) {
        return parent.querySelector(`input[type="hidden"][data-currency-raw-for="${CSS.escape(targetId)}"]`);
    }

    return null;
}

function syncDisplayAndHidden(displayInput, preserveCaret = false) {
    if (!displayInput) return;

    const currentValue = displayInput.value ?? '';
    let digitsBeforeCaret = 0;
    if (preserveCaret && typeof displayInput.selectionStart === 'number') {
        const prefix = currentValue.slice(0, displayInput.selectionStart);
        digitsBeforeCaret = (prefix.match(/\d/g) || []).length;
    }

    const raw = normalizeRawDigits(currentValue);
    const formatted = formatIndonesianNumber(raw);

    if (displayInput.value !== formatted) {
        displayInput.value = formatted;
    }

    const hiddenInput = getHiddenInput(displayInput);
    if (hiddenInput) {
        hiddenInput.value = raw;
    }

    if (preserveCaret && typeof displayInput.setSelectionRange === 'function') {
        const nextPos = findCaretPositionForDigitIndex(formatted, digitsBeforeCaret);
        try {
            displayInput.setSelectionRange(nextPos, nextPos);
        } catch {
            // Abaikan pada browser yang menolak setSelectionRange saat blur
        }
    }
}

function bindCurrencyInput(displayInput) {
    if (!displayInput || displayInput.dataset.currencyInitialized === '1') {
        return;
    }

    displayInput.dataset.currencyInitialized = '1';

    const originalName = displayInput.getAttribute('name') || displayInput.dataset.currencyName || '';
    if (originalName) {
        displayInput.dataset.currencyName = originalName;

        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = originalName;
        if (displayInput.id) {
            hiddenInput.dataset.currencyRawFor = displayInput.id;
        }
        hiddenInput.dataset.currencyRaw = '1';

        displayInput.removeAttribute('name');
        displayInput.insertAdjacentElement('afterend', hiddenInput);
        displayInput._currencyHiddenInput = hiddenInput;
    }

    // Format nilai awal (termasuk nilai old() atau nilai edit dari server)
    syncDisplayAndHidden(displayInput, false);

    displayInput.addEventListener('input', () => {
        syncDisplayAndHidden(displayInput, true);
    });

    displayInput.addEventListener('blur', () => {
        syncDisplayAndHidden(displayInput, false);
    });

    const form = displayInput.closest('form');
    if (form && form.dataset.currencyFormBound !== '1') {
        form.dataset.currencyFormBound = '1';

        form.addEventListener(
            'submit',
            () => {
                form.querySelectorAll('input[data-currency-input]').forEach((input) => {
                    syncDisplayAndHidden(input, false);
                });
            },
            true
        );

        form.addEventListener('reset', () => {
            setTimeout(() => {
                form.querySelectorAll('input[data-currency-input]').forEach((input) => {
                    syncDisplayAndHidden(input, false);
                });
            }, 0);
        });
    }
}

export function setCurrencyInputValue(inputOrId, value) {
    const el = typeof inputOrId === 'string' ? document.getElementById(inputOrId) : inputOrId;
    if (!el) return;

    if (el.dataset.currencyInitialized !== '1') {
        bindCurrencyInput(el);
    }

    el.value = value === null || value === undefined ? '' : String(value);
    syncDisplayAndHidden(el, false);
}

export function getCurrencyRawValue(inputOrId) {
    const el = typeof inputOrId === 'string' ? document.getElementById(inputOrId) : inputOrId;
    if (!el) return '';

    return normalizeRawDigits(el.value);
}

export function initCurrencyInputs(root = document) {
    if (!root || !root.querySelectorAll) return;
    root.querySelectorAll('input[data-currency-input]').forEach((input) => {
        bindCurrencyInput(input);
    });
}

export const TripinCurrencyInput = {
    init: initCurrencyInputs,
    setValue: setCurrencyInputValue,
    getRawValue: getCurrencyRawValue,
    format: formatIndonesianNumber,
    normalize: normalizeRawDigits,
};
