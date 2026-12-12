(function () {
    function icon(path) {
        return '<svg class="payroll-action-icon" viewBox="0 0 24 24" aria-hidden="true">' + path + '</svg>';
    }

    function prepareLinks() {
        var paidDetail = document.querySelector('.payroll-detail-heading .payroll-status--pagada');
        document.querySelectorAll('a[href*="/nominas/"][href*="/imprimir"]').forEach(function (link) {
            if (link.closest('.payroll-detail-heading') && !paidDetail) {
                link.remove();
                return;
            }
            link.dataset.payrollPrint = '1';
            link.removeAttribute('target');
            var parent = link.parentElement;
            if (!parent || parent.querySelector('a[href*="/pdf"]')) return;
            var pdf = document.createElement('a');
            pdf.href = link.href.replace(/\/imprimir(?:\?.*)?$/, '/pdf');
            pdf.className = 'button button--pdf button--small';
            pdf.dataset.payrollPdf = '1';
            pdf.innerHTML = icon('<path d="M6 3h9l4 4v14H6zM15 3v5h4M8 15h8M8 18h5"/>') + 'PDF';
            parent.insertBefore(pdf, link);
        });
    }

    function printFromFrame(url) {
        var frame = document.createElement('iframe');
        frame.className = 'payroll-print-frame';
        frame.src = url;
        document.body.appendChild(frame);
        frame.addEventListener('load', function () {
            var win = frame.contentWindow;
            var doc = frame.contentDocument;
            var images = Array.from(doc.images || []);
            var waitForImages = images.map(function (image) {
                return image.complete ? Promise.resolve() : new Promise(function (resolve) {
                    image.addEventListener('load', resolve, { once: true });
                    image.addEventListener('error', resolve, { once: true });
                });
            });
            Promise.all(waitForImages).then(function () {
                var cleaned = false;
                var cleanup = function () {
                    if (cleaned) return;
                    cleaned = true;
                    if (win) win.removeEventListener('afterprint', cleanup);
                    if (frame.parentNode) frame.parentNode.removeChild(frame);
                };
                win.addEventListener('afterprint', cleanup, { once: true });
                win.focus();
                setTimeout(function () {
                    win.print();
                    setTimeout(cleanup, 1200);
                }, 80);
            });
        }, { once: true });
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[data-payroll-print]');
        if (!link) return;
        event.preventDefault();
        printFromFrame(link.href);
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', prepareLinks);
    else prepareLinks();
})();
