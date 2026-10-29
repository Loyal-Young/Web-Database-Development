// 三张底图单独叠放，切场时不对文字、球体和链接做透明度动画。
function createBackdropTransition(panels, initial, reducedMotion) {
    const stack = panels[initial].querySelector('.replay-backdrops');
    if (!stack || stack.children.length !== panels.length) return () => {};
    const plates = Array.from(stack.children);
    const weights = plates.map((plate, i) => Number(i === initial));
    const ready = plates.map(plate => {
        const image = plate.querySelector('img');
        return image.decode().then(() => true, () => image.naturalWidth > 0);
    });
    let frame = 0;
    let requested = initial;
    let revision = 0;

    function paint() {
        // 在普通叠层中换算各图的实际不透明度，保证混合权重之和为 1，
        // 连续选场时也从屏幕上的混合色继续，不会先暗下去再亮起来。
        let accumulated = 0;
        plates.forEach((plate, i) => {
            accumulated += weights[i];
            plate.style.opacity = i === 0 ? '1' : String(accumulated ? weights[i] / accumulated : 0);
        });
    }

    function settle() {
        cancelAnimationFrame(frame);
        weights.forEach((_, i) => { weights[i] = Number(i === requested); });
        paint();
    }

    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) settle(); });
    document.addEventListener('visibilitychange', () => { if (document.hidden) settle(); });

    return function changeBackdrop(index) {
        if (requested === index) return;
        requested = index;
        const change = ++revision;
        const cover = panels[index].querySelector('.atlas-cover');
        cover.prepend(stack);
        ready[index].then(loaded => {
            if (!loaded || change !== revision) return;
            if (reducedMotion.matches || document.hidden) { settle(); return; }

            cancelAnimationFrame(frame);
            const from = weights.slice();
            const start = performance.now();
            function blend(now) {
                const t = Math.max(0, Math.min(1, (now - start) / 1150));
                const eased = t * t * (3 - 2 * t);
                from.forEach((weight, i) => {
                    weights[i] = weight + (Number(i === index) - weight) * eased;
                });
                paint();
                if (t < 1) frame = requestAnimationFrame(blend);
            }
            frame = requestAnimationFrame(blend);
        });
    };
}

// 首屏赛事回放。每场停留 8 秒；临时挂起时保留剩余时间。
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
    const changeBackdrop = createBackdropTransition(panels, current, reducedMotion);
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
        if (index !== current) {
            changeBackdrop(index);
            remaining = interval;
        }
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
        const running = wantsPlay && inView && !document.hidden && !readingPanel &&
            !replay.hasAttribute('data-atlas-dragging');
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
    replay.addEventListener('atlas-dragchange', sync);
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
