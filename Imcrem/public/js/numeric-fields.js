(function () {
    const rules = {
        dni: { length: 13, label: 'DNI' },
        rtn: { length: 14, label: 'RTN' },
        telefono: { length: 8, label: 'teléfono' },
        whatsapp: { length: 8, label: 'WhatsApp' },
        telefono_cliente: { length: 8, label: 'teléfono' },
        rtn_cliente: { length: 14, label: 'RTN' },
        modal_telefono: { length: 8, label: 'teléfono' },
    };

    function bind(input, rule) {
        input.type = 'text';
        input.inputMode = 'numeric';
        input.maxLength = rule.length;
        input.pattern = '[0-9]{' + rule.length + '}';
        input.title = 'Ingresa exactamente ' + rule.length + ' dígitos numéricos.';
        const normalize = () => {
            const value = input.value.replace(/\D/g, '').slice(0, rule.length);
            if (input.value !== value) input.value = value;
            input.setCustomValidity('');
        };
        input.addEventListener('input', normalize);
        input.addEventListener('paste', () => requestAnimationFrame(normalize));
        input.addEventListener('invalid', () => {
            if (input.value && input.value.length !== rule.length) input.setCustomValidity(rule.label + ': ingresa exactamente ' + rule.length + ' dígitos.');
        });
        input.addEventListener('blur', () => {
            if (input.value && input.value.length !== rule.length) input.setCustomValidity(rule.label + ': ingresa exactamente ' + rule.length + ' dígitos.');
        });
    }

    function init() {
        Object.entries(rules).forEach(([name, rule]) => document.querySelectorAll('input[name="' + name + '"]').forEach((input) => {
            if (!input.dataset.numericBound) { input.dataset.numericBound = 'true'; bind(input, rule); }
        }));
    }

    document.addEventListener('DOMContentLoaded', init);
    new MutationObserver(init).observe(document.documentElement, { childList: true, subtree: true });
}());
