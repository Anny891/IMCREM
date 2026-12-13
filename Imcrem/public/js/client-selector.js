document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-quote-form], [data-pos-form]').forEach((form) => {
        const select = form.querySelector('[data-select-name="cliente_id"]');
        if (!select) return;
        const directoryNode = form.querySelector('[data-client-directory]') || document.querySelector('[data-quote-clients]');
        const clients = JSON.parse(directoryNode?.textContent || '[]');
        const hidden = select.querySelector('[data-select-value]');
        const trigger = select.querySelector('[data-select-trigger]');
        const label = select.querySelector('[data-select-label]');
        const name = form.querySelector('[name="nombre_cliente"]');
        let phone = form.querySelector('[name="telefono_cliente"]');
        let rtn = form.querySelector('[name="rtn_cliente"]');
        const emptyLabel = form.matches('[data-pos-form]') ? 'Venta rápida (sin cliente)' : 'Cliente ocasional';

        if (!phone && form.matches('[data-pos-form]')) {
            const grid = select.closest('.form-grid');
            const extra = document.createElement('div');
            extra.className = 'form-grid client-selector-extra';
            extra.innerHTML = '<label class="form-field"><span>Teléfono opcional</span><input name="telefono_cliente" inputmode="numeric" maxlength="8"></label><label class="form-field"><span>RTN opcional</span><input name="rtn_cliente" inputmode="numeric" maxlength="14"></label>';
            grid?.insertAdjacentElement('afterend', extra);
            phone = extra.querySelector('[name="telefono_cliente"]');
            rtn = extra.querySelector('[name="rtn_cliente"]');
        }

        let clear = form.querySelector('[data-client-clear]');
        if (!clear) {
            clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'button button--small button--ghost client-clear';
            clear.textContent = '×';
            clear.title = 'Quitar cliente seleccionado';
            clear.setAttribute('aria-label', 'Quitar cliente seleccionado');
            trigger?.insertAdjacentElement('afterend', clear);
        }

        const selectedOption = () => select.querySelector('.search-select__option.is-selected');
        const sync = (replaceContact) => {
            const id = hidden?.value || '';
            const option = selectedOption();
            const client = clients.find((item) => String(item.id) === String(id)) || (id ? {
                telefono: option?.dataset.phone || '', rtn: option?.dataset.rtn || '',
            } : null);
            const registered = Boolean(id && client);
            if (name) { name.hidden = registered; if (registered) name.value = ''; }
            select.classList.toggle('has-client', registered);
            clear.hidden = !registered;
            if (replaceContact || !registered) {
                if (phone) phone.value = client?.telefono || '';
                if (rtn) rtn.value = client?.rtn || '';
            }
        };

        select.addEventListener('change', () => sync(true));
        clear.addEventListener('click', () => {
            hidden.value = '';
            label.textContent = emptyLabel;
            select.querySelectorAll('.search-select__option').forEach((item) => item.classList.remove('is-selected'));
            select.classList.remove('is-open');
            const panel = select.querySelector('[data-select-panel]');
            if (panel) panel.hidden = true;
            trigger?.setAttribute('aria-expanded', 'false');
            select.dispatchEvent(new Event('change'));
        });
        sync(false);
    });
});
