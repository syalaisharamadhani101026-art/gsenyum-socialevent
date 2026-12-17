'use strict';

document.querySelectorAll('[data-toggle]').forEach((button) => {
    const target = document.getElementById(button.dataset.toggle);
    if (!target) return;
    button.addEventListener('click', () => {
        const open = target.classList.toggle('open');
        button.setAttribute('aria-expanded', String(open));
        if (target.id === 'admin-sidebar') {
            document.querySelector('[data-close-sidebar]').hidden = !open;
            if (open) target.querySelector('a')?.focus();
        }
    });
}
);

const closeMenus = () => {
    document.querySelectorAll('[data-toggle]').forEach((button) => {
        document.getElementById(button.dataset.toggle)?.classList.remove('open');
        button.setAttribute('aria-expanded', 'false');
    });
    const overlay = document.querySelector('[data-close-sidebar]');
    if (overlay) overlay.hidden = true;
};

document.querySelector('[data-close-sidebar]')?.addEventListener('click', closeMenus);
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        const expanded = document.querySelector('[data-toggle][aria-expanded="true"]');
        closeMenus();
        expanded?.focus();
    }
});
document.querySelectorAll('.customer-nav a').forEach((link) => link.addEventListener('click', closeMenus));

document.querySelector('[data-password-toggle]')?.addEventListener('click', (event) => {
    const button = event.currentTarget;
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    button.textContent = reveal ? 'Sembunyikan' : 'Tampilkan';
    button.setAttribute('aria-pressed', String(reveal));
});

const rupiahPattern = /^(?:[0-9]+|[1-9][0-9]{0,2}(?:\.[0-9]{3})+)$/;
const rupiahNumber = (value) => rupiahPattern.test(value) ? Number(value.replaceAll('.', '')) : NaN;
const formatRupiahInput = (input, editing = false, pasted = false, inserted = null) => {
    const raw = input.value;
    const continuedEdit = editing && !pasted && inserted !== '.' && input.dataset.rupiahValid === 'true' && /^[0-9.]+$/.test(raw);
    const valid = raw === '' || rupiahPattern.test(raw) || continuedEdit;
    const digits = raw.replaceAll('.', '').replace(/^0+(?=[0-9])/, '');
    if (!valid || digits.length > 12) {
        input.dataset.rupiahValid = 'false';
        input.setCustomValidity('Isi rupiah bulat maksimal 999.999.999.999, tanpa desimal atau angka negatif.');
        return;
    }
    const digitsBeforeCaret = raw.slice(0, input.selectionStart ?? raw.length).replace(/[^0-9]/g, '').length;
    input.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
    input.dataset.rupiahValid = 'true';
    input.setCustomValidity('');
    if (document.activeElement === input) {
        let position = 0;
        let count = 0;
        while (position < input.value.length && count < digitsBeforeCaret) {
            if (/[0-9]/.test(input.value[position])) count++;
            position++;
        }
        input.setSelectionRange(position, position);
    }
};

document.querySelectorAll('[data-rupiah-form] input[data-rupiah-input]:not([data-estimate-amount])').forEach((input) => {
    let pasting = false;
    input.addEventListener('paste', () => {
        pasting = true;
        queueMicrotask(() => { pasting = false; });
    });
    input.addEventListener('input', (event) => {
        formatRupiahInput(input, true, pasting || event.inputType === 'insertFromPaste', event.data);
    });
    formatRupiahInput(input);
});

