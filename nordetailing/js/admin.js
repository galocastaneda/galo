/* Nör Detailing — JavaScript del panel */
(function () {
    'use strict';

    // Menú lateral en celulares
    const toggle = document.querySelector('[data-admin-toggle]');
    const overlay = document.querySelector('[data-admin-overlay]');
    const setOpen = (open) => {
        document.body.classList.toggle('admin-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', String(open));
    };
    if (toggle) toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('admin-open')));
    if (overlay) overlay.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });

    // Confirmación antes de acciones destructivas
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-confirm]');
        if (btn && !window.confirm(btn.getAttribute('data-confirm'))) {
            e.preventDefault();
        }
    });

    // Vista previa de imágenes antes de subir
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        const box = document.createElement('div');
        box.className = 'preview';
        input.after(box);
        input.addEventListener('change', () => {
            box.innerHTML = '';
            Array.from(input.files).forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                if (file.size > 5 * 1024 * 1024) {
                    const p = document.createElement('p');
                    p.className = 'field__error';
                    p.textContent = file.name + ' supera los 5 MB.';
                    box.appendChild(p);
                    return;
                }
                const img = document.createElement('img');
                img.alt = file.name;
                img.src = URL.createObjectURL(file);
                img.onload = () => URL.revokeObjectURL(img.src);
                box.appendChild(img);
            });
        });
    });

    // Evitar doble envío
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            setTimeout(() => form.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; }), 0);
        });
    });
})();
