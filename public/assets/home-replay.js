(() => {
    const root = document.querySelector('[data-hero-carousel]');
    if (!root) return;

    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
    const tabs = Array.from(root.querySelectorAll('[data-hero-tab]'));
    const prevBtn = root.querySelector('[data-hero-prev]');
    const nextBtn = root.querySelector('[data-hero-next]');
    const pauseBtn = root.querySelector('[data-hero-pause]');

    if (!slides.length) return;

    let current = 0;
    let paused = false;
    let timer = null;

    function go(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((el, i) => {
            el.classList.toggle('is-active', i === current);
            el.setAttribute('aria-hidden', i === current ? 'false' : 'true');
        });
        tabs.forEach((btn, i) => {
            btn.classList.toggle('is-active', i === current);
            btn.setAttribute('aria-selected', i === current ? 'true' : 'false');
        });
    }

    function schedule() {
        clearInterval(timer);
        if (!paused && slides.length > 1) {
            timer = setInterval(() => go(current + 1), 6500);
        }
    }

    prevBtn?.addEventListener('click', () => {
        go(current - 1);
        schedule();
    });

    nextBtn?.addEventListener('click', () => {
        go(current + 1);
        schedule();
    });

    tabs.forEach((btn, idx) => {
        btn.addEventListener('click', () => {
            go(idx);
            schedule();
        });
    });

    pauseBtn?.addEventListener('click', () => {
        paused = !paused;
        pauseBtn.textContent = paused ? '继续轮播' : '暂停轮播';
        pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        schedule();
    });

    root.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            go(current - 1);
            schedule();
        } else if (e.key === 'ArrowRight') {
            go(current + 1);
            schedule();
        }
    });

    go(0);
    schedule();
})();
