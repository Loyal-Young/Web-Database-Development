// 三幕共用球面和相机姿态。只在拖动、按键、切场或画布尺寸改变时绘制。
(() => {
    const replay = document.querySelector('[data-replay]');
    if (!replay?.querySelector('[data-atlas-orb]')) return;

    const startYaw = -1.60;
    const startPitch = 0.38;
    const maxPitch = Math.PI / 2 - 0.04;
    const mapURL = new URL('atlas-map.png', document.currentScript.src);
    const map = new Image();
    const canvas = document.createElement('canvas');
    canvas.setAttribute('data-atlas-canvas', '');
    canvas.setAttribute('aria-hidden', 'true');
    canvas.hidden = true;

    let yaw = startYaw, pitch = startPitch;
    let orb = null, renderer = null, rendererFailed = false;
    let drag = null, frame = 0, onScreen = true;
    const resize = window.ResizeObserver ? new ResizeObserver(requestDraw) : null;
    const visibility = window.IntersectionObserver ? new IntersectionObserver(entries => {
        const entry = entries.find(item => item.target === orb);
        if (!entry) return;
        onScreen = entry.isIntersecting;
        if (onScreen) requestDraw();
        else finishDrag();
    }) : null;

    function requestDraw() {
        if (!frame && orb && onScreen && !document.hidden) frame = requestAnimationFrame(draw);
    }

    function setInteractive(enabled) {
        if (!orb || orb.hasAttribute('data-atlas-interactive') === enabled) return;
        orb.toggleAttribute('data-atlas-interactive', enabled);
        if (enabled) {
            orb.tabIndex = 0;
            orb.setAttribute('role', 'group');
            orb.setAttribute('aria-label', '地球足球，按住左键拖动旋转；也可使用方向键，按 Home 归位');
        } else {
            ['tabindex', 'role', 'aria-label'].forEach(name => orb.removeAttribute(name));
        }
    }

    function usePoster() {
        rendererFailed = true;
        renderer?.dispose();
        renderer = null;
        canvas.hidden = true;
        orb?.removeAttribute('data-atlas-ready');
        setInteractive(false);
        finishDrag();
    }

    function draw() {
        frame = 0;
        if (!orb || !onScreen || document.hidden || rendererFailed || !map.naturalWidth) return;
        const width = orb.clientWidth;
        if (!width) return;
        const size = Math.min(900, Math.round(width * Math.min(devicePixelRatio || 1, 1.65)));
        if (canvas.width !== size || canvas.height !== size) canvas.width = canvas.height = size;
        try {
            if (!renderer) renderer = window.createAtlasRenderer(canvas, map);
            if (!renderer) { usePoster(); return; }
            renderer.draw({yaw, pitch, x:0, y:0, accent:orb.closest('.atlas-cover').dataset.shot});
            canvas.hidden = false;
            orb.setAttribute('data-atlas-ready', '');
            setInteractive(true);
        } catch {
            usePoster();
        }
    }

    function rotate(horizontal, vertical) {
        // 允许连续绕球任意圈；缩小经度数值以维持浮点精度。
        yaw = (yaw + horizontal) % (2 * Math.PI);
        pitch = Math.max(-maxPitch, Math.min(maxPitch, pitch + vertical));
        requestDraw();
    }

    function finishDrag() {
        if (!drag) return;
        const id = drag.id;
        drag = null;
        if (orb.hasPointerCapture(id)) orb.releasePointerCapture(id);
        replay.removeAttribute('data-atlas-dragging');
        replay.dispatchEvent(new Event('atlas-dragchange'));
    }

    function selectPanel() {
        const next = replay.querySelector('[data-replay-panel]:not([hidden]) [data-atlas-orb]');
        if (orb === next) return;
        const carryFrame = onScreen && !document.hidden && orb?.hasAttribute('data-atlas-ready');
        if (orb) {
            finishDrag();
            resize?.unobserve(orb);
            visibility?.unobserve(orb);
            setInteractive(false);
            orb.removeAttribute('data-atlas-ready');
        }
        orb = next;
        if (!orb) return;
        canvas.hidden = !carryFrame;
        orb.append(canvas);
        resize?.observe(orb);
        onScreen = !!carryFrame || !visibility;
        visibility?.observe(orb);
        if (carryFrame) {
            // 在新场次首次绘制前交接当前姿态，避免短暂露出初始角度的海报。
            cancelAnimationFrame(frame);
            draw();
        } else {
            requestDraw();
        }
    }

    replay.addEventListener('pointerdown', event => {
        if (drag || !event.isPrimary || event.button !== 0 || !orb?.hasAttribute('data-atlas-interactive') ||
            !orb.contains(event.target)) return;
        // 阻止鼠标点击取得持续的键盘焦点，让回放在松手时继续。触屏纵向滚动由 pan-y 管理。
        event.preventDefault();
        drag = {id:event.pointerId, x:event.clientX, y:event.clientY, touchPending:event.pointerType === 'touch'};
        orb.setPointerCapture(event.pointerId);
        replay.setAttribute('data-atlas-dragging', '');
        const focused = document.activeElement;
        if (orb.closest('[data-replay-panel]').contains(focused)) focused.blur();
        replay.dispatchEvent(new Event('atlas-dragchange'));
    });

    function moveDrag(event) {
        const dx = event.clientX - drag.x;
        const dy = event.clientY - drag.y;
        if (drag.touchPending) {
            if (Math.max(Math.abs(dx), Math.abs(dy)) < 5) return;
            if (Math.abs(dy) > Math.abs(dx)) { finishDrag(); return; }
            drag.touchPending = false;
        }
        if (!dx && !dy) return;
        drag.x = event.clientX;
        drag.y = event.clientY;
        const sensitivity = 2.4 / Math.max(1, orb.clientWidth);
        rotate(-dx * sensitivity, dy * sensitivity);
    }

    replay.addEventListener('pointermove', event => {
        if (event.pointerId !== drag?.id) return;
        // 鼠标多个按键交错时，左键释放可能只发送 pointermove 而没有 pointerup。
        if (event.pointerType === 'mouse' && !(event.buttons & 1)) { finishDrag(); return; }
        moveDrag(event);
    });
    replay.addEventListener('pointerup', event => {
        if (event.pointerId !== drag?.id) return;
        moveDrag(event);
        finishDrag();
    });
    ['pointercancel', 'lostpointercapture'].forEach(name => {
        replay.addEventListener(name, event => { if (event.pointerId === drag?.id) finishDrag(); });
    });
    replay.addEventListener('keydown', event => {
        if (event.target !== orb || !orb.hasAttribute('data-atlas-interactive') || drag ||
            event.ctrlKey || event.metaKey || event.altKey) return;
        const step = Math.PI / 16;
        switch (event.key) {
            case 'ArrowLeft': rotate(step, 0); break;
            case 'ArrowRight': rotate(-step, 0); break;
            case 'ArrowUp': rotate(0, -step); break;
            case 'ArrowDown': rotate(0, step); break;
            case 'Home':
                yaw = startYaw;
                pitch = startPitch;
                requestDraw();
                break;
            default: return;
        }
        event.preventDefault();
    });

    canvas.addEventListener('webglcontextlost', event => { event.preventDefault(); usePoster(); });
    canvas.addEventListener('webglcontextrestored', () => { rendererFailed = false; requestDraw(); });
    const observer = new MutationObserver(selectPanel);
    replay.querySelectorAll('[data-replay-panel]').forEach(panel => {
        observer.observe(panel, {attributes:true, attributeFilter:['hidden']});
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) finishDrag(); else requestDraw(); });
    window.addEventListener('blur', finishDrag);
    window.addEventListener('resize', requestDraw);
    map.addEventListener('load', requestDraw);
    map.src = mapURL.href;
    selectPanel();
})();
