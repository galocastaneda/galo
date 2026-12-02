/* =====================================================================
   Nör Detailing — JavaScript del sitio público (vanilla, sin dependencias)
   ===================================================================== */
(function () {
    'use strict';

    document.documentElement.classList.add('js');

    /* ---------- Header al hacer scroll ---------- */
    const header = document.querySelector('[data-header]');
    const onScroll = () => header && header.classList.toggle('is-scrolled', window.scrollY > 24);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    /* ---------- Menú móvil ---------- */
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');
    const closeNav = () => {
        document.body.classList.remove('nav-open');
        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Abrir menú');
        }
    };
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = document.body.classList.toggle('nav-open');
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        });
        nav.addEventListener('click', (e) => { if (e.target.closest('a')) closeNav(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeNav(); });
        window.addEventListener('resize', () => { if (window.innerWidth > 920) closeNav(); });
    }

    /* ---------- Revelado al hacer scroll ---------- */
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach((el) => io.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------- Filtros de la galería ---------- */
    document.querySelectorAll('[data-filters]').forEach((bar) => {
        const items = document.querySelectorAll('[data-gallery] [data-category]');
        bar.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-filter]');
            if (!btn) return;
            bar.querySelectorAll('[data-filter]').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
                b.setAttribute('aria-pressed', String(b === btn));
            });
            const f = btn.dataset.filter;
            items.forEach((it) => {
                const show = f === '*' || it.dataset.category === f;
                it.classList.toggle('is-hidden', !show);
                if (show) it.classList.add('is-visible');
            });
        });
    });

    /* ---------- Comparador antes / después ---------- */
    document.querySelectorAll('[data-compare]').forEach((box) => {
        const range = box.querySelector('input[type="range"]');
        const update = () => box.style.setProperty('--pos', range.value + '%');
        range.addEventListener('input', update);
        update();
    });

    /* ---------- Lightbox ---------- */
    let lb = null;
    let fotos = [];
    let actual = 0;
    let titulo = '';
    let ultimoFoco = null;

    function crearLightbox() {
        lb = document.createElement('div');
        lb.className = 'lightbox';
        lb.setAttribute('role', 'dialog');
        lb.setAttribute('aria-modal', 'true');
        lb.setAttribute('aria-label', 'Vista ampliada');
        lb.innerHTML =
            '<button type="button" class="lightbox__btn lightbox__close" aria-label="Cerrar">✕</button>' +
            '<button type="button" class="lightbox__btn lightbox__prev" aria-label="Foto anterior">‹</button>' +
            '<button type="button" class="lightbox__btn lightbox__next" aria-label="Foto siguiente">›</button>' +
            '<figure class="lightbox__figure"><img class="lightbox__img" alt=""><figcaption class="lightbox__caption"></figcaption></figure>';
        document.body.appendChild(lb);
        lb.querySelector('.lightbox__close').addEventListener('click', cerrar);
        lb.querySelector('.lightbox__prev').addEventListener('click', () => mostrar(actual - 1));
        lb.querySelector('.lightbox__next').addEventListener('click', () => mostrar(actual + 1));
        lb.addEventListener('click', (e) => { if (e.target === lb) cerrar(); });
        let x0 = null;
        lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        lb.addEventListener('touchend', (e) => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 50) mostrar(actual + (dx < 0 ? 1 : -1));
            x0 = null;
        });
    }

    const etiquetas = { antes: 'Antes', despues: 'Después', general: '' };

    function mostrar(i) {
        if (!fotos.length) return;
        actual = (i + fotos.length) % fotos.length;
        const f = fotos[actual];
        const img = lb.querySelector('.lightbox__img');
        img.src = f.src;
        img.alt = f.alt || titulo;
        const cap = lb.querySelector('.lightbox__caption');
        cap.textContent = '';
        const strong = document.createElement('strong');
        strong.textContent = titulo;
        cap.appendChild(strong);
        const extra = [etiquetas[f.tipo] || '', fotos.length > 1 ? (actual + 1) + ' / ' + fotos.length : ''].filter(Boolean).join(' · ');
        if (extra) cap.appendChild(document.createTextNode(' — ' + extra));
        const multiples = fotos.length > 1;
        lb.querySelector('.lightbox__prev').hidden = !multiples;
        lb.querySelector('.lightbox__next').hidden = !multiples;
    }

    function abrir(lista, caption, origen) {
        if (!lb) crearLightbox();
        fotos = lista;
        titulo = caption || '';
        ultimoFoco = origen;
        mostrar(0);
        lb.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        lb.querySelector('.lightbox__close').focus();
    }

    function cerrar() {
        if (!lb) return;
        lb.classList.remove('is-open');
        document.body.style.overflow = '';
        if (ultimoFoco) ultimoFoco.focus();
    }

    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-lightbox]');
        if (!t) return;
        e.preventDefault();
        try {
            abrir(JSON.parse(t.getAttribute('data-lightbox')), t.dataset.caption, t);
        } catch (err) { /* datos inválidos: no se abre */ }
    });

    document.addEventListener('keydown', (e) => {
        if (!lb || !lb.classList.contains('is-open')) return;
        if (e.key === 'Escape') cerrar();
        if (e.key === 'ArrowLeft') mostrar(actual - 1);
        if (e.key === 'ArrowRight') mostrar(actual + 1);
        if (e.key === 'Tab') { // mantener el foco dentro del diálogo
            const focusables = Array.from(lb.querySelectorAll('button:not([hidden])'));
            const first = focusables[0], last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    /* ---------- Validación de formularios (complementa la validación PHP) ---------- */
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            let primero = null;
            form.querySelectorAll('input, select, textarea').forEach((el) => {
                if (el.type === 'hidden' || el.closest('.hp') || el.disabled) return;
                const valido = el.checkValidity();
                el.setAttribute('aria-invalid', valido ? 'false' : 'true');
                if (!valido && !primero) primero = el;
            });
            const booking = form.hasAttribute('data-booking');
            if (booking) {
                const s = form.querySelector('[name="servicio_id"]');
                const p = form.querySelector('[name="paquete_id"]');
                if (s && p && !s.value && !p.value) {
                    s.setAttribute('aria-invalid', 'true');
                    if (!primero) primero = s;
                    mensajeCampo(s, 'Elegí un servicio o un paquete.');
                }
                const slots = form.querySelector('[data-slots]');
                if (slots && !slots.hidden && !form.querySelector('[name="hora"]:checked')) {
                    if (!primero) primero = slots.querySelector('input');
                    const msg = form.querySelector('[data-fecha-msg]');
                    if (msg) { msg.textContent = 'Elegí uno de los horarios disponibles.'; msg.classList.add('is-error'); }
                }
            }
            if (primero) {
                e.preventDefault();
                primero.focus();
                if (primero.reportValidity && primero.type !== 'radio') primero.reportValidity();
            } else {
                const btn = form.querySelector('[type="submit"]');
                if (btn) { btn.disabled = true; btn.style.opacity = '.7'; }
            }
        });
        form.addEventListener('input', (e) => {
            if (e.target.getAttribute('aria-invalid') === 'true' && e.target.checkValidity()) {
                e.target.setAttribute('aria-invalid', 'false');
            }
        });
    });

    function mensajeCampo(el, texto) {
        const field = el.closest('.field');
        if (!field || field.querySelector('.field__error')) return;
        const p = document.createElement('p');
        p.className = 'field__error';
        p.textContent = texto;
        field.appendChild(p);
        el.addEventListener('change', () => p.remove(), { once: true });
    }

    /* ---------- Reservas: horarios disponibles según la fecha ---------- */
    const booking = document.querySelector('form[data-booking]');
    if (booking) {
        const api = booking.dataset.api;
        const fecha = booking.querySelector('[data-fecha]');
        const msg = booking.querySelector('[data-fecha-msg]');
        const horaWrap = booking.querySelector('[data-hora-wrap]');
        const horaInput = booking.querySelector('[data-hora]');
        const slots = booking.querySelector('[data-slots]');
        const horaInicial = horaInput ? horaInput.value : '';

        const modoLibre = () => {
            slots.hidden = true;
            slots.innerHTML = '';
            horaWrap.hidden = false;
            horaInput.disabled = false;
        };

        const cargar = async () => {
            msg.classList.remove('is-error');
            if (!fecha.value) { msg.textContent = ''; modoLibre(); return; }
            msg.textContent = 'Consultando disponibilidad…';
            try {
                const res = await fetch(api + '?fecha=' + encodeURIComponent(fecha.value), { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (data.modo === 'slots') {
                    horaWrap.hidden = true;
                    horaInput.disabled = true;
                    slots.innerHTML = '';
                    data.horarios.forEach((h) => {
                        const label = document.createElement('label');
                        label.className = 'slot';
                        const input = document.createElement('input');
                        input.type = 'radio';
                        input.name = 'hora';
                        input.value = h;
                        input.required = true;
                        if (h === horaInicial) input.checked = true;
                        const span = document.createElement('span');
                        span.textContent = h + ' hs';
                        label.append(input, span);
                        slots.appendChild(label);
                    });
                    slots.hidden = false;
                    msg.textContent = 'Elegí uno de los horarios disponibles:';
                } else if (data.modo === 'libre') {
                    modoLibre();
                    msg.textContent = data.mensaje || '';
                } else {
                    modoLibre();
                    msg.textContent = data.mensaje || 'No hay disponibilidad para esa fecha.';
                    msg.classList.add('is-error');
                }
            } catch (err) {
                modoLibre();
                msg.textContent = '';
            }
        };

        fecha.addEventListener('change', cargar);
        if (fecha.value) cargar();
    }
})();
