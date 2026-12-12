document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-expense-form]').forEach((form) => {
        const concept = form.querySelector('[name="concepto"]');
        const amount = form.querySelector('[data-expense-amount]');
        const summary = form.querySelector('[data-expense-summary]');
        const submit = form.querySelector('[data-expense-submit]');
        const updateSummary = () => {
            const value = Number.parseFloat(amount?.value || '0');
            if (summary) summary.textContent = `L ${(Number.isFinite(value) ? value : 0).toFixed(2)}`;
        };
        form.querySelectorAll('[data-expense-concept]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!concept) return;
                concept.value = button.dataset.expenseConcept || '';
                concept.focus();
                form.querySelectorAll('[data-expense-concept]').forEach((item) => item.classList.toggle('is-selected', item === button));
            });
        });
        amount?.addEventListener('input', updateSummary);
        form.addEventListener('submit', () => {
            if (!submit) return;
            submit.disabled = true;
            submit.dataset.originalText = submit.textContent;
            submit.textContent = 'Registrando…';
        });
        updateSummary();
    });
});
