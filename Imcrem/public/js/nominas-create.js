document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-payroll-create]');
    if (!form) return;
    const frequency = form.querySelector('[data-frequency]');
    const start = form.querySelector('[data-start]');
    const end = form.querySelector('[data-end]');
    const cards = [...form.querySelectorAll('[data-employee]')];
    const selectAll = form.querySelector('[data-select-all]');
    const generate = form.querySelector('[data-generate]');
    const error = form.querySelector('[data-payroll-create-error]');
    const parse = value => { const [year, month, day] = value.split('-').map(Number); return new Date(year, month - 1, day); };
    const date = value => `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, '0')}-${String(value.getDate()).padStart(2, '0')}`;
    const period = () => {
        const now = new Date(); const weekday = now.getDay() || 7;
        if (frequency.value === 'semanal') { const monday = new Date(now); monday.setDate(now.getDate() - weekday + 1); const sunday = new Date(monday); sunday.setDate(monday.getDate() + 6); start.value = date(monday); end.value = date(sunday); }
        else if (frequency.value === 'quincenal') { const first = now.getDate() <= 15 ? 1 : 16; start.value = date(new Date(now.getFullYear(), now.getMonth(), first)); end.value = date(new Date(now.getFullYear(), now.getMonth(), first === 1 ? 15 : 0)); }
        else { start.value = date(new Date(now.getFullYear(), now.getMonth(), 1)); end.value = date(new Date(now.getFullYear(), now.getMonth() + 1, 0)); }
    };
    const valid = () => {
        if (!start.value || !end.value) return 'Indica el inicio y el fin del período.';
        const from = parse(start.value); const to = parse(end.value);
        if (to < from) return 'La fecha final debe ser igual o posterior a la inicial.';
        if (frequency.value === 'semanal' && ((to - from) !== 6 * 86400000 || from.getDay() !== 1)) return 'El período semanal debe ser de lunes a domingo.';
        if (frequency.value === 'quincenal' && !(from.getDate() === 1 && to.getDate() === 15 || from.getDate() === 16 && to.getDate() === new Date(from.getFullYear(), from.getMonth() + 1, 0).getDate())) return 'El período quincenal no es válido.';
        if (frequency.value === 'mensual' && (from.getDate() !== 1 || to.getDate() !== new Date(from.getFullYear(), from.getMonth() + 1, 0).getDate())) return 'El período mensual debe cubrir el mes completo.';
        return '';
    };
    const payrolls = card => { try { return JSON.parse(card.dataset.payrollPeriods || '[]'); } catch { return []; } };
    const existingState = card => {
        const match = payrolls(card).filter(item => item.inicio === start.value && item.fin === end.value && ['pendiente', 'pagada'].includes(item.estado));
        if (match.some(item => item.estado === 'pagada')) return 'pagada';
        if (match.some(item => item.estado === 'pendiente')) return 'pendiente';
        return '';
    };
    const update = () => {
        let total = 0; let count = 0; let visible = 0;
        cards.forEach(card => {
            const box = card.querySelector('[data-employee-check]'); const status = card.querySelector('[data-employee-status]');
            const sameFrequency = card.dataset.frequencyValue === frequency.value; const hired = !end.value || parse(card.dataset.hireDate) <= parse(end.value); const eligible = sameFrequency && hired;
            const state = eligible ? existingState(card) : ''; card.hidden = !eligible; box.disabled = Boolean(state);
            if (state || !eligible) box.checked = false;
            status.textContent = state === 'pagada' ? 'Pagada · no seleccionable' : state === 'pendiente' ? 'Pendiente de pago · no seleccionable' : eligible ? 'Sin nómina generada · seleccionable' : '';
            status.dataset.state = state || (eligible ? 'missing' : 'hidden');
            if (eligible) visible++;
            if (eligible && box.checked && !box.disabled) { count++; const salary = Number(card.dataset.salary) || 0; const amount = frequency.value === 'semanal' ? salary * 12 / 52 : frequency.value === 'quincenal' ? salary / 2 : salary; total += amount; card.querySelector('[data-employee-pay]').textContent = `L ${amount.toFixed(2)}`; }
        });
        selectAll.checked = visible > 0 && cards.filter(card => !card.hidden && !card.querySelector('[data-employee-check]').disabled).every(card => card.querySelector('[data-employee-check]').checked);
        form.querySelector('[data-selected-count]').textContent = count; form.querySelector('[data-period-label]').textContent = start.value && end.value ? `${start.value} – ${end.value}` : '—'; form.querySelector('[data-estimated-total]').textContent = `L ${total.toFixed(2)}`;
        const message = valid() || (!visible ? `No hay empleados elegibles con frecuencia de pago ${frequency.value}.` : ''); error.textContent = message; error.hidden = !message; generate.disabled = Boolean(message) || !count;
    };
    frequency.addEventListener('change', () => { period(); cards.forEach(card => card.querySelector('[data-employee-check]').checked = false); update(); cards.forEach(card => { if (!card.hidden && !card.querySelector('[data-employee-check]').disabled) card.querySelector('[data-employee-check]').checked = true; }); update(); });
    [start, end].forEach(input => input.addEventListener('change', update));
    cards.forEach(card => card.querySelector('[data-employee-check]').addEventListener('change', update));
    selectAll.addEventListener('change', () => { cards.forEach(card => { const box = card.querySelector('[data-employee-check]'); if (!card.hidden && !box.disabled) box.checked = selectAll.checked; }); update(); });
    form.addEventListener('submit', event => { update(); if (generate.disabled) event.preventDefault(); });
    period(); frequency.dispatchEvent(new Event('change'));
});
