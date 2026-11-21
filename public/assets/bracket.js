(() => {
    const viewport = document.getElementById('bracket-viewport');
    const canvas = document.getElementById('bracket-canvas');
    const wiresSvg = document.getElementById('bracket-wires');
    const zoomLabel = document.getElementById('bracket-zoom-label');
    const focusBtns = Array.from(document.querySelectorAll('[data-bracket-focus]'));

    if (!viewport || !canvas) return;

    let scale = 1;
    let tx = 0;
    let ty = 0;
    const MIN_SCALE = 0.2;
    const MAX_SCALE = 2.0;

    let dragging = false;
    let dragDist = 0;
    let lastX = 0;
    let lastY = 0;
    const activePointers = new Map();
    let lastPinchDist = null;

    function clampScale(s) {
        return Math.max(MIN_SCALE, Math.min(MAX_SCALE, s));
    }

    function applyTransform() {
        canvas.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${scale})`;
        if (zoomLabel) {
            zoomLabel.textContent = `${Math.round(scale * 100)}%`;
        }
    }

    function setActiveFocusBtn(mode) {
        focusBtns.forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.bracketFocus === mode);
        });
    }

    function focusRegion(mode) {
        const vw = viewport.clientWidth;
        const vh = viewport.clientHeight;
        const cw = canvas.scrollWidth;
        const ch = canvas.scrollHeight;
        if (!vw || !vh || !cw || !ch) return;

        setActiveFocusBtn(mode);

        if (mode === 'fit') {
            const padX = 24;
            const padY = 20;
            scale = clampScale(Math.min((vw - padX) / cw, (vh - padY) / ch, 1.05));
            tx = Math.round((vw - cw * scale) / 2);
            ty = Math.max(6, Math.round((vh - ch * scale) / 2));
            applyTransform();
            return;
        }

        // Zoom cleanly into a specific half/center region inside the window
        const targetScale = clampScale(Math.min((vw * 0.92) / (cw * 0.5), (vh * 0.92) / ch, 1.12));
        scale = targetScale;
        ty = Math.max(8, Math.round((vh - ch * scale) / 2));

        if (mode === 'left') {
            tx = 16;
        } else if (mode === 'right') {
            tx = Math.round(vw - cw * scale - 16);
        } else {
            tx = Math.round((vw - cw * scale) / 2);
        }
        applyTransform();
    }

    function zoomAt(clientX, clientY, nextScale) {
        const rect = viewport.getBoundingClientRect();
        const px = clientX - rect.left;
        const py = clientY - rect.top;
        const clamped = clampScale(nextScale);
        if (clamped === scale) return;

        const worldX = (px - tx) / scale;
        const worldY = (py - ty) / scale;
        scale = clamped;
        tx = px - worldX * scale;
        ty = py - worldY * scale;
        setActiveFocusBtn('');
        applyTransform();
    }

    function drawConnectors() {
        if (!wiresSvg) return;
        const prevT = canvas.style.transform;
        canvas.style.transform = 'none';

        const cRect = canvas.getBoundingClientRect();
        const w = canvas.scrollWidth;
        const h = canvas.scrollHeight;
        wiresSvg.setAttribute('width', String(w));
        wiresSvg.setAttribute('height', String(h));
        wiresSvg.setAttribute('viewBox', `0 0 ${w} ${h}`);

        const cardByNum = new Map();
        canvas.querySelectorAll('[data-match-card]').forEach((el) => {
            cardByNum.set(el.dataset.matchNumber, el);
        });

        const fragments = [];
        cardByNum.forEach((targetEl) => {
            const prevIds = [targetEl.dataset.homePrev, targetEl.dataset.awayPrev].filter(Boolean);
            const tRect = targetEl.getBoundingClientRect();
            const tCenterY = tRect.top - cRect.top + tRect.height / 2;

            prevIds.forEach((pid) => {
                const srcEl = cardByNum.get(pid);
                if (!srcEl) return;
                const srcSide = srcEl.dataset.branch || 'left';
                const sRect = srcEl.getBoundingClientRect();
                const sCenterY = sRect.top - cRect.top + sRect.height / 2;

                let sx;
                let txEnd;
                if (srcSide === 'right') {
                    sx = sRect.left - cRect.left;
                    txEnd = tRect.right - cRect.left;
                } else {
                    sx = sRect.right - cRect.left;
                    txEnd = tRect.left - cRect.left;
                }
                const midX = (sx + txEnd) / 2;

                const d = `M ${sx.toFixed(1)} ${sCenterY.toFixed(1)} H ${midX.toFixed(1)} V ${tCenterY.toFixed(1)} H ${txEnd.toFixed(1)}`;
                fragments.push(`<path d="${d}" fill="none" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>`);
            });
        });

        wiresSvg.innerHTML = fragments.join('');
        canvas.style.transform = prevT;
    }

    focusBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            focusRegion(btn.dataset.bracketFocus || 'fit');
        });
    });

    document.querySelectorAll('[data-zoom-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const act = btn.dataset.zoomAction;
            const rect = viewport.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;
            if (act === 'in') zoomAt(cx, cy, scale * 1.18);
            else if (act === 'out') zoomAt(cx, cy, scale / 1.18);
            else focusRegion('fit');
        });
    });

    viewport.addEventListener('wheel', (e) => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.09 : 0.91;
        zoomAt(e.clientX, e.clientY, scale * factor);
    }, { passive: false });

    viewport.addEventListener('pointerdown', (e) => {
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (activePointers.size === 1) {
            dragging = true;
            dragDist = 0;
            lastX = e.clientX;
            lastY = e.clientY;
            viewport.classList.add('is-dragging');
        } else if (activePointers.size === 2) {
            dragging = false;
            const pts = Array.from(activePointers.values());
            lastPinchDist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
        }
    });

    window.addEventListener('pointermove', (e) => {
        if (!activePointers.has(e.pointerId)) return;
        activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

        if (activePointers.size === 2) {
            const pts = Array.from(activePointers.values());
            const dist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
            if (lastPinchDist && lastPinchDist > 0) {
                const midX = (pts[0].x + pts[1].x) / 2;
                const midY = (pts[0].y + pts[1].y) / 2;
                zoomAt(midX, midY, scale * (dist / lastPinchDist));
            }
            lastPinchDist = dist;
            return;
        }

        if (!dragging) return;
        const dx = e.clientX - lastX;
        const dy = e.clientY - lastY;
        dragDist += Math.hypot(dx, dy);
        lastX = e.clientX;
        lastY = e.clientY;
        tx += dx;
        ty += dy;
        setActiveFocusBtn('');
        applyTransform();
    });

    const releasePointer = (e) => {
        activePointers.delete(e.pointerId);
        if (activePointers.size < 2) lastPinchDist = null;
        if (activePointers.size === 0) {
            dragging = false;
            viewport.classList.remove('is-dragging');
        }
    };

    window.addEventListener('pointerup', releasePointer);
    window.addEventListener('pointercancel', releasePointer);

    canvas.addEventListener('click', (e) => {
        if (dragDist >= 6 && e.target.closest('a')) {
            e.preventDefault();
        }
    });

    window.addEventListener('resize', () => {
        drawConnectors();
        focusRegion('fit');
    });

    requestAnimationFrame(() => {
        drawConnectors();
        focusRegion('fit');
    });
})();
