/**
 * Astha Grocery — Storefront Progressive Enhancement JS (Zero Dependencies)
 */
(function () {
    'use strict';

    const meta = (name) => {
        const el = document.querySelector(`meta[name="${name}"]`);
        return el ? el.getAttribute('content') || '' : '';
    };
    const baseUrl = meta('base-url').replace(/\/+$/, '/');
    const csrfToken = meta('csrf-token');

    function showToast(message, isError = false) {
        const region = document.getElementById('toast-region');
        if (!region) return;
        const el = document.createElement('div');
        el.className = 'toast' + (isError ? ' toast-error' : '');
        el.textContent = message;
        region.appendChild(el);
        window.setTimeout(() => el.remove(), 3200);
    }

    // Mobile Nav Toggle
    const navToggle = document.getElementById('nav-toggle');
    const mainNav = document.getElementById('main-nav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', () => {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            mainNav.classList.toggle('open', !expanded);
        });
    }

    // All Categories Dropdown
    const allCatsBtn = document.getElementById('all-cats-btn');
    const catsDropdown = document.getElementById('cats-dropdown');
    if (allCatsBtn && catsDropdown) {
        allCatsBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = !catsDropdown.hidden;
            catsDropdown.hidden = isOpen;
            allCatsBtn.setAttribute('aria-expanded', String(!isOpen));
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.all-cats-wrap')) {
                catsDropdown.hidden = true;
                allCatsBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Modals & Drawers
    const openModal = (id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('open');
        if (id === 'wishlist-drawer') renderWishlistDrawer();
    };
    const closeModal = (id) => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('open');
    };

    document.addEventListener('click', (e) => {
        const openBtn = e.target.closest('[data-open-modal]');
        if (openBtn) {
            openModal(openBtn.getAttribute('data-open-modal'));
            return;
        }
        const closeBtn = e.target.closest('[data-close-modal]');
        if (closeBtn) {
            closeModal(closeBtn.getAttribute('data-close-modal'));
            return;
        }
        if (e.target.classList && e.target.classList.contains('overlay-backdrop')) {
            e.target.classList.remove('open');
        }
        const alertClose = e.target.closest('.alert-close');
        if (alertClose) {
            const alert = alertClose.closest('.alert');
            if (alert) alert.remove();
        }
        const confirmBtn = e.target.closest('[data-confirm]');
        if (confirmBtn && !window.confirm(confirmBtn.getAttribute('data-confirm') || 'Are you sure?')) {
            e.preventDefault();
            return;
        }
        // Make entire product card clickable (ignoring buttons, forms, and existing links)
        const card = e.target.closest('[data-product-card][data-href]');
        if (card && !e.target.closest('a, button, form, input, select, textarea, label, [data-wishlist-toggle]')) {
            const href = card.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.overlay-backdrop.open').forEach((m) => m.classList.remove('open'));
            if (catsDropdown && !catsDropdown.hidden) {
                catsDropdown.hidden = true;
                allCatsBtn?.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Delivery Location Picker (localStorage)
    const LOC_KEY = 'astha_delivery_area';
    const locLabel = document.getElementById('selected-location');
    const locHeroLabel = document.getElementById('selected-location-hero');
    const applyLocation = (area) => {
        if (locLabel) locLabel.textContent = area;
        if (locHeroLabel) locHeroLabel.textContent = area.split(',')[0];
        document.querySelectorAll('[data-select-area]').forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-select-area') === area);
        });
    };
    const savedArea = (() => { try { return localStorage.getItem(LOC_KEY); } catch (_) { return null; } })();
    applyLocation(savedArea || 'Dhaka, Bangladesh');

    document.addEventListener('click', (e) => {
        const areaBtn = e.target.closest('[data-select-area]');
        if (!areaBtn) return;
        const area = areaBtn.getAttribute('data-select-area');
        try { localStorage.setItem(LOC_KEY, area); } catch (_) {}
        applyLocation(area);
        closeModal('location-modal');
        showToast(`Delivery area set to ${area}`);
    });

    // Copy promo code or product share link
    document.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('[data-copy-code]');
        if (!copyBtn) return;
        const raw = copyBtn.getAttribute('data-copy-code') || 'WELCOME';
        const isShare = copyBtn.hasAttribute('data-share-link');
        const text = isShare ? window.location.href : raw;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(() => {});
        }
        showToast(isShare ? 'Product link copied to clipboard!' : `Code "${raw}" copied! Promo checkout coming soon — COD active.`);
    });

    // Wishlist (localStorage Demo State)
    const WISH_KEY = 'astha_wishlist';
    const getWishlist = () => {
        try {
            const raw = localStorage.getItem(WISH_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) { return []; }
    };
    const saveWishlist = (list) => {
        try { localStorage.setItem(WISH_KEY, JSON.stringify(list)); } catch (_) {}
        syncWishlistUI();
    };
    const syncWishlistUI = () => {
        const list = getWishlist();
        const ids = new Set(list.map((item) => Number(item.id)));
        const badge = document.getElementById('wishlist-badge');
        if (badge) badge.textContent = String(list.length);

        document.querySelectorAll('[data-wishlist-toggle]').forEach((btn) => {
            try {
                const payload = JSON.parse(btn.getAttribute('data-product') || '{}');
                btn.setAttribute('aria-pressed', ids.has(Number(payload.id)) ? 'true' : 'false');
            } catch (_) {}
        });
    };

    const renderWishlistDrawer = () => {
        const host = document.getElementById('wishlist-body');
        if (!host) return;
        const list = getWishlist();
        if (list.length === 0) {
            host.innerHTML = '<div class="empty-state"><p class="muted" style="margin:0;">No saved items yet. Tap the heart on any product to save it here.</p></div>';
            return;
        }
        host.innerHTML = '';
        list.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'wishlist-row';
            const img = document.createElement('img');
            img.src = item.image || `${baseUrl}assets/images/placeholder.svg`;
            img.alt = item.name || '';
            const info = document.createElement('div');
            const link = document.createElement('a');
            link.href = item.url || '#';
            link.style.fontWeight = '700';
            link.style.fontSize = '0.9rem';
            link.textContent = item.name || 'Item';
            const metaText = document.createElement('div');
            metaText.className = 'muted';
            metaText.style.fontSize = '0.8rem';
            metaText.textContent = `${item.unit || ''} · ৳${Number(item.price || 0).toFixed(2)}`;
            info.append(link, metaText);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-sm btn-danger-outline';
            removeBtn.textContent = 'Remove';
            removeBtn.addEventListener('click', () => {
                saveWishlist(getWishlist().filter((x) => Number(x.id) !== Number(item.id)));
                renderWishlistDrawer();
            });

            row.append(img, info, removeBtn);
            host.appendChild(row);
        });
    };

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-wishlist-toggle]');
        if (!btn) return;
        try {
            const item = JSON.parse(btn.getAttribute('data-product') || '{}');
            if (!item.id) return;
            const list = getWishlist();
            const idx = list.findIndex((x) => Number(x.id) === Number(item.id));
            if (idx >= 0) {
                list.splice(idx, 1);
                saveWishlist(list);
                showToast(`Removed ${item.name} from wishlist.`);
            } else {
                list.push(item);
                saveWishlist(list);
                showToast(`Saved ${item.name} to wishlist.`);
            }
        } catch (_) {}
    });
    syncWishlistUI();

    // BST (Asia/Dhaka) Daily Midnight Countdown Timer
    const countdownHost = document.querySelector('[data-countdown-midnight]');
    if (countdownHost) {
        const hrsEl = countdownHost.querySelector('[data-cd="hrs"]');
        const minEl = countdownHost.querySelector('[data-cd="mins"]');
        const secEl = countdownHost.querySelector('[data-cd="secs"]');
        const pad = (n) => String(Math.max(0, n)).padStart(2, '0');
        const tick = () => {
            const now = new Date();
            const utcMs = now.getTime() + now.getTimezoneOffset() * 60000;
            const bst = new Date(utcMs + 6 * 3600000);
            const midnight = new Date(bst);
            midnight.setHours(24, 0, 0, 0);
            const diff = Math.max(0, Math.floor((midnight.getTime() - bst.getTime()) / 1000));
            if (hrsEl) hrsEl.textContent = pad(Math.floor(diff / 3600));
            if (minEl) minEl.textContent = pad(Math.floor((diff % 3600) / 60));
            if (secEl) secEl.textContent = pad(diff % 60);
        };
        tick();
        window.setInterval(tick, 1000);
    }

    // Instant Client-Side Tab Filtering (Popular & Best Selling Sections)
    document.querySelectorAll('[data-tab-filter]').forEach((group) => {
        const targetId = group.getAttribute('data-tab-filter');
        const container = document.getElementById(targetId);
        if (!container) return;

        group.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-filter-value]');
            if (!btn) return;
            const val = btn.getAttribute('data-filter-value');
            group.querySelectorAll('[data-filter-value]').forEach((b) => b.classList.toggle('active', b === btn));

            container.querySelectorAll('[data-product-card]').forEach((card) => {
                card.hidden = val !== 'all' && card.getAttribute('data-category') !== val;
            });
            if (container.scrollLeft) container.scrollLeft = 0;
        });
    });

    // Best Selling Carousel Arrows
    document.querySelectorAll('[data-carousel-dir]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-carousel-target');
            const track = document.getElementById(targetId);
            if (!track) return;
            const dir = Number(btn.getAttribute('data-carousel-dir') || '1');
            track.scrollBy({ left: dir * Math.max(260, track.clientWidth * 0.7), behavior: 'smooth' });
        });
    });

    // Product Detail Quantity Stepper
    document.querySelectorAll('[data-qty-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        if (!input) return;
        const min = Number(input.min || 1);
        const max = Number(input.max || 99);
        const syncHidden = () => {
            document.querySelectorAll('[data-sync-qty]').forEach((h) => { h.value = input.value; });
        };
        stepper.querySelectorAll('[data-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const delta = Number(btn.getAttribute('data-step'));
                const next = Math.min(max, Math.max(min, Number(input.value || 1) + delta));
                input.value = String(next);
                syncHidden();
            });
        });
        input.addEventListener('change', syncHidden);
    });

    // Accessible ARIA Tabs (Product Detail Page)
    document.querySelectorAll('[role="tablist"]').forEach((tablist) => {
        const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        const activate = (tab) => {
            tabs.forEach((t) => {
                const selected = t === tab;
                t.setAttribute('aria-selected', String(selected));
                const panel = document.getElementById(t.getAttribute('aria-controls'));
                if (panel) panel.hidden = !selected;
            });
        };
        tabs.forEach((tab, idx) => {
            tab.addEventListener('click', () => activate(tab));
            tab.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowRight') activate(tabs[(idx + 1) % tabs.length]);
                if (e.key === 'ArrowLeft') activate(tabs[(idx - 1 + tabs.length) % tabs.length]);
            });
        });
    });

    // AJAX Add-to-Cart Enhancement (with reliable error handling & visual button feedback)
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-ajax-cart]');
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const originalHtml = button ? button.innerHTML : '';
        if (button) button.disabled = true;

        try {
            const formData = new FormData(form);
            if (!formData.has('csrf_token') && csrfToken) {
                formData.set('csrf_token', csrfToken);
            }
            const res = await fetch(`${baseUrl}api/cart.php`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: formData,
            });

            const rawText = await res.text();
            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                data = null;
            }

            if (!data) {
                // Fallback to standard POST submit if server returned non-JSON
                form.removeAttribute('data-ajax-cart');
                form.submit();
                return;
            }

            if (data.ok) {
                const badge = document.getElementById('cart-badge');
                if (badge && typeof data.count === 'number') {
                    badge.textContent = String(data.count);
                    badge.animate?.(
                        [{ transform: 'scale(1)' }, { transform: 'scale(1.3)' }, { transform: 'scale(1)' }],
                        { duration: 260, easing: 'ease-out' }
                    );
                }
                showToast(data.message || 'Added to cart.');
                if (form.hasAttribute('data-buy-now')) {
                    window.location.href = `${baseUrl}checkout.php`;
                    return;
                }
                if (button && !form.hasAttribute('data-no-feedback')) {
                    button.innerHTML = '<span>Added &#10003;</span>';
                    window.setTimeout(() => {
                        button.innerHTML = originalHtml;
                        button.disabled = false;
                    }, 1200);
                    return;
                }
            } else {
                showToast(data.message || 'Could not update cart.', true);
            }
        } catch (err) {
            showToast('Network error. Please try again.', true);
        }

        if (button) button.disabled = false;
    });

    // Mobile Category Sidebar Toggle (< 1024px)
    const sidebarToggle = document.getElementById('hero-sidebar-toggle');
    const sidebarPanel = document.getElementById('hero-sidebar-panel');
    if (sidebarToggle && sidebarPanel) {
        sidebarToggle.addEventListener('click', () => {
            if (window.matchMedia('(min-width: 1024px)').matches) return;
            const expanded = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebarToggle.setAttribute('aria-expanded', String(!expanded));
            sidebarPanel.classList.toggle('open', !expanded);
        });
    }

    // 5-Slide Interactive Hero Slider (autoplay, pause, reduced-motion, swipe, keyboard)
    const heroSlider = document.querySelector('[data-hero-slider]');
    if (heroSlider) {
        const slides = Array.from(heroSlider.querySelectorAll('[data-hero-slide]'));
        const dots = Array.from(heroSlider.querySelectorAll('[data-hero-dot]'));
        const prevBtn = heroSlider.querySelector('[data-hero-prev]');
        const nextBtn = heroSlider.querySelector('[data-hero-next]');
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let current = 0;
        let timer = null;

        const goTo = (index) => {
            if (!slides.length) return;
            current = (index + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const active = i === current;
                slide.classList.toggle('active', active);
                slide.setAttribute('aria-hidden', String(!active));
                slide.querySelectorAll('a, button').forEach((el) => {
                    el.setAttribute('tabindex', active ? '0' : '-1');
                });
            });
            dots.forEach((dot, i) => {
                dot.setAttribute('aria-current', String(i === current));
            });
        };

        const startAuto = () => {
            if (prefersReduced || slides.length < 2) return;
            stopAuto();
            timer = window.setInterval(() => goTo(current + 1), 5000);
        };
        const stopAuto = () => {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                goTo(Number(dot.getAttribute('data-hero-dot') || 0));
                startAuto();
            });
        });
        prevBtn?.addEventListener('click', () => { goTo(current - 1); startAuto(); });
        nextBtn?.addEventListener('click', () => { goTo(current + 1); startAuto(); });

        heroSlider.addEventListener('mouseenter', stopAuto);
        heroSlider.addEventListener('mouseleave', startAuto);
        heroSlider.addEventListener('focusin', stopAuto);
        heroSlider.addEventListener('focusout', startAuto);

        heroSlider.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') { goTo(current - 1); startAuto(); }
            if (e.key === 'ArrowRight') { goTo(current + 1); startAuto(); }
        });

        let touchStartX = null;
        heroSlider.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0] ? e.touches[0].clientX : null;
        }, { passive: true });
        heroSlider.addEventListener('touchend', (e) => {
            if (touchStartX === null || !e.changedTouches[0]) return;
            const dx = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(dx) > 45) {
                goTo(dx < 0 ? current + 1 : current - 1);
                startAuto();
            }
            touchStartX = null;
        }, { passive: true });

        goTo(0);
        startAuto();
    }

    // Debounced Live Product Search Dropdown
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
                } catch (_) {
                    dropdown.hidden = true;
                }
            }, 220);
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.header-search')) dropdown.hidden = true;
        });
    }
})();
