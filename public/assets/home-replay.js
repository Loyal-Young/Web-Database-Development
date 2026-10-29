// 首屏赛事回放。计时器与画面动效共用 8 秒周期；临时挂起时保留剩余时间。
document.querySelectorAll('[data-replay]').forEach((replay) => {
    const panels = Array.from(replay.querySelectorAll('[data-replay-panel]'));
    const picks = Array.from(replay.querySelectorAll('[data-replay-pick]'));
    const desk = replay.querySelector('.replay-desk');
    const toggle = replay.querySelector('[data-replay-toggle]');
    const label = toggle?.querySelector('[data-replay-label]');
    const status = replay.querySelector('[data-replay-status]');
    if (panels.length < 2 || panels.length !== picks.length || !desk || !toggle || !label) return;

    const interval = 8000;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = Math.max(0, panels.findIndex((panel) => !panel.hidden));
    let wantsPlay = !reducedMotion.matches;
    let inView = !('IntersectionObserver' in window);
    let hoveredLink = window.matchMedia('(hover: hover)').matches ?
        panels[current].querySelector('a:hover') : null;
    let timer = null;
    let startedAt = 0;
    let remaining = interval;

    function stopTimer() {
        if (timer === null) return;
        window.clearTimeout(timer);
        timer = null;
        remaining = Math.max(0, remaining - (performance.now() - startedAt));
    }

    function show(index) {
        if (index !== current) remaining = interval;
        current = index;
        panels.forEach((panel, i) => {
            const selected = i === current;
            panel.hidden = !selected;
            panel.toggleAttribute('data-current', selected);
            picks[i].toggleAttribute('data-current', selected);
            picks[i].setAttribute('aria-pressed', String(selected));
        });
    }

    function sync() {
        // 保留正在阅读卡内链接的键盘焦点；切换按钮在整个播放期间都留在原位。
        const readingPanel = panels[current].contains(document.activeElement) ||
            panels[current].contains(hoveredLink);
        const running = wantsPlay && inView && !document.hidden && !readingPanel;
        replay.dataset.playing = String(running);
        toggle.dataset.state = wantsPlay ? 'playing' : 'paused';
        label.textContent = wantsPlay ? '暂停' : '播放';
        toggle.setAttribute('aria-label', wantsPlay ? '暂停自动回放' : '播放自动回放');
        if (!running) {
            stopTimer();
        } else if (timer === null) {
            startedAt = performance.now();
            timer = window.setTimeout(() => {
                timer = null;
                show((current + 1) % panels.length);
                sync();
            }, remaining);
        }
    }

    function pick(index) {
        stopTimer();
        wantsPlay = false;
        show(index);
        sync();
        if (status) {
            const title = panels[index].getAttribute('aria-label') || picks[index].textContent.trim();
            status.textContent = '已选择' + title + '，回放已暂停。';
        }
    }

    picks.forEach((button, index) => {
        button.addEventListener('click', () => pick(index));
        button.addEventListener('keydown', (event) => {
            if (event.altKey || event.ctrlKey || event.metaKey) return;
            const destinations = {
                ArrowLeft: (index - 1 + picks.length) % picks.length,
                ArrowRight: (index + 1) % picks.length,
                Home: 0,
                End: picks.length - 1,
            };
            if (!Object.hasOwn(destinations, event.key)) return;
            event.preventDefault();
            const next = destinations[event.key];
            picks[next].focus();
            pick(next);
        });
    });

    toggle.addEventListener('click', () => {
        wantsPlay = !wantsPlay;
        if (wantsPlay) hoveredLink = null;
        sync();
    });
    panels.forEach((panel) => {
        panel.querySelectorAll('a').forEach((link) => {
            link.addEventListener('pointerenter', (event) => {
                if (event.pointerType === 'touch') return;
                hoveredLink = link;
                sync();
            });
            link.addEventListener('pointerleave', () => {
                if (hoveredLink === link) hoveredLink = null;
                sync();
            });
        });
    });
    replay.addEventListener('focusin', sync);
    replay.addEventListener('focusout', () => queueMicrotask(sync));
    document.addEventListener('visibilitychange', sync);
    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) wantsPlay = false;
        sync();
    });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            inView = entry.isIntersecting;
            sync();
        }).observe(replay);
    }
    desk.hidden = false;
    show(current);
    sync();
});
