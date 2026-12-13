document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-quote-form]');
    if (!form) return;
    const catalog = JSON.parse(document.querySelector('[data-quote-catalog]')?.textContent || '[]');
    const existing = JSON.parse(document.querySelector('[data-quote-existing]')?.textContent || '[]');
    const cards = document.querySelector('[data-quote-products]');
    const lines = document.querySelector('[data-quote-lines]');
    const search = document.querySelector('[data-quote-search]');
    const category = document.querySelector('[data-quote-category]');
    const clients = JSON.parse(document.querySelector('[data-quote-clients]')?.textContent || '[]');
    const clientSelect = form.querySelector('[data-select-name="cliente_id"]');
    const phone = form.querySelector('[name="telefono_cliente"]');
    const rtn = form.querySelector('[name="rtn_cliente"]');
    let index = 0;
    const money = value => `L ${Number(value || 0).toFixed(2)}`;
    const productMatches = () => {
        const term = (search?.value || '').toLocaleLowerCase();
        const categoryId = category?.value || '';
        return catalog.filter(product => {
            const text = [product.nombre, product.codigo, product.marca].join(' ').toLocaleLowerCase();
            return (!term || text.includes(term)) && (!categoryId || String(product.categoria_id) === categoryId);
        });
    };
    const syncClientData = () => {
        const clientId = clientSelect?.querySelector('[data-select-value]')?.value || '';
        const client = clients.find(item => String(item.id) === String(clientId));
        if (phone) phone.value = client?.telefono || '';
        if (rtn) rtn.value = client?.rtn || '';
    };
    const render = () => {
        cards.innerHTML = '';
        productMatches().forEach(product => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'quote-product';
            button.innerHTML = `<strong>${product.nombre}</strong><small>${product.codigo} · ${money(product.precio)} · ${product.stock} ${product.unidad}</small><span>Agregar</span>`;
            button.onclick = () => add(product);
            cards.append(button);
        });
        document.querySelector('[data-quote-empty]').hidden = cards.children.length > 0;
    };
    const add = (product, old = null) => {
        const row = document.createElement('div');
        const rowIndex = index++;
        row.className = 'quote-line';
        row.dataset.product = product.id;
        row.innerHTML = `<div><strong>${product.nombre}</strong><small>${product.codigo} · stock actual ${product.stock}</small><input type="hidden" name="detalles[${rowIndex}][producto_id]" value="${product.id}"></div><select name="detalles[${rowIndex}][presentacion_id]" data-presentation><option value="">Unidad base · ${money(product.precio)}</option>${product.presentaciones.map(item => `<option value="${item.id}" data-price="${item.precio}" data-equivalence="${item.equivalencia}">${item.nombre} · ${item.equivalencia} ${product.unidad} · ${money(item.precio)}</option>`).join('')}</select><input name="detalles[${rowIndex}][cantidad]" data-qty type="number" min="${product.decimales ? '0.001' : '1'}" step="${product.decimales ? '0.001' : '1'}" value="${old?.cantidad || 1}" required><details><summary>Descuento</summary><select name="detalles[${rowIndex}][descuento_tipo]"><option value="monto">Lempiras</option><option value="porcentaje">%</option></select><input name="detalles[${rowIndex}][descuento_valor]" data-disc type="number" min="0" step="0.01" value="${old?.descuento || 0}"></details><output data-line-total>${money(product.precio)}</output><button type="button" data-remove>Quitar</button><small class="quote-stock-warning" data-warning></small>`;
        lines.append(row);
        if (old?.presentacion_id) row.querySelector('[data-presentation]').value = old.presentacion_id;
        row.querySelectorAll('input,select').forEach(input => input.addEventListener('input', update));
        row.querySelector('[data-remove]').onclick = () => { row.remove(); update(); };
        update();
    };
    const update = () => {
        let original = 0; let discount = 0;
        lines.querySelectorAll('.quote-line').forEach(row => {
            const product = catalog.find(item => String(item.id) === row.dataset.product);
            const option = row.querySelector('[data-presentation]').selectedOptions[0];
            const price = Number(option?.dataset.price || product.precio);
            const quantity = Number(row.querySelector('[data-qty]').value || 0);
            const gross = quantity * price; const value = Number(row.querySelector('[data-disc]').value || 0);
            const type = row.querySelector('[data-disc]').previousElementSibling.value;
            const lineDiscount = type === 'porcentaje' ? gross * value / 100 : value;
            original += gross; discount += Math.min(lineDiscount, gross);
            row.querySelector('[data-line-total]').textContent = money(gross - Math.min(lineDiscount, gross));
            row.querySelector('[data-warning]').textContent = quantity * Number(option?.dataset.equivalence || 1) > product.stock ? 'Supera existencias actuales; se validará al vender.' : '';
        });
        const generalValue = Number(form.querySelector('[name="descuento_valor"]')?.value || 0);
        const generalType = form.querySelector('[name="descuento_tipo"]')?.value;
        const general = generalType === 'porcentaje' ? (original - discount) * generalValue / 100 : generalValue;
        discount += Math.min(general, Math.max(0, original - discount));
        document.querySelector('[data-quote-original]').textContent = money(original);
        document.querySelector('[data-quote-discount]').textContent = money(discount);
        document.querySelector('[data-quote-total]').textContent = money(Math.max(0, original - discount));
    };
    search?.addEventListener('input', render);
    category?.addEventListener('change', render);
    clientSelect?.addEventListener('change', syncClientData);
    form.querySelectorAll('[name="descuento_valor"],[name="descuento_tipo"]').forEach(input => input.addEventListener('input', update));
    render();
    existing.forEach(item => { const product = catalog.find(entry => String(entry.id) === String(item.producto_id)); if (product) add(product, item); });
    update();
});
