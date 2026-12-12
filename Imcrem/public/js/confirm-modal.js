document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-confirm-modal]');
    if (!modal) return;
    const title = modal.querySelector('[data-confirm-title]');
    const message = modal.querySelector('[data-confirm-message]');
    const accept = modal.querySelector('[data-confirm-accept]');
    const toast = document.querySelector('[data-confirm-toast]');
    let pendingForm = null;
    const notify = (text) => { if (!toast || !text) return; toast.textContent = text; toast.hidden = false; window.setTimeout(() => { toast.hidden = true; }, 3200); };
    const close = (cancelled = false) => { if (cancelled) notify(pendingForm?.dataset.confirmCancel || 'Operación cancelada. No se realizaron cambios.'); modal.hidden = true; document.body.classList.remove('confirm-modal-open'); pendingForm = null; };
    document.querySelectorAll('form[onsubmit]').forEach((form) => {
        const source = form.getAttribute('onsubmit') || '';
        const match = source.match(/confirm\(['"]([\s\S]*?)['"]\)/);
        if (!match) return;
        form.dataset.confirm = match[1];
        form.dataset.confirmTitle = /papelera/i.test(match[1]) ? 'Enviar registro a la papelera' : 'Confirmar operación';
        form.dataset.confirmAction = /papelera/i.test(match[1]) ? 'Enviar a papelera' : 'Continuar';
        form.dataset.confirmCancel = 'Operación cancelada. No se realizaron cambios.';
        form.removeAttribute('onsubmit');
    });
    document.querySelectorAll('[onclick*="confirm("]').forEach((button) => {
        const source = button.getAttribute('onclick') || '';
        const match = source.match(/confirm\(['"]([\s\S]*?)['"]\)/);
        const form = button.closest('form');
        if (!match || !form) return;
        form.dataset.confirm = match[1];
        form.dataset.confirmTitle = /pago/i.test(match[1]) ? 'Confirmar pago' : 'Confirmar operación';
        form.dataset.confirmAction = /pago/i.test(match[1]) ? 'Confirmar pago' : 'Continuar';
        form.dataset.confirmCancel = 'Operación cancelada. No se realizaron cambios.';
        button.removeAttribute('onclick');
    });
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirming === 'true') return;
        event.preventDefault();
        pendingForm = form;
        title.textContent = form.dataset.confirmTitle || '¿Deseas continuar?';
        message.textContent = form.dataset.confirm;
        accept.textContent = form.dataset.confirmAction || 'Continuar';
        modal.hidden = false;
        document.body.classList.add('confirm-modal-open');
        accept.focus();
    });
    accept.addEventListener('click', () => { if (!pendingForm) return; const form = pendingForm; form.dataset.confirming = 'true'; close(); form.requestSubmit(); });
    modal.querySelectorAll('[data-confirm-close]').forEach((button) => button.addEventListener('click', () => close(true)));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) close(true); });
});
