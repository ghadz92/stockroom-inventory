// Print button on the paper pages (they do not load app.js). Inline onclick is blocked by the CSP.
document.addEventListener('click', e => {
    if (e.target.closest('[data-print]')) { window.print(); }
});
