document.querySelectorAll('[data-chart]').forEach((chart) => {
    chart.querySelectorAll('[data-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            const byShare = button.dataset.mode === 'share';
            chart.querySelectorAll('[data-mode]').forEach((choice) => {
                choice.setAttribute('aria-pressed', String(choice === button));
            });
            chart.querySelectorAll('.bar-row').forEach((row) => {
                row.querySelector('b').textContent = byShare ? row.dataset.share + '%' : row.dataset.count + ' ' + chart.dataset.unit;
                row.querySelector('i').style.width = (byShare ? row.dataset.share : row.dataset.width) + '%';
            });
        });
    });
});
const menu = document.querySelector('.menu-toggle');
const more = document.querySelector('.nav-more');
if (more) {
    document.addEventListener('click', (event) => {
        if (!more.contains(event.target)) more.open = false;
    });
    more.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && more.open) {
            more.open = false;
            more.querySelector('summary').focus();
            event.stopPropagation();
        }
    });
}
if (menu) {
    menu.addEventListener('click', () => {
        const expanded = menu.getAttribute('aria-expanded') === 'true';
        menu.setAttribute('aria-expanded', String(!expanded));
        document.getElementById('navigation').classList.toggle('is-open', !expanded);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            menu.click();
            menu.focus();
        }
    });
}

// Keep mobile navigation predictable for pointer and keyboard users.
if (menu) {
    const navigation = document.getElementById('navigation');
    const closeMenu = () => {
        menu.setAttribute('aria-expanded', 'false');
        navigation.classList.remove('is-open');
        if (more) more.open = false;
    };
    document.addEventListener('click', (event) => {
        if (window.matchMedia('(max-width: 820px)').matches && !navigation.contains(event.target) && !menu.contains(event.target)) closeMenu();
    });
    navigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeMenu();
    });
    window.matchMedia('(min-width: 821px)').addEventListener('change', closeMenu);
}

// Restore only the submitted form, never a password or a CSRF token.
const recovery = document.getElementById('form-recovery');
if (recovery) {
    const values = JSON.parse(recovery.textContent);
    const target = Array.from(document.forms).find(form => {
        const action = form.elements.namedItem('action');
        const id = form.elements.namedItem('id');
        return action && action.value === (values.action || 'message') && (!values.id || (id && id.value === values.id));
    });
    if (target) {
        Object.entries(values).forEach(([name, value]) => {
            if (['action', 'id', 'status'].includes(name)) return;
            const field = target.elements.namedItem(name);
            if (field && ['INPUT', 'TEXTAREA', 'SELECT'].includes(field.tagName)) field.value = value;
        });
        const details = target.closest('details');
        if (details) details.open = true;
    }
    document.querySelector('[data-form-error]')?.focus();
}
const messageBody = document.querySelector('.page-guestbook textarea[name="body"]');
const counter = document.querySelector('[data-character-count]');
if (messageBody && counter) {
    const update = () => { counter.textContent = `${Array.from(messageBody.value).length} / 500`; };
    messageBody.addEventListener('input', update);
    update();
}
document.querySelectorAll('[data-dismiss-notice]').forEach(button => {
    button.addEventListener('click', () => button.closest('.notice').remove());
});

const messageForm = document.querySelector('.page-guestbook form');
if (messageForm) {
    messageForm.addEventListener('submit', (event) => {
        if (messageForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        messageForm.dataset.submitting = 'true';
        messageForm.setAttribute('aria-busy', 'true');
        messageForm.querySelector('button[type="submit"]').disabled = true;
    });
    window.addEventListener('pageshow', () => {
        delete messageForm.dataset.submitting;
        messageForm.removeAttribute('aria-busy');
        messageForm.querySelector('button[type="submit"]').disabled = false;
    });
}
