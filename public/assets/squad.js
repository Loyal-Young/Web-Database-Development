/** 北美看台 · 球队详情面板、名册搜索及位置筛选。 */
(() => {
    'use strict';
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
    const photoDialog = document.getElementById('player-photo-dialog');
    const usePhotoDialog = photoDialog && typeof photoDialog.showModal === 'function';
    function disablePhoto(link) {
        if (!link) return;
        const focused = document.activeElement === link;
        link.hidden = true;
        link.removeAttribute('href');
        link.removeAttribute('data-player-photo');
        const fallback = link.closest('[data-player-photo-slot]')?.querySelector('[data-player-photo-fallback]');
        fallback?.removeAttribute('aria-hidden');
        fallback?.setAttribute('title', '照片暂时无法显示');
        if (focused) fallback?.focus({ preventScroll: true });
    }
    function enhanceProfile(profile) {
        if (profile.dataset.squadReady) return;
        profile.dataset.squadReady = 'true';
        profile.querySelectorAll('[data-player-thumb]').forEach(image => {
            image.addEventListener('error', () => disablePhoto(image.closest('[data-player-photo]')), { once: true });
            if (image.complete && !image.naturalWidth) disablePhoto(image.closest('[data-player-photo]'));
        });
        const tabs = profile.querySelector('.squad-tabs');
        const sections = [...profile.querySelectorAll('[data-squad-section]')];
        const selectSection = value => {
            tabs.querySelectorAll('[data-squad-tab]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.squadTab === value)));
            sections.forEach(section => { section.hidden = section.dataset.squadSection !== value; });
        };
        tabs.hidden = false;
        tabs.addEventListener('click', event => {
            const button = event.target.closest('[data-squad-tab]');
            if (button) selectSection(button.dataset.squadTab);
        });
        selectSection('roster');
        const tools = profile.querySelector('.squad-tools');
        if (!tools) return;
        const input = profile.querySelector('[data-squad-search]');
        const players = [...profile.querySelectorAll('[data-squad-player]')];
        const groups = [...profile.querySelectorAll('[data-squad-group]')];
        const positions = [...profile.querySelectorAll('[data-squad-position]')];
        const status = profile.querySelector('.squad-showing');
        const empty = profile.querySelector('.squad-filter-empty');
        let position = 'all';
        const searchText = new Map(players.map(player => [player, normalize(player.dataset.search || '')]));
        const filter = () => {
            const query = normalize(input.value);
            let count = 0;
            players.forEach(player => {
                player.hidden = !((position === 'all' || player.dataset.position === position) && searchText.get(player).includes(query));
                if (!player.hidden) count++;
            });
            groups.forEach(group => { group.hidden = ![...group.querySelectorAll('[data-squad-player]')].some(player => !player.hidden); });
            empty.hidden = count > 0;
            status.textContent = count === players.length ? `显示全部 ${count} 名球员` : `显示 ${count} / ${players.length} 名球员`;
        };
        input.addEventListener('input', filter);
        positions.forEach(button => button.addEventListener('click', () => {
            position = button.dataset.squadPosition;
            positions.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            filter();
        }));
        tools.hidden = false;
        status.hidden = false;
    }
    document.querySelectorAll('[data-squad-profile]').forEach(enhanceProfile);
    const dialog = document.getElementById('squad-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const content = dialog.querySelector('[data-squad-content]');
    const title = dialog.querySelector('#squad-dialog-title');
    const close = dialog.querySelector('[data-squad-close]');
    let opener = null;
    let controller = null;
    let sequence = 0;
    let savedOverflow = '';
    let savedPadding = '';
    let pageLocks = 0;
    let pointerOnBackdrop = false;
    const lockPage = () => {
        if (pageLocks++ > 0) return;
        savedOverflow = document.body.style.overflow;
        savedPadding = document.body.style.paddingRight;
        const gutter = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        if (gutter) document.body.style.paddingRight = `${parseFloat(getComputedStyle(document.body).paddingRight) + gutter}px`;
        document.body.style.overflow = 'hidden';
    };
    const unlockPage = () => {
        if (pageLocks === 0 || --pageLocks > 0) return;
        document.body.style.overflow = savedOverflow;
        document.body.style.paddingRight = savedPadding;
    };
    const trapFocus = (modal, closeButton, event) => {
        const focusable = [...modal.querySelectorAll('a[href], button, input, select, textarea, summary, [tabindex]')].filter(element => {
            if (element.tabIndex < 0 || element.matches(':disabled') || element.closest('[hidden], [inert]')) return false;
            return element.getClientRects().length > 0 && getComputedStyle(element).visibility === 'visible';
        });
        const first = focusable[0] || closeButton;
        const last = focusable[focusable.length - 1] || closeButton;
        const active = document.activeElement;
        if (!focusable.includes(active) || (event.shiftKey && active === first) || (!event.shiftKey && active === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    };
    if (usePhotoDialog) {
        const photoClose = photoDialog.querySelector('[data-player-photo-close]');
        const photoStage = photoDialog.querySelector('[data-player-photo-stage]');
        const photoStatus = photoDialog.querySelector('[data-player-photo-status]');
        let photoOpener = null;
        let photoSequence = 0;
        let photoPointerOutside = false;
        document.addEventListener('click', event => {
            const link = event.target.closest('a[data-player-photo]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
            const href = new URL(link.href, window.location.href);
            if (href.origin !== window.location.origin || !/\/assets\/players\/[A-Za-z0-9._-]+\.(?:webp|png|jpe?g)$/i.test(href.pathname)) return;
            if (!photoDialog.open) {
                try { photoDialog.showModal(); } catch { return; }
                lockPage();
            }
            event.preventDefault();
            photoOpener = link;
            photoClose.focus({ preventScroll: true });
            photoDialog.scrollTop = 0;
            photoDialog.querySelector('#player-photo-title').textContent = link.dataset.photoName || '球员照片';
            photoDialog.querySelector('[data-player-photo-meta]').textContent = link.dataset.photoMeta || '';
            photoDialog.querySelector('[data-player-photo-credit]').textContent = link.dataset.photoCredit || '';
            const caption = photoDialog.querySelector('[data-player-photo-caption]');
            caption.textContent = link.dataset.photoCaption || '';
            caption.hidden = !caption.textContent;
            const source = photoDialog.querySelector('[data-player-photo-source]');
            source.removeAttribute('href');
            source.hidden = true;
            try {
                const sourceUrl = new URL(link.dataset.photoSource);
                if (['https:', 'http:'].includes(sourceUrl.protocol)) {
                    source.href = sourceUrl.href;
                    source.hidden = false;
                }
            } catch { /* A missing source stays hidden. */ }
            const current = ++photoSequence;
            const fullImage = new Image();
            fullImage.dataset.playerPhotoFull = '';
            fullImage.alt = `${link.dataset.photoName || '球员'}的官方照片`;
            fullImage.decoding = 'async';
            fullImage.hidden = true;
            photoStage.querySelector('[data-player-photo-full]').replaceWith(fullImage);
            photoStatus.textContent = '正在载入照片…';
            photoStatus.hidden = false;
            photoStage.setAttribute('aria-busy', 'true');
            fullImage.onload = () => {
                if (current !== photoSequence || !photoDialog.open) return;
                fullImage.hidden = false;
                photoStatus.hidden = true;
                photoStage.removeAttribute('aria-busy');
            };
            fullImage.onerror = () => {
                if (current !== photoSequence || !photoDialog.open) return;
                photoStatus.textContent = '照片暂时无法显示，请关闭后继续查看球员资料。';
                photoStage.removeAttribute('aria-busy');
                disablePhoto(link);
            };
            fullImage.src = href.href;
        });
        photoClose.addEventListener('click', () => photoDialog.close());
        document.addEventListener('keydown', event => {
            if (photoDialog.open && event.key === 'Tab') trapFocus(photoDialog, photoClose, event);
        });
        const outsidePhoto = event => {
            const box = photoDialog.getBoundingClientRect();
            return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
        };
        photoDialog.addEventListener('pointerdown', event => { photoPointerOutside = event.target === photoDialog && outsidePhoto(event); });
        photoDialog.addEventListener('click', event => {
            if (photoPointerOutside && event.target === photoDialog && outsidePhoto(event)) photoDialog.close();
            photoPointerOutside = false;
        });
        photoDialog.addEventListener('close', () => {
            photoSequence++;
            unlockPage();
            photoStage.removeAttribute('aria-busy');
            if (photoOpener?.isConnected) {
                const target = photoOpener.hidden ? photoOpener.closest('[data-player-photo-slot]')?.querySelector('[data-player-photo-fallback]') : photoOpener;
                // A parent closed by navigation must not receive focus behind the page.
                if (target?.getClientRects().length) target.focus({ preventScroll: true });
            }
            photoOpener = null;
        });
    }
    const makeMessage = (className, text) => {
        const message = document.createElement('div');
        message.className = className;
        message.setAttribute('role', 'status');
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        message.append(paragraph);
        return message;
    };
    async function loadProfile(href) {
        controller?.abort();
        controller = new AbortController();
        const current = ++sequence;
        title.textContent = '球队档案';
        content.setAttribute('aria-busy', 'true');
        content.replaceChildren(makeMessage('squad-loading', '正在载入球队档案…'));
        content.scrollTop = 0;
        const endpoint = new URL(href);
        endpoint.searchParams.set('fragment', '1');
        endpoint.hash = '';
        try {
            const response = await fetch(endpoint, { signal: controller.signal, headers: { 'Accept': 'text/html' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error('无法载入球队档案');
            const html = await response.text();
            if (current !== sequence || !dialog.open) return;
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const profile = parsed.querySelector('[data-squad-profile]');
            if (!profile) throw new Error('球队档案格式有误');
            content.replaceChildren(profile);
            enhanceProfile(profile);
            title.textContent = `${profile.dataset.squadName} · 球队档案`;
        } catch (error) {
            if (error.name === 'AbortError' || current !== sequence || !dialog.open) return;
            const message = makeMessage('squad-error', '暂时无法载入球队档案，请重试。');
            const actions = document.createElement('div');
            actions.className = 'squad-error-actions';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = '重新加载';
            retry.addEventListener('click', () => { close.focus(); loadProfile(href); });
            const fallback = document.createElement('a');
            fallback.href = href;
            fallback.textContent = '打开完整页面 ↗';
            actions.append(retry, fallback);
            message.append(actions);
            content.replaceChildren(message);
        } finally {
            if (current === sequence) content.removeAttribute('aria-busy');
        }
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-squad-team]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const href = new URL(link.href, window.location.href);
        if (href.origin !== window.location.origin || href.searchParams.get('page') !== 'squad') return;
        if (!dialog.open) {
            opener = link;
            try { dialog.showModal(); } catch { return; }
            lockPage();
            close.focus({ preventScroll: true });
        }
        event.preventDefault();
        loadProfile(href.href);
    });
    close.addEventListener('click', () => dialog.close());
    // Keep keyboard navigation inside the open panel, including the loading/error states.
    document.addEventListener('keydown', event => {
        if (!dialog.open || photoDialog?.open || event.key !== 'Tab') return;
        trapFocus(dialog, close, event);
    });
    const outside = event => {
        const box = dialog.getBoundingClientRect();
        return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
    };
    dialog.addEventListener('pointerdown', event => { pointerOnBackdrop = event.target === dialog && outside(event); });
    dialog.addEventListener('click', event => {
        if (pointerOnBackdrop && event.target === dialog && outside(event)) dialog.close();
        pointerOnBackdrop = false;
    });
    dialog.addEventListener('close', () => {
        if (photoDialog?.open) photoDialog.close();
        sequence++;
        controller?.abort();
        unlockPage();
        content.removeAttribute('aria-busy');
        if (opener?.isConnected) opener.focus({ preventScroll: true });
        opener = null;
    });
})();
