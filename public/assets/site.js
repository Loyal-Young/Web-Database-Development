document.querySelectorAll('[data-chart]').forEach((chart) => {
    chart.querySelectorAll('[data-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            const byShare = button.dataset.mode === 'share';
            chart.querySelectorAll('[data-mode]').forEach((choice) => {
                choice.setAttribute('aria-pressed', String(choice === button));
            });
            chart.querySelectorAll('.bar-row').forEach((row) => {
                row.querySelector('b').textContent = byShare ? row.dataset.share + '%' : row.dataset.count + ' ' + chart.dataset.unit;
                row.querySelector('i').style.width = (byShare ? row.dataset.share : row.dataset.width) + '%';
            });
        });
    });
});
const menu = document.querySelector('.menu-toggle');
const more = document.querySelector('.nav-more');
if (more) {
    document.addEventListener('click', (event) => {
        if (!more.contains(event.target)) more.open = false;
    });
    more.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && more.open) {
            more.open = false;
            more.querySelector('summary').focus();
            event.stopPropagation();
        }
    });
}
if (menu) {
    menu.addEventListener('click', () => {
        const expanded = menu.getAttribute('aria-expanded') === 'true';
        menu.setAttribute('aria-expanded', String(!expanded));
        document.getElementById('navigation').classList.toggle('is-open', !expanded);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            menu.click();
            menu.focus();
        }
    });
}
