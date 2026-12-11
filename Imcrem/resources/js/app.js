document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('[data-sidebar]');
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const scrim = document.querySelector('[data-sidebar-scrim]');
    const setSidebar = (open) => {
        if (!sidebar || !toggle || !scrim) return;
        sidebar.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        scrim.hidden = !open;
    };
    toggle?.addEventListener('click', () => setSidebar(!sidebar?.classList.contains('is-open')));
    scrim?.addEventListener('click', () => setSidebar(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.textContent = visible ? 'Mostrar' : 'Ocultar';
            button.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            button.setAttribute('aria-pressed', String(!visible));
        });
    });
    document.querySelectorAll('[data-admin-password]').forEach((input) => {
        if (!input.id) input.id = 'user-password';
    });

    document.querySelectorAll('[data-login-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[data-login-submit]');
            if (!button) return;
            button.disabled = true;
            button.classList.add('is-loading');
            form.setAttribute('aria-busy', 'true');
            const label = button.querySelector('[data-submit-label]');
            if (label) label.textContent = 'Validando…';
        });
    });
    document.querySelectorAll('[data-company-wizard]').forEach((form) => {
        const steps = [...form.querySelectorAll('fieldset[data-step]')]; const indicators = [...form.querySelectorAll('.wizard-steps span')]; let current = 0;
        const show = (index) => { current = index; steps.forEach((step, i) => { step.hidden = i !== current; indicators[i]?.classList.toggle('is-current', i === current); indicators[i]?.classList.toggle('is-complete', i < current); }); };
        form.querySelectorAll('[data-next]').forEach((button) => button.addEventListener('click', () => { const fields = [...steps[current].querySelectorAll('input, textarea, select')]; if (fields.every((field) => field.checkValidity())) show(Math.min(current + 1, steps.length - 1)); else fields.find((field) => !field.checkValidity())?.reportValidity(); }));
        form.querySelectorAll('[data-prev]').forEach((button) => button.addEventListener('click', () => show(Math.max(current - 1, 0))));
    });
    const filter = document.querySelector('[data-company-filter]'); const search = document.querySelector('[data-company-search]'); const results = document.querySelector('[data-company-results]'); let timer;
    const refreshCompanies = () => { if (!filter || !results) return; const params = new URLSearchParams(new FormData(filter)); params.set('page', '1'); fetch(`${filter.action}?${params}`, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } }).then((response) => response.text()).then((html) => { const parsed = new DOMParser().parseFromString(html, 'text/html'); const next = parsed.querySelector('[data-company-results]'); if (next) results.innerHTML = next.innerHTML; }); };
    search?.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refreshCompanies, 350); }); filter?.querySelectorAll('select').forEach((select) => select.addEventListener('change', refreshCompanies));
    const userFilter = document.querySelector('[data-user-filter]'); const userSearch = document.querySelector('[data-user-search]'); let userTimer;
    userSearch?.addEventListener('input', () => { clearTimeout(userTimer); userTimer = setTimeout(() => userFilter?.requestSubmit(), 350); }); userFilter?.querySelectorAll('select').forEach((select) => select.addEventListener('change', () => userFilter.requestSubmit()));
    document.querySelectorAll('[data-tabs]').forEach((tabs) => { const buttons = [...tabs.querySelectorAll('[data-tab]')]; const panels = [...tabs.querySelectorAll('[data-tab-panel]')]; buttons.forEach((button, index) => button.addEventListener('click', () => { const key = button.dataset.tab; buttons.forEach((item) => { const active = item === button; item.classList.toggle('is-active', active); item.setAttribute('aria-selected', String(active)); }); panels.forEach((panel) => { const active = panel.dataset.tabPanel === key; panel.hidden = !active; panel.classList.toggle('is-active', active); }); button.focus(); })); buttons.forEach((button, index) => button.addEventListener('keydown', (event) => { if (!['ArrowRight', 'ArrowLeft'].includes(event.key)) return; event.preventDefault(); buttons[(index + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length].focus(); })); });
    const filterRows = (searchSelector, filterSelector, rowSelector, emptySelector) => { const searchInput = document.querySelector(searchSelector); const filterInput = filterSelector ? document.querySelector(filterSelector) : null; const rows = [...document.querySelectorAll(rowSelector)]; const empty = document.querySelector(emptySelector); const apply = () => { const term = (searchInput?.value || '').toLocaleLowerCase(); const access = filterInput?.value || ''; let visible = 0; rows.forEach((row) => { const match = (!term || row.dataset.search.includes(term)) && (!access || row.dataset.default === access); row.hidden = !match; if (match) visible += 1; }); if (empty) empty.hidden = visible > 0; }; searchInput?.addEventListener('input', apply); filterInput?.addEventListener('change', apply); };
    filterRows('[data-permission-search]', '[data-permission-filter]', '[data-permission-row]', '[data-permission-empty]'); filterRows('[data-assignment-search]', '', '[data-assignment-row]', '[data-assignment-empty]');
    const auditFilter = document.querySelector('[data-audit-filter]'); const auditSearch = document.querySelector('[data-audit-search]'); let auditTimer; auditSearch?.addEventListener('input', () => { clearTimeout(auditTimer); auditTimer = setTimeout(() => auditFilter?.requestSubmit(), 450); }); auditFilter?.querySelectorAll('select,input[type="date"]').forEach((input) => input.addEventListener('change', () => auditFilter.requestSubmit()));
});
