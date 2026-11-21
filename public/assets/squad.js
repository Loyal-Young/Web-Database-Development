(() => {
    const tabs = Array.from(document.querySelectorAll('[data-roster-pos]'));
    const searchInput = document.getElementById('roster-search-input');
    const cards = Array.from(document.querySelectorAll('[data-player-card]'));
    const emptyEl = document.querySelector('[data-roster-empty]');

    let activePos = 'ALL';
    let searchTerm = '';

    function applyFilter() {
        const q = searchTerm.trim().toLowerCase();
        let shown = 0;
        cards.forEach((card) => {
            const pos = card.dataset.pos || '';
            const hay = (card.dataset.search || '').toLowerCase();
            const okPos = activePos === 'ALL' || pos === activePos;
            const okSearch = !q || hay.includes(q);
            const visible = okPos && okSearch;
            card.style.display = visible ? '' : 'none';
            if (visible) shown++;
        });
        if (emptyEl) emptyEl.hidden = shown > 0;
    }

    tabs.forEach((btn) => {
        btn.addEventListener('click', () => {
            activePos = btn.dataset.rosterPos || 'ALL';
            tabs.forEach((t) => t.classList.toggle('is-active', t === btn));
            applyFilter();
        });
    });

    searchInput?.addEventListener('input', () => {
        searchTerm = searchInput.value;
        applyFilter();
    });

    // Lightbox Dialog with Prev / Next across visible cards
    const dialog = document.getElementById('player-photo-dialog');
    if (!dialog) return;

    const imgEl = dialog.querySelector('[data-player-photo-full]');
    const statusEl = dialog.querySelector('[data-player-photo-status]');
    const titleEl = dialog.querySelector('#player-photo-title');
    const metaEl = dialog.querySelector('[data-player-photo-meta]');
    const capEl = dialog.querySelector('[data-player-photo-caption]');
    const countEl = dialog.querySelector('[data-player-photo-count]');
    const closeBtn = dialog.querySelector('[data-player-photo-close]');
    const prevBtn = dialog.querySelector('[data-player-photo-prev]');
    const nextBtn = dialog.querySelector('[data-player-photo-next]');

    let visibleList = [];
    let activeIdx = 0;

    function getVisibleCards() {
        return cards.filter((c) => c.style.display !== 'none');
    }

    function showAt(idx) {
        if (!visibleList.length) return;
        activeIdx = (idx + visibleList.length) % visibleList.length;
        const card = visibleList[activeIdx];
        const photo = card.dataset.photo || '';
        const name = card.dataset.name || '球员';
        const num = card.dataset.number || '';
        const pos = card.dataset.posLabel || card.dataset.pos || '';
        const club = card.dataset.club || '';

        titleEl.textContent = (num ? `#${num} ` : '') + name;
        metaEl.textContent = `${pos}${club ? ' · ' + club : ''}`;
        if (countEl) countEl.textContent = `${activeIdx + 1} / ${visibleList.length}`;
        if (capEl) capEl.hidden = true;

        imgEl.hidden = true;
        statusEl.hidden = false;
        statusEl.textContent = '正在载入照片…';

        if (!photo) {
            statusEl.textContent = '暂无官方定妆照资源';
            return;
        }
        imgEl.alt = `${name} 定妆照`;
        imgEl.onload = () => {
            statusEl.hidden = true;
            imgEl.hidden = false;
        };
        imgEl.onerror = () => {
            imgEl.hidden = true;
            statusEl.hidden = false;
            statusEl.textContent = '照片载入失败';
        };
        imgEl.src = photo;
    }

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            visibleList = getVisibleCards();
            const idx = visibleList.indexOf(card);
            activeIdx = idx >= 0 ? idx : 0;
            showAt(activeIdx);
            if (!dialog.open) dialog.showModal();
        });
    });

    prevBtn?.addEventListener('click', () => showAt(activeIdx - 1));
    nextBtn?.addEventListener('click', () => showAt(activeIdx + 1));
    closeBtn?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close();
    });
    dialog.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') showAt(activeIdx - 1);
        else if (e.key === 'ArrowRight') showAt(activeIdx + 1);
    });
})();
