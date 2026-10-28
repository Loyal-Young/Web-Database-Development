document.querySelectorAll('.journey').forEach((explorer) => {
    const controls = explorer.querySelector('.journey-phases');
    if (!controls) return;
    const games = Array.from(explorer.querySelectorAll('[data-journey-phase]'));
    const emptyMessage = explorer.querySelector('.journey-no-games');
    const status = explorer.querySelector('.journey-showing');
    const apply = (phase) => {
        controls.querySelectorAll('button').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.phase === phase));
        });
        let count = 0;
        games.forEach((game) => {
            game.hidden = phase !== 'all' && game.dataset.journeyPhase !== phase;
            if (!game.hidden) count++;
        });
        emptyMessage.hidden = count !== 0;
        status.textContent = '显示 ' + count + ' 场比赛';
    };
    controls.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-phase]');
        if (button) apply(button.dataset.phase);
    });
    controls.hidden = false;
    explorer.querySelectorAll('.journey-plot-link').forEach((link) => {
        link.addEventListener('click', () => {
            const target = document.getElementById(link.getAttribute('href').slice(1));
            if (target && target.hidden) apply('all');
        });
    });
});
