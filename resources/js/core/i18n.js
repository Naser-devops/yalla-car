import {loadWorkspaceTranslations} from './workspace-i18n.js';
(() => {
    const base = document.documentElement.dataset.langBase;
    const prefs = window.YallaPreferences;
    let dictionary = {};
    let sequence = 0;
    const translate = (key, fallback) => dictionary[key] ?? fallback;
    window.YallaText = translate;
    function showState(state) {
        const status = document.getElementById('interface-status');
        if (!status) return;
        status.hidden = !state;
        status.querySelectorAll('[data-state]').forEach(item => { item.hidden = item.dataset.state !== state; });
    }
    async function apply(language) {
        const request = ++sequence;
        showState('loading');
        try {
            const response = await fetch(`${base}/${language}.json`);
            if (!response.ok) throw new Error('Translation file unavailable');
            const next = await response.json();
            await loadWorkspaceTranslations();
            if (request !== sequence) return;
            dictionary = next;
            prefs.setLanguage(language);
            document.querySelectorAll('[data-i18n]').forEach(element => {
                const value = dictionary[element.dataset.i18n];
                if (typeof value === 'string') element.textContent = value;
            });
            document.querySelectorAll('[data-language-toggle]').forEach(button => {
                button.textContent = language === 'ar' ? 'EN' : 'AR';
                button.setAttribute('aria-label', language === 'ar' ? 'Switch to English' : 'التبديل إلى العربية');
            });
            showState(null);
            document.dispatchEvent(new Event('yalla:language'));
        } catch (error) {
            if (request === sequence) {
                console.error('Unable to apply language translations.', error);
                showState('error');
            }
        }
    }
    document.querySelectorAll('[data-language-toggle]').forEach(button => {
        button.addEventListener('click', () => apply(prefs.language === 'ar' ? 'en' : 'ar'));
    });
    apply(prefs.language);
})();
