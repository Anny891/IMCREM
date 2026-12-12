document.addEventListener('DOMContentLoaded', () => {
    const dialogs = document.querySelectorAll('[data-caja-dialog]');
    const close = () => dialogs.forEach((dialog) => { dialog.hidden = true; });
    const open = (name) => {
        const dialog = document.querySelector(`[data-caja-dialog="${name}"]`);
        if (dialog) dialog.hidden = false;
    };
    document.querySelectorAll('[data-caja-modal]').forEach((button) => button.addEventListener('click', () => open(button.dataset.cajaModal)));
    document.querySelectorAll('[data-caja-close]').forEach((button) => button.addEventListener('click', close));
    dialogs.forEach((dialog) => dialog.addEventListener('click', (event) => { if (event.target === dialog) close(); }));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });

    const initial = document.querySelector('[data-caja-initial]');
    document.querySelectorAll('[data-caja-quick]').forEach((button) => button.addEventListener('click', () => {
        if (!initial) return;
        initial.value = button.dataset.cajaQuick;
        initial.dispatchEvent(new Event('input', { bubbles: true }));
    }));

    const counted = document.querySelector('[data-caja-counted]');
    const difference = document.querySelector('[data-caja-difference]');
    const state = document.querySelector('[data-caja-difference-state]');
    const notes = document.querySelector('[data-caja-close-form] textarea[name="observaciones"]');
    const updateDifference = () => {
        if (!counted) return;
        const expected = Number.parseFloat(counted.dataset.cajaExpected || '0');
        const value = Number.parseFloat(counted.value || '0');
        const delta = Math.round((value - expected) * 100) / 100;
        const balanced = Math.abs(delta) < 0.005;
        if (state) state.textContent = balanced ? 'Sin diferencia' : `L ${delta.toFixed(2)}`;
        if (difference) {
            difference.textContent = balanced ? 'El arqueo coincide con el efectivo esperado.' : 'Agrega una observación para justificar el faltante o sobrante.';
            difference.classList.toggle('is-balanced', balanced);
            difference.classList.toggle('is-different', !balanced);
        }
        if (notes) notes.setCustomValidity(balanced || notes.value.trim() ? '' : 'Indica observaciones cuando exista diferencia.');
    };
    counted?.addEventListener('input', updateDifference);
    notes?.addEventListener('input', updateDifference);
    updateDifference();

    document.querySelectorAll('[data-caja-open-form], [data-caja-close-form], [data-caja-dialog] form').forEach((form) => form.addEventListener('submit', () => {
        const submit = form.querySelector('button[type="submit"],button:not([data-caja-close])');
        if (submit) { submit.disabled = true; submit.dataset.originalText = submit.textContent; submit.textContent = 'Guardando…'; }
    }));
});
