(() => {
    const scrollEl = document.querySelector('[data-team-scroll]');
    const viewport = document.querySelector('[data-scroll-viewport]');
    const toggleBtn = document.querySelector('[data-scroll-toggle]');
    const rodBtn = document.querySelector('[data-scroll-rod-toggle]');
    if (!scrollEl || !viewport || !toggleBtn) return;

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let isRolled = false;

    const syncUi = (rolled) => {
        isRolled = rolled;
        toggleBtn.textContent = rolled ? '展开卷轴' : '收起卷轴';
        toggleBtn.setAttribute('aria-expanded', rolled ? 'false' : 'true');
    };

    viewport.addEventListener('animationend', (e) => {
        if (e.animationName === 'teamScrollUnfurl' && !isRolled) {
            scrollEl.classList.add('is-interactive');
            viewport.style.maxHeight = '';
        }
    });

    viewport.addEventListener('transitionend', (e) => {
        if (e.target === viewport && e.propertyName === 'max-height' && !isRolled) {
            viewport.style.maxHeight = '';
        }
    });

    const toggleScroll = () => {
        scrollEl.classList.add('is-interactive');

        if (prefersReducedMotion) {
            const nextRolled = !isRolled;
            scrollEl.classList.toggle('is-rolled', nextRolled);
            viewport.style.maxHeight = nextRolled ? '0px' : '';
            syncUi(nextRolled);
            return;
        }

        if (!isRolled) {
            viewport.style.maxHeight = viewport.scrollHeight + 'px';
            void viewport.offsetHeight;
            scrollEl.classList.add('is-rolled');
            syncUi(true);
        } else {
            viewport.style.maxHeight = '0px';
            scrollEl.classList.remove('is-rolled');
            void viewport.offsetHeight;
            viewport.style.maxHeight = viewport.scrollHeight + 'px';
            syncUi(false);
        }
    };

    toggleBtn.addEventListener('click', toggleScroll);
    if (rodBtn) {
        rodBtn.addEventListener('click', toggleScroll);
    }
})();
