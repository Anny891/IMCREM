document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.public-catalog');
    const companySlug = location.pathname.split('/')[2] || 'public';
    const key = `imcrem-catalogo-${companySlug}`;
    const stored = JSON.parse(localStorage.getItem(key) || '[]');
    const cart = Array.isArray(stored) ? stored.map((item) => ({ ...item, quantity: Number(item.quantity || 0), equivalence: Number(item.equivalence || 1), stock: Number.isFinite(Number(item.stock)) ? Number(item.stock) : null })) : [];
    const items = document.querySelector('[data-cart-items]');
    const cartBar = document.querySelector('[data-cart-bar]');
    const modal = document.querySelector('[data-clear-modal]');
    const money = (value) => `L ${Number(value).toFixed(2)}`;
    const decimalUnits = ['libra', 'kilogramo', 'gramo', 'litro', 'mililitro', 'metro', 'centimetro'];
    const unitStep = (unit) => decimalUnits.includes((unit || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()) ? '.001' : '1';
    const formatQuantity = (value) => Number(value).toLocaleString('es-HN', { maximumFractionDigits: 3 });
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[char]));

    function save() { localStorage.setItem(key, JSON.stringify(cart)); render(); }
    function showCartMessage(message) { const node = document.querySelector('[data-cart-feedback]'); if (!node) return; node.textContent = message; node.hidden = false; clearTimeout(node._timer); node._timer = setTimeout(() => { node.hidden = true; }, 4500); }
    function showCardMessage(card, message) { const node = card.querySelector('[data-stock-warning]'); if (!node) return; node.textContent = message; node.hidden = false; clearTimeout(node._timer); node._timer = setTimeout(() => { node.hidden = true; }, 4500); }
    function productCard(id) { return [...document.querySelectorAll('[data-product]')].find((card) => Number(card.dataset.id) === Number(id)); }
    function cartBaseQuantity(id) { return cart.filter((item) => Number(item.id) === Number(id)).reduce((sum, item) => sum + Number(item.quantity) * Number(item.equivalence || 1), 0); }
    function selectedOption(card) { return card.querySelector('[data-presentation]')?.selectedOptions[0]; }
    function availableQuantity(card) { const option = selectedOption(card); const stock = Number(card.dataset.stock || 0); const eq = Number(option?.dataset.equivalence || 1); return option?.value ? Math.floor((stock + 0.0005) / eq) : stock; }
    function presentationLabel(option, unit) { return option?.value ? (option.textContent.split(' (')[0] || 'presentaciones') : unit; }

    function updateCardAvailability(card) {
        const input = card.querySelector('[data-quantity]'); if (!input) return;
        const option = selectedOption(card); const unit = card.dataset.unit || ''; const max = availableQuantity(card);
        input.step = option?.value ? '1' : unitStep(unit); input.min = input.step; input.max = max;
        if (Number(input.value) > max) input.value = max > 0 ? max : 0;
        const label = card.querySelector('[data-stock-label]');
        if (label) label.textContent = max > 0 ? `Disponibles: ${formatQuantity(max)} ${presentationLabel(option, unit)}` : 'Agotado';
    }

    function openCart() { root?.classList.add('cart-open'); document.querySelector('[data-cart]')?.setAttribute('aria-hidden', 'false'); }
    function closeCart() { root?.classList.remove('cart-open'); document.querySelector('[data-cart]')?.setAttribute('aria-hidden', 'true'); }
    function openClearModal() { if (cart.length) modal?.removeAttribute('hidden'); }
    function closeClearModal() { modal?.setAttribute('hidden', ''); }

    function render() {
        const count = cart.reduce((total, item) => total + Number(item.quantity), 0);
        const total = cart.reduce((sum, item) => sum + Number(item.quantity) * Number(item.price), 0);
        document.querySelectorAll('[data-cart-count]').forEach((node) => { node.textContent = formatQuantity(count); });
        cartBar?.toggleAttribute('hidden', !cart.length);
        document.querySelector('[data-bar-total]')?.replaceChildren(document.createTextNode(money(total)));
        document.querySelector('[data-total]')?.replaceChildren(document.createTextNode(money(total)));
        const checkout = document.querySelector('[data-whatsapp]'); if (checkout) checkout.disabled = !cart.length;
        if (!items) return;
        items.innerHTML = cart.length ? cart.map((item, index) => `<div class="cart-row"><span><b>${escapeHtml(item.name)}</b><small>${escapeHtml(item.presentation || 'Unidad base')} · ${money(item.price)}</small><span class="cart-row-actions"><button type="button" data-minus="${index}">−</button><b>${formatQuantity(item.quantity)}</b><button type="button" data-plus="${index}">+</button><button type="button" data-remove="${index}" aria-label="Eliminar">×</button></span></span><strong>${money(item.quantity * item.price)}</strong></div>`).join('') : '<p class="cart-empty">Tu selección está vacía. Agrega productos para solicitar disponibilidad.</p>';
        items.querySelectorAll('[data-remove]').forEach((button) => { button.onclick = () => { cart.splice(Number(button.dataset.remove), 1); save(); }; });
        items.querySelectorAll('[data-minus]').forEach((button) => { button.onclick = () => { const item = cart[Number(button.dataset.minus)]; const step = Number(item.step || 1); item.quantity = Math.max(step, Number((item.quantity - step).toFixed(3))); save(); }; });
        items.querySelectorAll('[data-plus]').forEach((button) => { button.onclick = () => { const item = cart[Number(button.dataset.plus)]; const step = Number(item.step || 1); const stock = Number(item.stock); const nextBase = cartBaseQuantity(item.id) + step * Number(item.equivalence || 1); if (Number.isFinite(stock) && nextBase > stock + 0.0005) { showCartMessage(`No puedes agregar más. Solo quedan ${formatQuantity(Math.max(0, stock - cartBaseQuantity(item.id)))} unidades disponibles.`); return; } item.quantity = Number((item.quantity + step).toFixed(3)); save(); }; });
    }

    function copy(button) { navigator.clipboard?.writeText(button.dataset.copyUrl).then(() => { const old = button.textContent; button.textContent = 'Enlace copiado'; setTimeout(() => { button.textContent = old; }, 1800); }).catch(() => { button.textContent = 'Copia el enlace manualmente'; setTimeout(() => { button.textContent = 'Copiar'; }, 2200); }); }
    function buildWhatsAppMessage(company, validatedItems, total) { const lines = validatedItems.map((item, index) => [`*${String(index + 1).padStart(2, '0')}. ${item.nombre}*`, `Cantidad: ${formatQuantity(item.cantidad)} · ${item.presentacion}`, `Importe: ${money(item.subtotal)}`].join('\n')).join('\n\n'); return `Hola, ${company}.\n\nMe interesan los siguientes productos:\n\n${lines}\n\n━━━━━━━━━━━━━━\n*Total estimado: ${money(total)}*\n━━━━━━━━━━━━━━\n\n¿Podrían confirmarme la disponibilidad y el precio final?\n\nMuchas gracias.`; }

    document.querySelectorAll('[data-copy-url]').forEach((button) => { button.onclick = () => copy(button); });
    document.querySelectorAll('[data-cart-open]').forEach((button) => { button.onclick = openCart; });
    document.querySelectorAll('[data-cart-close]').forEach((button) => { button.onclick = closeCart; });
    document.querySelector('[data-clear]')?.addEventListener('click', openClearModal);
    document.querySelectorAll('[data-clear-cancel]').forEach((button) => { button.onclick = closeClearModal; });
    document.querySelector('[data-clear-confirm]')?.addEventListener('click', () => { cart.splice(0); save(); closeClearModal(); });
    modal?.addEventListener('click', (event) => { if (event.target === modal) closeClearModal(); });

    document.querySelectorAll('[data-product]').forEach((card) => {
        const input = card.querySelector('[data-quantity]'); const select = card.querySelector('[data-presentation]'); updateCardAvailability(card);
        select?.addEventListener('change', () => { const option = selectedOption(card); card.dataset.price = option.dataset.price; card.querySelector('[data-card-price]').textContent = money(option.dataset.price); updateCardAvailability(card); });
        input?.addEventListener('input', () => { if (Number(input.value) > availableQuantity(card)) showCardMessage(card, `La cantidad máxima disponible es ${formatQuantity(availableQuantity(card))}.`); });
    });

    document.querySelectorAll('[data-add]').forEach((button) => button.onclick = () => {
        const card = button.closest('[data-product]'); const input = card.querySelector('[data-quantity]'); const option = selectedOption(card); const quantity = Number(input.value); const eq = Number(option?.dataset.equivalence || 1); const stock = Number(card.dataset.stock || 0); const id = Number(card.dataset.id);
        if (!quantity || quantity <= 0) { showCardMessage(card, 'Ingresa una cantidad válida.'); return; }
        if (cartBaseQuantity(id) + quantity * eq > stock + 0.0005) { showCardMessage(card, `La cantidad solicitada supera las existencias. Disponible para agregar: ${formatQuantity(Math.max(0, stock - cartBaseQuantity(id)))} unidades.`); return; }
        const presentationId = option?.value || null; const existing = cart.find((item) => item.id === id && item.presentationId === presentationId);
        if (existing) existing.quantity = Number((existing.quantity + quantity).toFixed(3)); else cart.push({ id, name: card.dataset.name, price: Number(option?.dataset.price || card.dataset.price), quantity, presentationId, equivalence: eq, stock, step: Number(input.step || 1), presentation: option?.textContent || 'Unidad base' });
        save();
        button.classList.add('is-added');
        const originalLabel = button.textContent;
        button.textContent = 'Agregado';
        setTimeout(() => { button.classList.remove('is-added'); button.textContent = originalLabel; }, 1200);
    });

    document.querySelector('[data-whatsapp]')?.addEventListener('click', async () => {
        if (!cart.length) return; const button = document.querySelector('[data-whatsapp]'); button.disabled = true;
        try { const response = await fetch(`/api/catalogo/${companySlug}/validar`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ items: cart.map((item) => ({ producto_id: item.id, presentacion_id: item.presentationId, cantidad: item.quantity })) }) }); if (!response.ok) { showCartMessage('La disponibilidad cambió. Revisa las cantidades seleccionadas.'); return; } const data = await response.json(); const company = document.querySelector('.catalog-brand strong')?.textContent.trim() || 'la empresa'; const message = buildWhatsAppMessage(company, data.items, data.total); window.open(`https://wa.me/${button.dataset.number}?text=${encodeURIComponent(message)}`, '_blank'); } catch { showCartMessage('No se pudo verificar la disponibilidad. Intenta nuevamente.'); } finally { button.disabled = false; }
    });

    cart.forEach((item) => { const card = productCard(item.id); if (card) item.stock = Number(card.dataset.stock || item.stock); });
    render();
});
