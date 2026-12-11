document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-employee-form]').forEach((form) => {
        const cargo = form.querySelector('[data-cargo-select]');
        const customCargo = form.querySelector('[data-custom-cargo]');
        const customCargoInput = form.querySelector('[data-custom-cargo-input]');
        const updateCargo = () => {
            const isCustom = cargo?.value === 'Otro';
            if (customCargo) customCargo.hidden = !isCustom;
            if (customCargoInput) { customCargoInput.disabled = !isCustom; customCargoInput.required = isCustom; }
        };
        cargo?.addEventListener('change', updateCargo);
        updateCargo();
        const toggle = form.querySelector('[data-create-account]');
        const fields = form.querySelector('[data-account-fields]');
        const email = form.querySelector('[name="email"]');
        const update = () => {
            if (!toggle || !fields) return;
            fields.hidden = !toggle.checked;
            if (email) email.required = toggle.checked;
            fields.querySelectorAll('[data-account-required]').forEach((input) => {
                input.required = toggle.checked;
                input.disabled = !toggle.checked;
            });
        };
        toggle?.addEventListener('change', update);
        update();
    });
});
