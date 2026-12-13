document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-purchase-editor]').forEach((form) => {
        const catalog = JSON.parse(form.parentElement.querySelector('[data-purchase-catalog]')?.textContent || '[]');
        const canSeeCosts = JSON.parse(form.parentElement.querySelector('[data-purchase-permissions]')?.textContent || '{}').costos;
        const rows = form.querySelector('[data-purchase-rows]'); const template = form.querySelector('[data-purchase-template]');
        const details = form.querySelector('[data-purchase-details]'); const total = form.querySelector('[data-purchase-total]');
        const clean = (value) => (value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const plural = (value) => { const word = clean(value); if (word === 'unidad') return 'unidades'; if (word === 'caja') return 'cajas'; if (word === 'paquete') return 'paquetes'; return word.endsWith('s') ? value : `${value}s`; };
        const closePickers = () => document.querySelectorAll('[data-product-panel]').forEach((panel) => { panel.hidden = true; panel.closest('[data-product-picker]')?.querySelector('[data-product-trigger]')?.setAttribute('aria-expanded', 'false'); });
        const refresh = () => {
            let sum = 0; const output = [];
            rows.querySelectorAll('[data-purchase-row]').forEach((row) => {
                const productId = row.querySelector('[data-purchase-product]').value; const presentationId = row.querySelector('[data-purchase-presentation]').value;
                const quantity = Number(row.querySelector('[data-purchase-quantity]').value || 0); const cost = Number(row.querySelector('[data-purchase-cost]').value || 0);
                const product = catalog.find((item) => String(item.id) === String(productId)); const item = product?.presentaciones.find((p) => String(p.id) === String(presentationId));
                const equivalent = Number(item?.equivalencia || 1); const base = quantity * equivalent; const unitCost = equivalent ? cost / equivalent : 0; const subtotal = quantity * cost; sum += subtotal;
                const presentationName = item?.nombre || product?.unidad || 'unidad'; const quantityName = item ? presentationName : plural(product?.unidad || 'unidad'); const quantityInput = row.querySelector('[data-purchase-quantity]'); quantityInput.step = item ? '1' : (['libra','kilogramo','gramo','litro','mililitro','metro','centimetro'].includes(clean(product?.unidad)) ? '0.001' : '1'); quantityInput.min = item ? '1' : (quantityInput.step === '1' ? '1' : '0.001');
                row.querySelector('[data-purchase-quantity-label]').textContent = `Cantidad de ${quantityName}`; row.querySelector('[data-purchase-cost-label]').textContent = `Costo por ${presentationName.toLowerCase()}`;
                row.querySelector('[data-purchase-equivalence]').textContent = `Equivalencia: ${equivalent} ${product?.unidad || 'unidad'} base`;
                row.querySelector('[data-purchase-base]').textContent = `Ingresan: ${base} ${plural(product?.unidad || 'unidad')} base`;
                row.querySelector('[data-purchase-unit-cost]').textContent = `Costo base: L ${unitCost.toFixed(4)}`; row.querySelector('[data-purchase-summary]').textContent = `L ${subtotal.toFixed(2)}`;
                const reference = row.querySelector('[data-purchase-reference]'); const last = Number(product?.ultimo_costo); const average = Number(product?.costo_promedio);
                reference.textContent = canSeeCosts && product ? `Último costo base: L ${last ? last.toFixed(4) : '—'} · Promedio actual: L ${average.toFixed(4)}` : '';
                if (productId) output.push({ producto_id: Number(productId), presentacion_id: item?.id || null, cantidad: quantity, costo: cost });
            });
            details.value = JSON.stringify(output); total.textContent = `L ${sum.toFixed(2)}`;
        };
        const renderOptions = (row, term = '') => { const options = row.querySelector('[data-product-options]'); const empty = row.querySelector('[data-product-empty]'); options.innerHTML = ''; const query = clean(term); const matches = catalog.filter((p) => clean(`${p.nombre} ${p.codigo} ${p.codigo_barras}`).includes(query)); matches.forEach((product) => { const option = document.createElement('button'); option.type = 'button'; option.role = 'option'; option.className = 'purchase-product-option'; option.dataset.value = product.id; option.innerHTML = `<strong>${product.nombre}</strong><small>${product.codigo}${product.codigo_barras ? ` · ${product.codigo_barras}` : ''}</small>`; option.addEventListener('click', () => selectProduct(row, product)); options.append(option); }); empty.hidden = matches.length > 0; };
        const updatePresentation = (row, product) => { const select = row.querySelector('[data-purchase-presentation]'); select.innerHTML = `<option value="">Unidad base (${product?.unidad || 'Unidad'})</option>`; (product?.presentaciones || []).forEach((item) => { const option = document.createElement('option'); option.value = item.id; option.textContent = `${item.nombre} · ${item.equivalencia} ${product.unidad}`; select.append(option); }); };
        const selectProduct = (row, product) => { row.querySelector('[data-purchase-product]').value = product.id; row.querySelector('[data-product-trigger]').innerHTML = `${product.nombre} <small>${product.codigo}</small><span>⌄</span>`; updatePresentation(row, product); closePickers(); refresh(); };
        const bind = (row) => { const picker = row.querySelector('[data-product-picker]'); const trigger = row.querySelector('[data-product-trigger]'); const panel = row.querySelector('[data-product-panel]'); const search = row.querySelector('[data-product-search]');
            trigger.addEventListener('click', () => { const open = !panel.hidden; closePickers(); if (!open) { panel.hidden = false; trigger.setAttribute('aria-expanded', 'true'); renderOptions(row, search.value); search.focus(); } }); search.addEventListener('input', () => renderOptions(row, search.value));
            row.querySelector('[data-purchase-presentation]').addEventListener('change', refresh); row.querySelectorAll('input[data-purchase-quantity],input[data-purchase-cost]').forEach((input) => input.addEventListener('input', refresh)); row.querySelector('[data-purchase-remove]').addEventListener('click', () => { row.remove(); refresh(); }); renderOptions(row); refresh();
        };
        const add = () => { const row = template.content.cloneNode(true).firstElementChild; rows.append(row); bind(row); }; form.querySelector('[data-purchase-add]')?.addEventListener('click', add); add();
        document.addEventListener('click', (event) => { if (!event.target.closest('[data-product-picker]')) closePickers(); }); document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closePickers(); });
        form.addEventListener('submit', (event) => { refresh(); if (!JSON.parse(details.value || '[]').length) { event.preventDefault(); window.alert('Agrega al menos un producto a la compra.'); } else if (form.dataset.confirming !== 'true') { event.preventDefault(); form.dataset.confirm = '¿Confirmar esta compra y actualizar existencias?'; form.dataset.confirmTitle = 'Confirmar compra'; form.dataset.confirmAction = 'Confirmar compra'; form.dataset.confirmCancel = 'Compra cancelada. No se actualizaron existencias.'; } });
    });
});
