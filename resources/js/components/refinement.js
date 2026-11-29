(() => {
    // Native dialogs supply focus containment and Escape handling.
    document.querySelectorAll('[data-dialog-open]').forEach(button => {
        const dialog = document.getElementById(button.dataset.dialogOpen);
        if (!dialog) return;
        button.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('close', () => button.focus());
    });
    document.querySelectorAll('[data-dialog-close]').forEach(button => {
        button.addEventListener('click', () => button.closest('dialog')?.close());
    });
    document.querySelectorAll('[data-gallery]').forEach(button => {
        button.addEventListener('click', () => {
            const gallery = button.closest('.gallery');
            const main = gallery?.querySelector('.gallery-main img');
            if (!main) return;
            main.src = button.dataset.gallery;
            main.alt = button.dataset.alt || button.querySelector('img')?.alt || '';
            gallery.querySelectorAll('[data-gallery]').forEach(item => {
                item.setAttribute('aria-pressed', String(item === button));
            });
        });
    });
    document.querySelectorAll('[data-range-output]').forEach(input => {
        const output = document.getElementById(input.dataset.rangeOutput);
        const update = () => { if (output) output.value = `${input.value} JOD`; };
        input.addEventListener('input', update);
        update();
    });
})();
