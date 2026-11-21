(() => {
    const switcher = document.querySelector('[data-team-switcher]');
    if (switcher) {
        const trigger = switcher.querySelector('#team-switcher-btn');
        const panel = switcher.querySelector('#team-switcher-panel');
        const searchInput = switcher.querySelector('#team-switcher-search');
        const items = Array.from(switcher.querySelectorAll('[data-switcher-item]'));
        const emptyHint = switcher.querySelector('[data-switcher-empty]');

        const setOpen = (open) => {
            if (!panel || !trigger) return;
            panel.hidden = !open;
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open && searchInput) {
                searchInput.value = '';
                items.forEach((el) => { el.style.display = ''; });
                if (emptyHint) emptyHint.hidden = true;
                setTimeout(() => searchInput.focus(), 20);
            }
        };

        trigger?.addEventListener('click', (e) => {
            e.stopPropagation();
            setOpen(panel.hidden);
        });

        panel?.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        document.addEventListener('click', () => {
            if (panel && !panel.hidden) setOpen(false);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && panel && !panel.hidden) setOpen(false);
        });

        searchInput?.addEventListener('input', () => {
            const q = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;
            items.forEach((el) => {
                const hay = (el.dataset.searchText || el.textContent || '').toLowerCase();
                const show = !q || hay.includes(q);
                el.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });
            if (emptyHint) emptyHint.hidden = visibleCount > 0;
        });
    }

    // Embedded SVG curve hover callout
    const tip = document.querySelector('[data-curve-tip]');
    document.querySelectorAll('[data-curve-node]').forEach((node) => {
        node.addEventListener('mouseenter', () => {
            if (tip) tip.textContent = node.dataset.curveLabel || '';
        });
        node.addEventListener('focus', () => {
            if (tip) tip.textContent = node.dataset.curveLabel || '';
        });
    });

    // Right column stage filter (全部 / 小组赛 / 淘汰赛)
    const stageTabs = Array.from(document.querySelectorAll('[data-stage-filter]'));
    const matchRows = Array.from(document.querySelectorAll('[data-match-row]'));
    stageTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const mode = tab.dataset.stageFilter || 'all';
            stageTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
            matchRows.forEach((row) => {
                const show = mode === 'all' || row.dataset.stageGroup === mode;
                row.style.display = show ? '' : 'none';
            });
        });
    });
})();
