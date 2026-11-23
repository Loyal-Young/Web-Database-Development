(() => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const menu = document.querySelector('[data-nav-menu]');
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    document.querySelectorAll('[data-dismiss-notice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wrap = btn.closest('.flash-wrap');
            if (wrap) wrap.remove();
        });
    });

    const errBanner = document.querySelector('[data-form-error]');
    if (errBanner) {
        errBanner.focus();
    }

    const recoveryEl = document.getElementById('form-recovery');
    if (recoveryEl) {
        try {
            const data = JSON.parse(recoveryEl.textContent || '{}');
            const actionVal = data.action || '';
            const idVal = data.id || '';
            let targetForm = null;
            if (actionVal) {
                document.querySelectorAll('form').forEach((form) => {
                    const a = form.querySelector('input[name="action"]');
                    const i = form.querySelector('input[name="id"]');
                    if (a && a.value === actionVal && (!idVal || (i && String(i.value) === String(idVal)))) {
                        targetForm = form;
                    }
                });
            } else {
                targetForm = document.querySelector('form[method="post"]:not(.logout-form)');
            }
            if (targetForm) {
                Object.entries(data).forEach(([k, v]) => {
                    if (k === 'csrf_token' || k === 'action') return;
                    const input = targetForm.querySelector(`[name="${CSS.escape(k)}"]`);
                    if (input && input.type !== 'hidden') {
                        input.value = String(v ?? '');
                    }
                });
            }
        } catch (_) {}
    }
})();
