document.addEventListener('DOMContentLoaded', () => {
    const closeOthers = (selector, current) => document.querySelectorAll(selector).forEach((item) => { if (item !== current) item.open = false; });
    document.querySelectorAll('[data-nav-group]').forEach((group) => group.addEventListener('toggle', () => { if (group.open) closeOthers('[data-nav-group]', group); }));
    document.querySelectorAll('[data-nav-nested]').forEach((group) => group.addEventListener('toggle', () => { if (group.open) closeOthers('[data-nav-nested]', group); }));
});
