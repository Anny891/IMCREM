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
    const panels = [...form.querySelectorAll('[data-quote-panel]')];
    const indicators = [...form.querySelectorAll('[data-quote-indicator]')];
    const summaryClient = form.querySelector('[data-quote-client-summary]');
    const setStep = (step) => { panels.forEach(panel => { panel.hidden = Number(panel.dataset.quotePanel) !== step; panel.classList.toggle('quote-step--active', Number(panel.dataset.quotePanel) === step); }); indicators.forEach(item => { const number = Number(item.dataset.quoteIndicator); item.classList.toggle('is-active', number === step); item.classList.toggle('is-complete', number < step); if (number === step) item.setAttribute('aria-current', 'step'); else item.removeAttribute('aria-current'); }); currentStep = step; window.scrollTo({ top: 0, behavior: 'smooth' }); };
    let currentStep = Number(form.dataset.quoteStartStep || 1);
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
        if (summaryClient) summaryClient.textContent = client ? `Cliente registrado: ${client.nombre}` : (form.querySelector('[name="nombre_cliente"]')?.value.trim() ? `Cliente ocasional: ${form.querySelector('[name="nombre_cliente"]').value.trim()}` : 'Cliente ocasional');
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
        row.innerHTML = `<div class="quote-line__identity"><strong>${product.nombre}</strong><small>${product.codigo} · ${product.stock} ${product.unidad} disponibles</small><input type="hidden" name="detalles[${rowIndex}][producto_id]" value="${product.id}"></div><label class="quote-line__field"><span>Presentación</span><select name="detalles[${rowIndex}][presentacion_id]" data-presentation><option value="">Unidad base · ${money(product.precio)}</option>${product.presentaciones.map(item => `<option value="${item.id}" data-price="${item.precio}" data-equivalence="${item.equivalencia}">${item.nombre} · ${item.equivalencia} ${product.unidad} · ${money(item.precio)}</option>`).join('')}</select></label><label class="quote-line__field quote-line__quantity"><span>Cantidad</span><input name="detalles[${rowIndex}][cantidad]" data-qty type="number" min="${product.decimales ? '0.001' : '1'}" step="${product.decimales ? '0.001' : '1'}" value="${old?.cantidad || 1}" required></label><details class="quote-line__discount"><summary>Descuento</summary><select name="detalles[${rowIndex}][descuento_tipo]"><option value="monto">Lempiras</option><option value="porcentaje">%</option></select><input name="detalles[${rowIndex}][descuento_valor]" data-disc type="number" min="0" step="0.01" value="${old?.descuento || 0}"></details><div class="quote-line__total"><span>Subtotal</span><output data-line-total>${money(product.precio)}</output></div><button type="button" class="quote-line__remove" data-remove>Quitar</button><small class="quote-stock-warning" data-warning></small>`;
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
        const total = Math.max(0, original - discount);
        document.querySelector('[data-quote-total]').textContent = money(total);
    };
    search?.addEventListener('input', render);
    category?.addEventListener('change', render);
    clientSelect?.addEventListener('change', syncClientData);
    form.querySelector('[name="nombre_cliente"]')?.addEventListener('input', syncClientData);
    form.querySelectorAll('[name="descuento_valor"],[name="descuento_tipo"]').forEach(input => input.addEventListener('input', update));
    form.querySelector('[data-quote-next]')?.addEventListener('click', () => { const date = form.querySelector('[name="fecha_vencimiento"]'); if (!date?.checkValidity()) { date?.reportValidity(); return; } setStep(2); });
    form.querySelector('[data-quote-prev]')?.addEventListener('click', () => setStep(1));
    form.addEventListener('submit', event => { if (currentStep === 1) { event.preventDefault(); setStep(2); return; } if (form.dataset.submitting === 'true') { event.preventDefault(); return; } form.dataset.submitting = 'true'; const submit = form.querySelector('[data-quote-submit]'); if (submit) { submit.disabled = true; submit.textContent = 'Guardando…'; } });
    setStep(currentStep);
    syncClientData();
    render();
    existing.forEach(item => { const product = catalog.find(entry => String(entry.id) === String(item.producto_id)); if (product) add(product, item); });
    update();
});
