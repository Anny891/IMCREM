document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.public-catalog');
    const companySlug = location.pathname.split('/')[2] || 'public';
    const key = `imcrem-catalogo-${companySlug}`;
    const cart = JSON.parse(localStorage.getItem(key) || '[]');
    const items = document.querySelector('[data-cart-items]');
    const money = (value) => `L ${Number(value).toFixed(2)}`;
    const decimalUnits = ['libra', 'kilogramo', 'gramo', 'litro', 'mililitro', 'metro', 'centimetro'];
    const unitStep = (unit) => decimalUnits.includes((unit || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()) ? '.001' : '1';
    const formatQuantity = (value) => Number(value).toLocaleString('es-HN', { maximumFractionDigits: 3 });

    function save() {
        localStorage.setItem(key, JSON.stringify(cart));
        render();
    }

    async function copy(button) {
        try {
            if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(button.dataset.copyUrl);
            else {
                const area = document.createElement('textarea');
                area.value = button.dataset.copyUrl;
                area.style.position = 'fixed'; area.style.opacity = '0';
                document.body.append(area); area.select();
                if (!document.execCommand('copy')) throw Error();
                area.remove();
            }
            const old = button.textContent;
            button.textContent = 'Enlace copiado';
            setTimeout(() => { button.textContent = old; }, 1800);
        } catch { alert('No se pudo copiar automáticamente. Selecciona y copia el enlace manualmente.'); }
    }

    function openCart() { root?.classList.add('cart-open'); document.querySelector('[data-cart]')?.setAttribute('aria-hidden', 'false'); }
    function closeCart() { root?.classList.remove('cart-open'); document.querySelector('[data-cart]')?.setAttribute('aria-hidden', 'true'); }

    function render() {
        const count = cart.reduce((total, item) => total + item.quantity, 0);
        const total = cart.reduce((sum, item) => sum + item.quantity * item.price, 0);
        document.querySelectorAll('[data-cart-count]').forEach((node) => { node.textContent = count; });
        document.querySelector('[data-bar-total]')?.replaceChildren(document.createTextNode(money(total)));
        document.querySelector('[data-total]')?.replaceChildren(document.createTextNode(money(total)));
        const checkout = document.querySelector('[data-whatsapp]');
        if (checkout) checkout.disabled = !cart.length;
        if (!items) return;
        items.innerHTML = cart.length ? cart.map((item, index) => `<div class="cart-row"><span><b>${item.name}</b><small>${item.presentation || 'Unidad base'} · ${money(item.price)}</small><span class="cart-row-actions"><button type="button" data-minus="${index}">−</button><b>${formatQuantity(item.quantity)}</b><button type="button" data-plus="${index}">+</button><button type="button" data-remove="${index}" aria-label="Eliminar">×</button></span></span><strong>${money(item.quantity * item.price)}</strong></div>`).join('') : '<p class="cart-empty">Tu selección está vacía. Agrega productos para solicitar disponibilidad.</p>';
        items.querySelectorAll('[data-remove]').forEach((button) => { button.onclick = () => { cart.splice(Number(button.dataset.remove), 1); save(); }; });
        items.querySelectorAll('[data-minus]').forEach((button) => { button.onclick = () => { const item = cart[Number(button.dataset.minus)]; const step = Number(item.step || 1); item.quantity = Math.max(step, Number((item.quantity - step).toFixed(3))); save(); }; });
        items.querySelectorAll('[data-plus]').forEach((button) => { button.onclick = () => { const item = cart[Number(button.dataset.plus)]; const step = Number(item.step || 1); item.quantity = Number((item.quantity + step).toFixed(3)); save(); }; });
    }

    function buildWhatsAppMessage(company, validatedItems, total) {
        const lines = validatedItems.map((item, index) => [
            `*${String(index + 1).padStart(2, '0')}. ${item.nombre}*`,
            `Cantidad: ${formatQuantity(item.cantidad)} · ${item.presentacion}`,
            `Importe: ${money(item.subtotal)}`,
        ].join('\n')).join('\n\n');
        return `Hola, ${company}.\n\nMe interesan los siguientes productos:\n\n${lines}\n\n━━━━━━━━━━━━━━\n*Total estimado: ${money(total)}*\n━━━━━━━━━━━━━━\n\n¿Podrían confirmarme la disponibilidad y el precio final?\n\nMuchas gracias.`;
    }

    document.querySelectorAll('[data-copy-url]').forEach((button) => { button.onclick = () => copy(button); });
    document.querySelectorAll('[data-cart-open]').forEach((button) => { button.onclick = openCart; });
    document.querySelectorAll('[data-cart-close]').forEach((button) => { button.onclick = closeCart; });
    document.querySelector('[data-clear]')?.addEventListener('click', () => { cart.splice(0); save(); });

    document.querySelectorAll('[data-product]').forEach((card) => {
        const input = card.querySelector('[data-quantity]');
        const select = card.querySelector('[data-presentation]');
        const unit = card.querySelector('.product-price small')?.textContent.split('/')[1]?.split('·')[0].trim();
        const setStep = () => {
            const step = select?.selectedOptions[0]?.value ? '1' : unitStep(unit);
            if (input) { input.step = step; input.min = step; input.value = step === '1' ? '1' : input.value || step; }
        };
        setStep();
        select?.addEventListener('change', () => { const option = select.selectedOptions[0]; card.dataset.price = option.dataset.price; card.querySelector('[data-card-price]').textContent = money(option.dataset.price); setStep(); });
    });

    document.querySelectorAll('[data-add]').forEach((button) => button.onclick = () => {
        const card = button.closest('[data-product]');
        const input = card.querySelector('[data-quantity]');
        const select = card.querySelector('[data-presentation]');
        const option = select?.selectedOptions[0];
        const step = Number(input.step || 1); const quantity = Number(input.value);
        const id = Number(card.dataset.id); const presentationId = option?.value || null;
        if (!quantity || quantity <= 0) return;
        const existing = cart.find((item) => item.id === id && item.presentationId === presentationId);
        if (existing) existing.quantity += quantity;
        else cart.push({ id, name: card.dataset.name, price: Number(option?.dataset.price || card.dataset.price), quantity, presentationId, step, presentation: option?.textContent || 'Unidad base' });
        save(); openCart();
    });

    document.querySelector('[data-whatsapp]')?.addEventListener('click', async () => {
        if (!cart.length) return;
        const response = await fetch(`/api/catalogo/${companySlug}/validar`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ items: cart.map((item) => ({ producto_id: item.id, presentacion_id: item.presentationId, cantidad: item.quantity })) }) });
        if (!response.ok) { alert('La disponibilidad cambió. Actualiza tu selección.'); return; }
        const data = await response.json();
        const company = document.querySelector('.catalog-brand strong')?.textContent.trim() || 'la empresa';
        const message = buildWhatsAppMessage(company, data.items, data.total);
        window.open(`https://wa.me/${document.querySelector('[data-whatsapp]').dataset.number}?text=${encodeURIComponent(message)}`, '_blank');
    });

    render();
});