document.querySelectorAll('[data-cost-editor], [data-estimate-summary]').forEach((editor) => {
    const pasting = new WeakSet();
    const initializeAmounts = () => editor.querySelectorAll('[data-rupiah-input]').forEach((input) => formatRupiahInput(input));
    const updateTotal = () => {
        let total = 0;
        editor.querySelectorAll('[data-estimate-amount]').forEach((input) => {
            const amount = input.hasAttribute('data-rupiah-input') ? rupiahNumber(input.value) : Number(input.value);
            if (Number.isSafeInteger(amount) && amount >= 0) total += amount;
        });
        editor.querySelector('[data-estimate-total]').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        const empty = editor.querySelector('[data-cost-empty]');
        if (empty) empty.hidden = editor.querySelectorAll('[data-cost-row]').length > 0;
        const add = editor.querySelector('[data-add-cost]');
        if (add) add.disabled = editor.querySelectorAll('[data-cost-row]').length >= 50;
    };
    editor.addEventListener('paste', (event) => {
        if (event.target.matches('[data-rupiah-input]')) {
            pasting.add(event.target);
            queueMicrotask(() => pasting.delete(event.target));
        }
    });
    editor.addEventListener('input', (event) => {
        if (event.target.matches('[data-rupiah-input]')) {
            formatRupiahInput(event.target, true, pasting.has(event.target) || event.inputType === 'insertFromPaste', event.data);
        }
        updateTotal();
    });
    editor.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-cost]')) {
            event.target.closest('[data-cost-row]').remove();
            updateTotal();
        }
    });
    editor.querySelector('[data-add-cost]')?.addEventListener('click', () => {
        if (editor.querySelectorAll('[data-cost-row]').length >= 50) return;
        const index = editor.dataset.nextIndex++;
        const fragment = editor.querySelector('[data-cost-template]').content.cloneNode(true);
        fragment.querySelectorAll('[name], [id], [for]').forEach((node) => {
            ['name', 'id', 'for'].forEach((attribute) => {
                if (node.hasAttribute(attribute)) node.setAttribute(attribute, node.getAttribute(attribute).replaceAll('__INDEX__', index));
            });
        });
        editor.querySelector('[data-cost-rows]').append(fragment);
        initializeAmounts();
        editor.querySelector('[data-cost-rows]').lastElementChild.querySelector('input')?.focus();
        updateTotal();
    });
    initializeAmounts();
    updateTotal();
});

const confirmation = document.getElementById('status-confirmation');
if (confirmation) {
    let pendingForm = null;
    document.querySelectorAll('form[data-confirm-title]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') return;
            if (typeof confirmation.showModal !== 'function') {
                if (!window.confirm(form.dataset.confirmTitle + '\n' + form.dataset.confirmMessage)) event.preventDefault();
                return;
            }
            event.preventDefault();
            pendingForm = form;
            confirmation.querySelector('#confirmation-title').textContent = form.dataset.confirmTitle;
            confirmation.querySelector('#confirmation-message').textContent = form.dataset.confirmMessage;
            confirmation.showModal();
            confirmation.querySelector('[data-cancel-confirm]').focus();
        });
    });
    confirmation.querySelector('[data-cancel-confirm]').addEventListener('click', () => confirmation.close());
    confirmation.addEventListener('close', () => {
        pendingForm?.querySelector('button[type="submit"]')?.focus();
        pendingForm = null;
    });
    confirmation.querySelector('[data-accept-confirm]').addEventListener('click', () => {
        if (!pendingForm) return;
        const form = pendingForm;
        form.dataset.confirmed = 'true';
        confirmation.close();
        form.requestSubmit();
    });
}


document.querySelectorAll('[data-reservation-confirm]').forEach((form) => {
    const checkbox = form.querySelector('[name="confirm"]');
    const button = form.querySelector('[data-confirm-reservation]');
    const updateConfirmationButton = () => {
        button.disabled = !checkbox.checked;
    };
    checkbox.addEventListener('change', updateConfirmationButton);
    window.addEventListener('pageshow', updateConfirmationButton);
    updateConfirmationButton();
});

