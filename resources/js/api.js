export async function api(url, options = {}) {
    const headers = {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content, ...options.headers};
    if (options.body && !(options.body instanceof FormData)) { headers['Content-Type'] = 'application/json'; options.body = JSON.stringify(options.body); }
    const response = await fetch(url, {...options, headers, credentials: 'same-origin'});
    if (response.status === 401 || response.status === 419) {
        throw new Error(label('Your session expired. Reload or sign in again.','انتهت الجلسة. أعد تحميل الصفحة أو سجل الدخول مجدداً.'));
    }
    let data = {};
    if (response.status !== 204) {
        try { data = await response.json(); } catch { throw new Error(label('Unexpected server response. Reload and try again.','استجابة غير متوقعة. أعد تحميل الصفحة وحاول مجدداً.')); }
    }
    if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join('\n') : data.message || 'Request failed.');
    return data;
}
export const label = (en, ar) => document.documentElement.lang === 'ar' ? ar : en;
export function formData(form) {
    const data={};
    for(const [key,value] of new FormData(form)){if(key.endsWith('[]'))(data[key.slice(0,-2)]??=[]).push(value);else data[key]=value;}
    if(form.querySelector('[name="features[]"]')&&!data.features)data.features=[];
    return data;
}
export function element(tag, text, props = {}) { const node = document.createElement(tag); node.textContent = text; Object.assign(node, props); return node; }
document.querySelectorAll('[data-api-form]').forEach(form => {
    let pending = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending) return;
        const output = form.querySelector('[role="status"]') || form.appendChild(element('p', '', {role:'status'}));
        const buttons = [...form.querySelectorAll('[type="submit"]')];
        pending = true;
        let navigating = false;
        buttons.forEach(button => button.disabled = true);
        output.textContent = label('Saving…','جارٍ الحفظ…');
        try {
            const data = await api(form.action, {method: form.dataset.method || form.method || 'POST', body: formData(form)});
            if (data.redirect) {
                const target = new URL(data.redirect, location.origin);
                if (target.origin !== location.origin) throw new Error('Invalid redirect.');
                navigating = true;
                location.assign(target.href);
            } else if (form.dataset.reload !== undefined) {
                navigating = true;
                location.reload();
            } else output.textContent = data.message || label('Saved.','تم الحفظ.');
        } catch (error) {
            output.textContent = error.message;
        } finally {
            if (!navigating) {
                pending = false;
                buttons.forEach(button => button.disabled = false);
            }
        }
    });
});
