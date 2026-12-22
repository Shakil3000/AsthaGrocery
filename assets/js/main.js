/**
 * Astha Grocery - Storefront Progressive Enhancement JS (Zero Dependencies)
 */
(function () {
    'use strict';

    const meta = (name) => {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') || '' : '';
    };

    const baseUrl = meta('base-url').replace(/\/+$/, '/');
    const csrfToken = meta('csrf-token');

    // Mobile navigation toggle
    const navToggle = document.getElementById('nav-toggle');
    const mainNav = document.getElementById('main-nav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            mainNav.classList.toggle('open', !expanded);
        });
    }

    // Dismissible flash alerts
    document.addEventListener('click', (event) => {
        const closeBtn = event.target.closest('.alert-close');
        if (closeBtn) {
            const alert = closeBtn.closest('.alert');
            if (alert) alert.remove();
        }
    });

    // Confirmation prompts on destructive buttons
    document.addEventListener('click', (event) => {
        const target = event.target.closest('[data-confirm]');
        if (target && !window.confirm(target.getAttribute('data-confirm') || 'Are you sure?')) {
            event.preventDefault();
        }
    });

    // Accessible toast feedback helper
    function showToast(message, isError = false) {
        const region = document.getElementById('toast-region');
        if (!region) return;
        const el = document.createElement('div');
        el.className = 'toast' + (isError ? ' toast-error' : '');
        el.textContent = message;
        region.appendChild(el);
        window.setTimeout(() => el.remove(), 3200);
    }

    // AJAX Add-to-Cart enhancement (falls back to normal POST if JS fails)
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-ajax-cart]');
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;

        try {
            const formData = new FormData(form);
            if (!formData.has('csrf_token') && csrfToken) {
                formData.set('csrf_token', csrfToken);
            }
            const res = await fetch(`${baseUrl}api/cart.php`, {
                method: 'POST',
                headers: { 'X-CSRF-Token': csrfToken },
                body: formData,
            });
            const data = await res.json();

            if (data.ok) {
                const badge = document.getElementById('cart-badge');
                if (badge && typeof data.count === 'number') {
                    badge.textContent = String(data.count);
                }
                showToast(data.message || 'Added to cart.');
            } else {
                showToast(data.message || 'Could not update cart.', true);
            }
        } catch (err) {
            showToast('Network error. Please try again.', true);
        } finally {
            if (button) button.disabled = false;
        }
    });

    // Debounced live product search dropdown
    const searchInput = document.querySelector('[data-live-search]');
    const dropdown = document.getElementById('search-dropdown');
    let searchTimer = null;

    if (searchInput && dropdown) {
        searchInput.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            const q = searchInput.value.trim();
            if (q.length < 2) {
                dropdown.hidden = true;
                dropdown.innerHTML = '';
                return;
            }

            searchTimer = window.setTimeout(async () => {
                try {
                    const res = await fetch(`${baseUrl}api/search.php?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    if (!data.ok || !Array.isArray(data.items) || data.items.length === 0) {
                        dropdown.hidden = true;
                        dropdown.innerHTML = '';
                        return;
                    }
                    dropdown.innerHTML = '';
                    data.items.forEach((item) => {
                        const a = document.createElement('a');
                        a.href = item.url;
                        const img = document.createElement('img');
                        img.src = item.image_url;
                        img.alt = '';
                        const name = document.createElement('span');
                        name.textContent = `${item.name} (${item.unit})`;
                        const price = document.createElement('span');
                        price.className = 'sd-price';
                        price.textContent = item.formatted_price;
                        a.append(img, name, price);
                        dropdown.appendChild(a);
                    });
                    dropdown.hidden = false;
                } catch (err) {
                    dropdown.hidden = true;
                }
            }, 220);
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('.header-search')) {
                dropdown.hidden = true;
            }
        });
    }
})();