const ticketPicker = document.querySelector('[data-ticket-picker]');
const reservationForm = document.querySelector('[data-reservation-form]');
if (ticketPicker && reservationForm) {
    const savedNames = new Map();
    const quantityInput = ticketPicker.querySelector('[name="quantity"]');
    const notice = document.getElementById('ticket-quantity-notice');
    const available = Number(ticketPicker.dataset.available);
    const maxTickets = Number(ticketPicker.dataset.maxTickets);
    const showQuantityNotice = (message) => {
        if (!notice || typeof notice.showModal !== 'function') {
            window.alert(message);
            quantityInput.focus();
            return;
        }
        notice.querySelector('#ticket-quantity-notice-message').textContent = message;
        if (!notice.open) notice.showModal();
        notice.querySelector('[data-close-quantity-notice]').focus();
    };
    const quantityIsValid = (minimum = 0) => {
        const quantity = Number(quantityInput.value);
        let message = '';
        if (quantityInput.value.trim() === '' || !Number.isSafeInteger(quantity) || quantity < minimum) {
            message = 'Masukkan jumlah tiket berupa bilangan bulat, minimal ' + minimum + '.';
        } else if (quantity > available) {
            message = 'Kapasitas tidak mencukupi. Tersedia ' + available + ' tiket. Silakan kurangi jumlah tiket.';
        } else if (quantity > maxTickets) {
            message = 'Maksimal ' + maxTickets + ' tiket per reservasi. Silakan kurangi jumlah tiket.';
        }
        if (message) showQuantityNotice(message);
        return message === '';
    };

    const applyQuantity = (focusHolder = false) => {
        if (!quantityIsValid()) return false;
        const quantity = Number(quantityInput.value);
        const fields = reservationForm.querySelector('[data-holder-fields]');
        fields.querySelectorAll('input').forEach((input, index) => savedNames.set(index, input.value));
        fields.replaceChildren();
        for (let index = 0; index < quantity; index++) {
            const fragment = reservationForm.querySelector('[data-holder-template]').content.cloneNode(true);
            fragment.querySelectorAll('[name], [id], [for], label').forEach((node) => {
                ['name', 'id', 'for'].forEach((attribute) => {
                    if (node.hasAttribute(attribute)) node.setAttribute(attribute, node.getAttribute(attribute).replaceAll('__INDEX__', index));
                });
                if (node.tagName === 'LABEL') node.textContent = 'Pemegang tiket ' + (index + 1) + ' *';
            });
            fragment.querySelector('input').value = savedNames.get(index) || '';
            fields.append(fragment);
        }
        reservationForm.querySelector('[data-ticket-quantity]').value = quantity;
        reservationForm.querySelector('[data-holder-empty]').hidden = quantity > 0;
        if (focusHolder) fields.querySelector('input')?.focus();
        return true;
    };
    quantityInput.addEventListener('change', () => applyQuantity());
    ticketPicker.addEventListener('submit', (event) => {
        event.preventDefault();
        applyQuantity(true);
    });
    reservationForm.addEventListener('submit', (event) => {
        if (!quantityIsValid(1)) {
            event.preventDefault();
            return;
        }
        if (Number(reservationForm.querySelector('[data-ticket-quantity]').value) !== Number(quantityInput.value)) {
            applyQuantity();
            if (!reservationForm.reportValidity()) event.preventDefault();
        }
    });
    notice?.querySelector('[data-close-quantity-notice]').addEventListener('click', () => notice.close());
    notice?.addEventListener('close', () => quantityInput.focus());
    if (notice?.dataset.message) showQuantityNotice(notice.dataset.message);
}

/* Copy-to-clipboard untuk kode reservasi dan kode tiket */
(function () {
    function fallbackCopy(text) {
        const area = document.createElement('textarea');
        area.value = text;
        area.readOnly = true;
        area.tabIndex = -1;
        area.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0';
        document.body.appendChild(area);
        try {
            area.select();
            area.setSelectionRange(0, text.length);
            return document.execCommand('copy') === true;
        } catch (_) {
            return false;
        } finally {
            area.remove();
        }
    }

    document.querySelectorAll('[data-copy-code]').forEach((button) => {
        let busy = false;
        let resetFeedback;
        button.addEventListener('click', async (event) => {
            event.preventDefault();
            if (busy) return;
            const group = button.closest('[data-copy-group]');
            const feedback = group?.querySelector('[data-copy-feedback]');
            const code = group?.querySelector('[data-copy-value]');
            const text = (button.dataset.copyCode || '').trim();
            if (!feedback || !code || !text) return;
            busy = true;
            clearTimeout(resetFeedback);
            feedback.textContent = '';
            feedback.classList.remove('copy-failed');
            button.classList.remove('copy-success');
            let copied = false;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                }
            } catch (_) { /* Try the browser's synchronous copy command next. */ }
            if (!copied) copied = fallbackCopy(text);
            button.focus({ preventScroll: true });
            if (copied) {
                feedback.textContent = 'Kode disalin';
                button.classList.add('copy-success');
                resetFeedback = setTimeout(() => {
                    feedback.textContent = '';
                    button.classList.remove('copy-success');
                }, 4000);
            } else {
                feedback.textContent = 'Belum bisa menyalin. Pilih teks kode, lalu salin secara manual.';
                feedback.classList.add('copy-failed');
                code.focus({ preventScroll: true });
                const selection = window.getSelection();
                if (selection) {
                    const range = document.createRange();
                    range.selectNodeContents(code);
                    selection.removeAllRanges();
                    selection.addRange(range);
                }
            }
            busy = false;
        });
    });
})();

