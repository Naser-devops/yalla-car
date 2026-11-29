/* Only visual preferences are persistent. */
(() => {
    const read = (name, fallback) => {
        try { return localStorage.getItem(name) || fallback; } catch { return fallback; }
    };
    const save = (name, value) => {
        try { localStorage.setItem(name, value); } catch { /* Storage may be disabled. */ }
    };
    const html = document.documentElement;
    let language = read('yallacar.language', 'ar') === 'en' ? 'en' : 'ar';
    let theme = read('yallacar.theme', 'light') === 'dark' ? 'dark' : 'light';
    html.dataset.theme = theme;
    html.lang = language;
    html.dir = language === 'ar' ? 'rtl' : 'ltr';
    window.YallaPreferences = {
        get language() { return language; },
        setLanguage(value) {
            language = value === 'en' ? 'en' : 'ar';
            html.lang = language;
            html.dir = language === 'ar' ? 'rtl' : 'ltr';
            save('yallacar.language', language);
        },
        get theme() { return theme; },
        toggleTheme() {
            theme = theme === 'dark' ? 'light' : 'dark';
            html.dataset.theme = theme;
            save('yallacar.theme', theme);
        }
    };
})();
