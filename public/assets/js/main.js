/* Vormlab – scripts */
(() => {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const euro = (n) => '€' + n.toFixed(2).replace('.', ',');

    /* ---------- Achtergrond + header bij scrollen ---------- */
    const root = document.documentElement;
    const header = $('.site-header');
    let ticking = false;

    function onScroll() {
        const max = Math.max(1, root.scrollHeight - window.innerHeight);
        const progress = Math.min(1, Math.max(0, window.scrollY / max));
        if (!reducedMotion) root.style.setProperty('--p', progress.toFixed(4));
        header?.classList.toggle('is-scrolled', window.scrollY > 20);
        ticking = false;
    }
    window.addEventListener('scroll', () => {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
    }, { passive: true });
    window.addEventListener('resize', onScroll);
    onScroll();

    /* ---------- Mobiel menu ---------- */
    const nav = $('.nav');
    const navToggle = $('.nav__toggle');
    if (nav && navToggle) {
        const setOpen = (open) => {
            nav.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', String(open));
            navToggle.setAttribute('aria-label', open ? 'Menu sluiten' : 'Menu openen');
        };
        navToggle.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
        document.addEventListener('click', (e) => { if (!nav.contains(e.target)) setOpen(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    }

    /* ---------- Meldingen (toasts) ---------- */
    const toastBox = $('[data-toasts]');
    function hideToast(toast) {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 300);
    }
    function showToast(type, message) {
        if (!toastBox) return;
        const toast = document.createElement('div');
        toast.className = `toast toast--${type}`;
        toast.setAttribute('role', 'status');
        toast.textContent = message;
        toastBox.appendChild(toast);
        setTimeout(() => hideToast(toast), 5000);
    }
    $$('.toast').forEach((t) => setTimeout(() => hideToast(t), 5000));

    /* ---------- Elementen laten verschijnen bij scrollen ---------- */
    const reveals = $$('.reveal');
    if ('IntersectionObserver' in window && !reducedMotion) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const siblings = [...entry.target.parentElement.children].filter((el) => el.classList.contains('reveal'));
                entry.target.style.transitionDelay = `${Math.min(siblings.indexOf(entry.target), 4) * 80}ms`;
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach((el) => io.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------- Prijzen incl./excl. btw ---------- */
    const vatToggle = $('#vat-toggle');
    vatToggle?.addEventListener('change', () => {
        $$('[data-incl]').forEach((el) => {
            el.textContent = vatToggle.checked ? el.dataset.excl : el.dataset.incl;
        });
    });

    /* ---------- Bevestiging vragen (bijv. winkelwagen leegmaken) ---------- */
    $$('[data-confirm]').forEach((btn) => btn.addEventListener('click', (e) => {
        if (!window.confirm(btn.dataset.confirm)) e.preventDefault();
    }));

    /* ---------- Aantal-knoppen (− 1 +) ---------- */
    $$('[data-stepper]').forEach((stepper) => {
        const input = $('input', stepper);
        const buttons = $$('[data-step]', stepper);
        const update = () => {
            const v = Number(input.value), min = Number(input.min || 0), max = Number(input.max || 99);
            buttons[0].disabled = v <= Math.max(min, input.closest('[data-autosubmit]') ? 0 : 1);
            buttons[1].disabled = v >= max;
        };
        buttons.forEach((btn) => btn.addEventListener('click', () => {
            const min = Number(input.min || 0), max = Number(input.max || 99);
            input.value = Math.min(max, Math.max(min, (Number(input.value) || 0) + Number(btn.dataset.step)));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            update();
        }));
        input.addEventListener('input', update);
        update();
    });

    /* ---------- Winkelwagen: aantal wijzigen = automatisch opslaan ---------- */
    $$('form[data-autosubmit]').forEach((form) => {
        let timer;
        form.addEventListener('change', () => {
            clearTimeout(timer);
            timer = setTimeout(() => form.requestSubmit(), 450);
        });
    });

    /* ---------- In winkelwagen zonder de pagina te verlaten ---------- */
    function setCartCount(count) {
        $$('[data-cart-count]').forEach((badge) => {
            badge.textContent = count;
            badge.hidden = count === 0;
            badge.classList.remove('is-bumped');
            void badge.offsetWidth; // animatie opnieuw starten
            badge.classList.add('is-bumped');
        });
        $$('[data-cart-link]').forEach((link) => link.setAttribute('aria-label', `Winkelwagen, ${count} ${count === 1 ? 'product' : 'producten'}`));
    }

    $$('form[data-cart-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const button = $('button[type="submit"]', form);
            button.disabled = true;
            try {
                // getAttribute: form.action zou het verborgen veld name="action" teruggeven
                const res = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (data.ok) setCartCount(data.count);
                showToast(data.ok ? 'success' : 'error', data.message);
            } catch {
                form.submit(); // geen verbinding met JS-route: gewoon het formulier versturen
            } finally {
                button.disabled = false;
            }
        });
    });

    /* ---------- Webshop: zoeken, filteren, sorteren ---------- */
    const shop = $('#shop');
    if (shop) {
        const grid = $('#product-grid');
        const cards = $$('.product-card', grid);
        const search = $('#f-search');
        const min = $('#f-min');
        const max = $('#f-max');
        const sort = $('#f-sort');
        const count = $('#shop-count');
        const empty = $('#shop-empty');
        const filters = $('#filters');
        const backdrop = $('.backdrop', shop);
        const catBoxes = $$('input[name="categorie"]', shop);
        const matBoxes = $$('input[name="materiaal"]', shop);

        const params = new URLSearchParams(location.search);
        const urlCats = (params.get('categorie') || '').split(',').filter(Boolean);
        catBoxes.forEach((b) => { b.checked = urlCats.includes(b.value); });
        if (params.get('q')) search.value = params.get('q');

        function apply() {
            const q = search.value.trim().toLowerCase();
            const cats = catBoxes.filter((b) => b.checked).map((b) => b.value);
            const mats = matBoxes.filter((b) => b.checked).map((b) => b.value);
            const lo = min.value === '' ? -Infinity : Number(min.value);
            const hi = max.value === '' ? Infinity : Number(max.value);

            let visible = 0;
            cards.forEach((card) => {
                const price = Number(card.dataset.price);
                const show =
                    (!q || card.dataset.name.includes(q)) &&
                    (!cats.length || cats.includes(card.dataset.category)) &&
                    (!mats.length || mats.includes(card.dataset.material)) &&
                    price >= lo && price <= hi;
                card.hidden = !show;
                if (show) { visible++; card.classList.add('is-visible'); }
            });

            const sorters = {
                'popular': (a, b) => a.dataset.popular - b.dataset.popular,
                'price-asc': (a, b) => a.dataset.price - b.dataset.price,
                'price-desc': (a, b) => b.dataset.price - a.dataset.price,
                'name': (a, b) => a.querySelector('.product-card__title').textContent.localeCompare(b.querySelector('.product-card__title').textContent, 'nl'),
            };
            cards.sort(sorters[sort.value]).forEach((card) => grid.appendChild(card));

            count.textContent = visible === 1 ? '1 product' : `${visible} producten`;
            empty.hidden = visible > 0;

            const next = new URLSearchParams();
            if (cats.length) next.set('categorie', cats.join(','));
            if (q) next.set('q', q);
            history.replaceState(null, '', next.toString() ? `?${next}` : location.pathname);
        }

        [search, min, max].forEach((el) => el.addEventListener('input', apply));
        [sort, ...catBoxes, ...matBoxes].forEach((el) => el.addEventListener('change', apply));

        $('#filters-reset').addEventListener('click', () => {
            search.value = ''; min.value = ''; max.value = ''; sort.value = 'popular';
            [...catBoxes, ...matBoxes].forEach((b) => { b.checked = false; });
            apply();
        });

        const setFilters = (open) => {
            filters.classList.toggle('is-open', open);
            backdrop.classList.toggle('is-open', open);
            document.body.style.overflow = open ? 'hidden' : '';
        };
        $('#filters-open').addEventListener('click', () => setFilters(true));
        $$('[data-filters-close]', shop).forEach((el) => el.addEventListener('click', () => setFilters(false)));

        apply();
    }

    /* ---------- Productdetail: kleuren wisselen ---------- */
    const product = $('[data-product]');
    if (product) {
        const variants = $$('[data-variant]', product);
        const thumbs = $$('.gallery__thumb', product);
        const radios = $$('input[name="kleur"]', product);
        const colorName = $('[data-color-name]', product);

        const select = (color) => {
            // SVG-elementen hebben geen .hidden-property, dus het attribuut zelf wisselen
            variants.forEach((v) => v.toggleAttribute('hidden', v.dataset.variant !== color));
            thumbs.forEach((t) => t.classList.toggle('is-active', t.dataset.color === color));
            radios.forEach((r) => { r.checked = r.value === color; });
            if (colorName) colorName.textContent = color;
        };
        radios.forEach((r) => r.addEventListener('change', () => select(r.value)));
        thumbs.forEach((t) => t.addEventListener('click', () => select(t.dataset.color)));
    }

    /* ---------- Afrekenen: verzending en betaling ---------- */
    const checkout = $('form[data-checkout]');
    if (checkout) {
        const address = $('[data-address]', checkout);
        const pickupNote = $('[data-pickup]', checkout);
        const pickupOnly = $('[data-pickup-only]', checkout);
        const shippingCost = $('[data-shipping-cost]');
        const totalEl = $('[data-total]');
        const subtotal = Number(checkout.dataset.subtotal);

        const update = () => {
            const chosen = $('input[name="shipping"]:checked', checkout);
            const pickup = chosen?.value === 'afhalen';
            address.hidden = pickup;
            pickupNote.hidden = !pickup;
            $$('[data-required-shipping]', checkout).forEach((input) => { input.required = !pickup; });

            const cash = $('input', pickupOnly);
            pickupOnly.classList.toggle('is-disabled', !pickup);
            cash.disabled = !pickup;
            if (!pickup && cash.checked) $('input[name="payment"][value="ideal"]', checkout).checked = true;

            const cost = Number(chosen?.dataset.cost || 0);
            shippingCost.textContent = cost > 0 ? euro(cost) : 'Gratis';
            totalEl.textContent = euro(subtotal + cost);
        };
        $$('input[name="shipping"]', checkout).forEach((r) => r.addEventListener('change', update));
        update();
    }

    /* ---------- Formulieren: validatie in de browser ---------- */
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    function validateField(input) {
        const field = input.closest('.field');
        if (!field || input.disabled || input.closest('[hidden]')) return true;
        const value = input.value.trim();
        let ok = true;

        if (input.type === 'checkbox') {
            ok = !input.required || input.checked;
        } else if (input.type === 'file') {
            const file = input.files[0];
            if (file) {
                const ext = file.name.split('.').pop().toLowerCase();
                const allowed = (input.dataset.ext || '').split(',');
                const maxMb = Number(input.dataset.maxMb || 0);
                ok = allowed.includes(ext) && (!maxMb || file.size <= maxMb * 1024 * 1024);
            }
        } else if (input.required && !value) {
            ok = false;
        } else if (value) {
            if (input.type === 'email') ok = emailRe.test(value);
            else if (input.minLength > 0 && input.value.length < input.minLength) ok = false;
            else if (input.dataset.pattern && !new RegExp(input.dataset.pattern).test(value)) ok = false;
            else if (input.dataset.match) ok = input.value === input.form.elements[input.dataset.match].value;
            else if (input.type === 'number') {
                const n = Number(value);
                ok = Number.isInteger(n) && (input.min === '' || n >= Number(input.min)) && (input.max === '' || n <= Number(input.max));
            }
        }

        field.classList.toggle('has-error', !ok);
        input.setAttribute('aria-invalid', String(!ok));
        const error = field.querySelector('.field__error');
        if (error) {
            if (!error.id) error.id = `err-${input.name || Math.random().toString(36).slice(2)}`;
            if (!ok) input.setAttribute('aria-describedby', error.id);
            else input.removeAttribute('aria-describedby');
        }
        return ok;
    }

    $$('form[data-validate]').forEach((form) => {
        const inputs = $$('.field input, .field textarea, .field select', form);
        const alertBox = $('[data-form-alert]', form);
        const isDemo = form.hasAttribute('data-demo');
        const success = isDemo ? form.parentElement.querySelector('[data-form-success]') : null;

        inputs.forEach((input) => {
            input.addEventListener('blur', () => { if (input.value && input.type !== 'checkbox') validateField(input); });
            input.addEventListener('input', () => {
                if (input.closest('.field')?.classList.contains('has-error')) validateField(input);
            });
            input.addEventListener('change', () => {
                if (input.type === 'checkbox') validateField(input);
            });
        });

        // Bestandsupload: naam tonen en slepen ondersteunen
        $$('.file', form).forEach((zone) => {
            const input = $('input[type="file"]', zone);
            const text = $('[data-file-text]', zone);
            const original = text.innerHTML;
            input.addEventListener('change', () => {
                const file = input.files[0];
                if (file) {
                    text.textContent = `${file.name} (${(file.size / 1024 / 1024).toFixed(1)} MB)`;
                } else {
                    text.innerHTML = original;
                }
                validateField(input);
            });
            ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.add('is-dragover')));
            ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('is-dragover')));
        });

        form.addEventListener('submit', (e) => {
            const results = inputs.map(validateField);
            const firstInvalid = inputs[results.indexOf(false)];

            if (firstInvalid) {
                e.preventDefault();
                alertBox?.classList.add('is-visible');
                firstInvalid.focus();
                return;
            }
            alertBox?.classList.remove('is-visible');

            // Echte formulieren (afrekenen, inloggen …) gaan gewoon naar de server
            if (!isDemo) {
                const button = $('button[type="submit"]', form);
                if (button) setTimeout(() => { button.disabled = true; }, 0); // niet twee keer versturen
                return;
            }

            e.preventDefault();
            const honeypot = form.querySelector('input[name="website"]');
            if (honeypot && honeypot.value) return;
        });
    });
})();
