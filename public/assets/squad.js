/** 北美看台 · 球队详情面板、名册搜索及位置筛选。 */
(() => {
    'use strict';
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase().trim();
    function enhanceProfile(profile) {
        if (profile.dataset.squadReady) return;
        profile.dataset.squadReady = 'true';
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
    let pointerOnBackdrop = false;
    const lockPage = () => {
        savedOverflow = document.body.style.overflow;
        savedPadding = document.body.style.paddingRight;
        const gutter = Math.max(0, window.innerWidth - document.documentElement.clientWidth);
        if (gutter) document.body.style.paddingRight = `${parseFloat(getComputedStyle(document.body).paddingRight) + gutter}px`;
        document.body.style.overflow = 'hidden';
    };
    const unlockPage = () => {
        document.body.style.overflow = savedOverflow;
        document.body.style.paddingRight = savedPadding;
    };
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
        if (!dialog.open || event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('a[href], button, input, select, textarea, summary, [tabindex]')].filter(element => {
            if (element.tabIndex < 0 || element.matches(':disabled') || element.closest('[hidden], [inert]')) return false;
            return element.getClientRects().length > 0 && getComputedStyle(element).visibility === 'visible';
        });
        const first = focusable[0] || close;
        const last = focusable[focusable.length - 1] || close;
        const active = document.activeElement;
        if (!focusable.includes(active) || (event.shiftKey && active === first) || (!event.shiftKey && active === last)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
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
        sequence++;
        controller?.abort();
        unlockPage();
        content.removeAttribute('aria-busy');
        if (opener?.isConnected) opener.focus({ preventScroll: true });
        opener = null;
    });
})();
