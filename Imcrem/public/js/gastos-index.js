document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-expense-filter]').forEach((form) => {
        const select = form.querySelector('[data-expense-period]');
        const rangeFields = form.querySelectorAll('[data-expense-range]');
        if (!select) return;
        const toggleRange = () => rangeFields.forEach((field) => { field.hidden = select.value !== 'rango'; });
        select.addEventListener('change', () => { toggleRange(); if (select.value !== 'rango') form.submit(); });
        toggleRange();
    });
});
