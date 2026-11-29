(() => {
    const prefs = window.YallaPreferences;
    const text = (key, fallback) => window.YallaText?.(key, fallback) ?? fallback;
    function syncTheme() {
        document.querySelectorAll('[data-theme-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', String(prefs.theme === 'dark'));
            button.setAttribute('aria-label', prefs.language === 'ar' ? 'تبديل المظهر' : 'Switch theme');
        });
    }
    document.querySelectorAll('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => {
        prefs.toggleTheme(); syncTheme();
    }));
    syncTheme();
    document.addEventListener('yalla:language', syncTheme);

    const menu = document.querySelector('[data-menu-toggle]');
    if (menu && document.getElementById(menu.getAttribute('aria-controls'))) {
        const nav = document.getElementById(menu.getAttribute('aria-controls'));
        const close = () => { nav.classList.remove('is-open'); menu.setAttribute('aria-expanded', 'false'); };
        menu.addEventListener('click', () => {
            const opened = nav.classList.toggle('is-open');
            menu.setAttribute('aria-expanded', String(opened));
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && nav.classList.contains('is-open')) { close(); menu.focus(); }
        });
        matchMedia('(min-width: 851px)').addEventListener('change', event => { if (event.matches) close(); });
    }
    // Prevent submission of any remaining explicitly marked illustrative forms.
    document.querySelectorAll('[data-preview-form]').forEach(form => form.addEventListener('submit', event => event.preventDefault()));
    document.querySelectorAll('[data-password]').forEach(button => {
        const input = document.getElementById(button.dataset.password);
        if (!input) return;
        const sync = () => {
            const visible = input.type === 'text';
            button.textContent = visible ? text('ui.hide', 'إخفاء') : text('ui.show', 'إظهار');
            button.setAttribute('aria-pressed', String(visible));
        };
        button.addEventListener('click', () => { input.type = input.type === 'password' ? 'text' : 'password'; sync(); });
        document.addEventListener('yalla:language', sync);
        sync();
    });
    document.querySelectorAll('[data-tabs]').forEach(group => {
        const tabs = [...group.querySelectorAll('[role=tab]')];
        const select = (index, focus = false) => {
            tabs.forEach((tab, i) => {
                const selected = index === i;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
                const panel = document.getElementById(tab.getAttribute('aria-controls'));
                if (panel) panel.hidden = !selected;
            });
            if (focus) tabs[index].focus();
        };
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => select(index));
            tab.addEventListener('keydown', event => {
                const direction = document.documentElement.dir === 'rtl' ? -1 : 1;
                const next = {ArrowRight: index + direction, ArrowLeft: index - direction, Home: 0, End: tabs.length - 1}[event.key];
                if (next !== undefined) { event.preventDefault(); select((next + tabs.length) % tabs.length, true); }
            });
        });
        if (tabs.length) select(0);
    });
    // Local preview only. Object URLs are revoked when a selection changes.
    document.querySelectorAll('[data-file-preview]').forEach(output => {
        const input = document.getElementById(output.dataset.filePreview);
        if (!input) return;
        let url;
        input.addEventListener('change', () => {
            if (url) URL.revokeObjectURL(url);
            url = undefined;
            output.replaceChildren();
            const file = input.files?.[0];
            if (!file) return;
            output.append(document.createTextNode(file.name));
            if (file.type.startsWith('image/')) {
                url = URL.createObjectURL(file);
                const image = document.createElement('img'); image.src = url; image.alt = file.name;
                output.append(image);
            } else if (file.type === 'application/pdf') {
                url = URL.createObjectURL(file);
                const link = document.createElement('a');
                link.href = url; link.target = '_blank'; link.rel = 'noopener';
                link.textContent = file.name; output.append(link);
            }
        });
        window.addEventListener('pagehide', () => { if (url) URL.revokeObjectURL(url); });
    });
    // Preserve only search parameters in the URL, never identity or payment details.
    const contextKeys = ['city', 'pickup', 'return', 'type'];
    const context = new URLSearchParams(location.search);
    const dateValue = /^\d{4}-\d{2}-\d{2}$/;
    for (const key of contextKeys) {
        const input = document.getElementById(key);
        const value = context.get(key);
        if (input && value && (input.type !== 'date' || dateValue.test(value))) {
            input.value = input.type === 'datetime-local' && dateValue.test(value) ? `${value}T10:00` : value;
        }
    }
    const updateContextLinks = () => {
        document.querySelectorAll('.context-link').forEach(link => {
            const target = new URL(link.href);
            for (const key of contextKeys) {
                const field = document.getElementById(key);
                const value = key === 'type' && link.classList.contains('category-card')
                    ? target.searchParams.get('type')
                    : (field ? field.value : context.get(key));
                if (value) target.searchParams.set(key, value); else target.searchParams.delete(key);
            }
            link.href = target.href;
        });
    };
    updateContextLinks();
    contextKeys.forEach(key => document.getElementById(key)?.addEventListener('change', updateContextLinks));
    const localDate = () => {
        const date = new Date();
        return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    };
    const pickup = document.getElementById('pickup');
    const returned = document.getElementById('return');
    if (pickup && returned) {
        const ammanNow = new Intl.DateTimeFormat('sv-SE', {timeZone:'Asia/Amman', year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit', hourCycle:'h23'}).format(new Date(Date.now()+90*60*1000)).replace(' ', 'T');
        pickup.min = pickup.type === 'datetime-local' ? ammanNow : localDate();
        function checkDates() {
            returned.min = pickup.value || pickup.min;
            returned.setCustomValidity(returned.value && pickup.value && returned.value <= pickup.value
                ? text('search.dateError', 'يجب أن يكون تاريخ الإرجاع بعد الاستلام.') : '');
        }
        pickup.addEventListener('change', checkDates);
        returned.addEventListener('change', checkDates);
        document.addEventListener('yalla:language', checkDates);
        checkDates();
    }
})();
