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
});
