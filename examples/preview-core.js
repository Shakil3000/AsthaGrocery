/**
 * Astha Grocery — Shared Static Preview Core (Works on http:// AND file:///)
 * Provides catalog data, localStorage cart/wishlist/location, shared header & footer.
 */
(function () {
    'use strict';

    const THEME = '../assets/images/theme/';
    const PLACEHOLDER = '../assets/images/placeholder.svg';

    const imgFor = (slug, cat) => {
        const direct = {
            'rajshahi-himsagar-mango': THEME + 'product-mango.jpg',
            'sagor-banana': THEME + 'product-banana.jpg',
            'fresh-liquid-milk': THEME + 'product-milk.jpg',
            'brown-farm-eggs': THEME + 'product-eggs.jpg',
            'fresh-potato-deshi': THEME + 'product-potato.jpg',
            'red-onion-deshi': THEME + 'art-onion.svg',
            'miniket-rice-premium': THEME + 'art-rice.svg',
            'soybean-cooking-oil': THEME + 'art-oil.svg',
            'broiler-chicken-dressed': THEME + 'art-chicken.svg',
            'black-leaf-tea': THEME + 'art-tea.svg',
        };
        if (direct[slug]) return direct[slug];
        const p = !cat ? products.find(x => x.slug === slug) : null;
        const c = cat || (p ? p.cat : '');
        return c ? (THEME + 'art-' + c + '.svg') : PLACEHOLDER;
    };

    const categories = [
        { slug: 'fresh-fruits', name: 'Fresh Fruits', short: 'Fruits', bg: '#ECF7EE', emoji: '🍎' },
        { slug: 'vegetables', name: 'Vegetables', short: 'Vegetables', bg: '#F1F8E9', emoji: '🥦' },
        { slug: 'dairy-eggs', name: 'Dairy & Eggs', short: 'Dairy', bg: '#EEF6FC', emoji: '🥛' },
        { slug: 'rice-dal-oil', name: 'Rice, Dal & Oil', short: 'Staples', bg: '#FEF7EC', emoji: '🌾' },
        { slug: 'spices-pantry', name: 'Spices & Pantry', short: 'Pantry', bg: '#FFF3E8', emoji: '🫙' },
        { slug: 'snacks-drinks', name: 'Snacks & Drinks', short: 'Snacks', bg: '#F3F0FA', emoji: '🍵' },
        { slug: 'household-care', name: 'Household Care', short: 'Household', bg: '#EDF7FB', emoji: '🧴' },
        { slug: 'meat-fish', name: 'Meat & Fish', short: 'Meat & Fish', bg: '#FDF0F2', emoji: '🐟' },
    ];

    const products = [
        { id:1, slug:'rajshahi-himsagar-mango', cat:'fresh-fruits', name:'Rajshahi Himsagar Mango', unit:'1 kg', price:180, discount:155, stock:45, deal:1, best:1, r:4.8, c:320 },
        { id:2, slug:'sagor-banana', cat:'fresh-fruits', name:'Sagor Banana', unit:'12 pcs', price:120, discount:105, stock:30, deal:0, best:1, r:4.7, c:180 },
        { id:3, slug:'green-apple', cat:'fresh-fruits', name:'Green Apple', unit:'1 kg', price:340, discount:null, stock:20, deal:0, best:0, r:4.8, c:95 },
        { id:4, slug:'fresh-potato-deshi', cat:'vegetables', name:'Fresh Potato (Deshi)', unit:'1 kg', price:65, discount:55, stock:100, deal:1, best:1, r:4.6, c:190 },
        { id:5, slug:'red-onion-deshi', cat:'vegetables', name:'Red Onion (Deshi)', unit:'1 kg', price:110, discount:95, stock:80, deal:1, best:1, r:4.8, c:220 },
        { id:6, slug:'ripe-tomato', cat:'vegetables', name:'Ripe Tomato', unit:'500 g', price:45, discount:null, stock:60, deal:0, best:0, r:4.5, c:82 },
        { id:7, slug:'fresh-liquid-milk', cat:'dairy-eggs', name:'Fresh Liquid Milk', unit:'1 L', price:95, discount:88, stock:40, deal:1, best:1, r:4.9, c:280 },
        { id:8, slug:'brown-farm-eggs', cat:'dairy-eggs', name:'Brown Farm Eggs', unit:'12 pcs', price:165, discount:152, stock:50, deal:0, best:1, r:4.8, c:145 },
        { id:9, slug:'sweet-curd-mishti-doi', cat:'dairy-eggs', name:'Sweet Curd (Mishti Doi)', unit:'500 g', price:150, discount:null, stock:18, deal:0, best:0, r:4.9, c:160 },
        { id:10, slug:'miniket-rice-premium', cat:'rice-dal-oil', name:'Miniket Rice Premium', unit:'5 kg', price:390, discount:365, stock:35, deal:1, best:1, r:4.8, c:310 },
        { id:11, slug:'mosur-dal-deshi', cat:'rice-dal-oil', name:'Mosur Dal (Deshi)', unit:'1 kg', price:145, discount:null, stock:55, deal:0, best:1, r:4.7, c:110 },
        { id:12, slug:'soybean-cooking-oil', cat:'rice-dal-oil', name:'Soybean Cooking Oil', unit:'2 L', price:360, discount:345, stock:28, deal:0, best:1, r:4.6, c:175 },
        { id:13, slug:'turmeric-powder-pure', cat:'spices-pantry', name:'Turmeric Powder (Pure)', unit:'200 g', price:95, discount:null, stock:60, deal:0, best:0, r:4.7, c:64 },
        { id:14, slug:'refined-white-sugar', cat:'spices-pantry', name:'Refined White Sugar', unit:'1 kg', price:140, discount:130, stock:70, deal:0, best:0, r:4.5, c:92 },
        { id:15, slug:'black-leaf-tea', cat:'snacks-drinks', name:'Black Leaf Tea', unit:'400 g', price:230, discount:210, stock:42, deal:1, best:0, r:4.8, c:138 },
        { id:16, slug:'butter-toast-biscuits', cat:'snacks-drinks', name:'Butter Toast Biscuits', unit:'300 g', price:85, discount:null, stock:4, deal:0, best:0, r:4.6, c:58 },
        { id:17, slug:'liquid-dishwash-gel', cat:'household-care', name:'Liquid Dishwash Gel', unit:'500 ml', price:135, discount:120, stock:32, deal:0, best:0, r:4.7, c:84 },
        { id:18, slug:'laundry-detergent', cat:'household-care', name:'Laundry Detergent', unit:'1 kg', price:190, discount:null, stock:3, deal:0, best:0, r:4.5, c:49 },
        { id:19, slug:'broiler-chicken-dressed', cat:'meat-fish', name:'Broiler Chicken (Dressed)', unit:'1 kg', price:210, discount:195, stock:15, deal:1, best:1, r:4.8, c:205 },
        { id:20, slug:'fresh-rui-fish', cat:'meat-fish', name:'Fresh Rui Fish', unit:'1 kg', price:380, discount:null, stock:0, deal:0, best:0, r:4.7, c:70 },
    ];

    const eff = (p) => (p.discount && p.discount < p.price) ? p.discount : p.price;
    const fmt = (n) => '৳' + Number(n).toFixed(2);

    const readJSON = (k, fallback) => { try { return JSON.parse(localStorage.getItem(k) || '') ?? fallback; } catch (_) { return fallback; } };
    const writeJSON = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch (_) {} };

    const getCart = () => readJSON('astha_preview_cart', {});
    const saveCart = (c) => { writeJSON('astha_preview_cart', c); syncBadges(); };
    const getWish = () => readJSON('astha_wishlist', []);
    const saveWish = (w) => { writeJSON('astha_wishlist', w); syncBadges(); };

    const toast = (msg) => {
        let region = document.getElementById('toast-region');
        if (!region) {
            region = document.createElement('div');
            region.id = 'toast-region';
            region.className = 'toast-region';
            document.body.appendChild(region);
        }
        const el = document.createElement('div');
        el.className = 'toast';
        el.textContent = msg;
        region.appendChild(el);
        setTimeout(() => el.remove(), 2600);
    };

    const syncBadges = () => {
        const c = getCart();
        const count = Object.values(c).reduce((a, b) => a + Number(b || 0), 0);
        const cb = document.getElementById('pv-cart-badge');
        const wb = document.getElementById('pv-wish-badge');
        if (cb) cb.textContent = String(count);
        if (wb) wb.textContent = String(getWish().length);
    };

    function cardHtml(p, isDeal) {
        const wishIds = new Set(getWish().map(x => Number(x.id)));
        const pct = p.discount ? Math.round(((p.price - p.discount) / p.price) * 100) : 0;
        const badge = p.stock <= 0 ? '<span class="badge badge-oos">Out of stock</span>'
            : (isDeal && pct > 0 ? `<span class="badge badge-sale">-${pct}%</span>`
            : (p.best ? '<span class="badge badge-bestseller">Best Seller</span>'
            : (p.deal ? '<span class="badge badge-sale">Sale</span>'
            : (p.cat === 'fresh-fruits' || p.cat === 'vegetables' ? '<span class="badge badge-organic">Organic</span>' : '<span class="badge badge-fresh">Fresh</span>'))));
        return `<article class="product-card" data-cat="${p.cat}">
            <div class="product-media-wrap">
                <a href="product.html?slug=${p.slug}" class="product-thumb"><img src="${imgFor(p.slug)}" alt="${p.name}" loading="lazy" onerror="this.src='${PLACEHOLDER}'"></a>
                ${badge}
                <button type="button" class="wishlist-btn" data-pv-wish="${p.id}" aria-pressed="${wishIds.has(p.id)}" aria-label="Save ${p.name}">&#9829;</button>
            </div>
            <div class="product-body">
                <h3 class="product-title"><a href="product.html?slug=${p.slug}">${p.name}</a></h3>
                <span class="product-unit">${p.unit}</span>
                <div class="product-rating"><span class="rating-star">&#9733;</span><strong>${p.r.toFixed(1)}</strong><span class="rating-count">(${p.c})</span></div>
                <div class="product-price-row">
                    <span class="price-current ${isDeal ? 'price-deal' : ''}">${fmt(eff(p))}</span>
                    ${pct > 0 ? `<span class="price-old">${fmt(p.price)}</span>` : ''}
                </div>
                <button type="button" class="btn btn-primary btn-block btn-cart-card" data-pv-add="${p.id}" ${p.stock > 0 ? '' : 'disabled'}>${p.stock > 0 ? 'Add to Cart' : 'Out of Stock'}</button>
            </div>
        </article>`;
    }

    function renderChrome(activeKey) {
        const area = (() => { try { return localStorage.getItem('astha_delivery_area') || 'Dhaka, Bangladesh'; } catch (_) { return 'Dhaka, Bangladesh'; } })();
        const headerHost = document.getElementById('pv-header');
        if (headerHost) {
            const linkCls = (k) => (k === activeKey ? 'active' : '');
            headerHost.innerHTML = `
<header class="site-header site-header-ref">
  <div class="container header-top">
    <a href="demo.html" class="brand" aria-label="Astha Grocery home">
      <span class="brand-leaf"><svg class="ag-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 20A7 7 0 0 1 4 13C4 6 12 3 20 3c0 8-3 16-9 17Z"/><path d="M4 20c3-4 6.5-7 11-10"/></svg></span>
      <span class="brand-wordmark"><strong>Astha</strong><small>grocery.com</small></span>
    </a>
    <form class="header-search header-search-ref" action="shop.html" method="get" role="search">
      <span class="search-prefix-icon" aria-hidden="true"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>
      <input type="search" name="q" placeholder="Search for fresh groceries, fruits, staples..." autocomplete="off">
      <button type="submit" aria-label="Search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
    </form>
    <div class="header-actions">
      <a href="wishlist.html" class="header-util ${linkCls('wishlist')==='active'?'active-util':''}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 5.6a5.5 5.5 0 0 0-7.8 0L12 6.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 22l7.7-7.5 1.1-1.1a5.5 5.5 0 0 0 0-7.8Z"/></svg><span>Wishlist</span><span class="util-badge util-badge-heart" id="pv-wish-badge">0</span></a>
      <a href="track-order.html" class="header-util header-util-desktop ${linkCls('track')==='active'?'active-util':''}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 3 7.5v9L12 21l9-4.5v-9L12 3Z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/></svg><span>Track Order</span></a>
      <a href="cart.html" class="header-util ${linkCls('cart')==='active'?'active-util':''}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.5h7.9a2 2 0 0 0 2-1.6L21 7H6"/></svg><span>Cart</span><span class="util-badge util-badge-dark" id="pv-cart-badge">0</span></a>
      <a href="login.html" class="header-util ${linkCls('login')==='active'?'active-util':''}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg><span>Login</span></a>
    </div>
  </div>
  <div class="header-subnav" style="display:block;">
    <div class="container header-subnav-inner" style="flex-direction:row;flex-wrap:wrap;">
      <nav class="subnav-links" style="flex-direction:row;flex-wrap:wrap;">
        <a href="demo.html" class="${linkCls('home')}">Home</a>
        <a href="shop.html" class="${linkCls('shop')}">Shop</a>
        <a href="deals.html" class="${linkCls('deals')}">Deals</a>
        <a href="best-sellers.html" class="${linkCls('best')}">Best Sellers</a>
        <a href="about.html" class="${linkCls('about')}">About Us</a>
        <a href="contact.html" class="${linkCls('contact')}">Contact</a>
        <a href="policies.html" class="${linkCls('policies')}">Policies</a>
      </nav>
      <div class="subnav-right">
        <span class="subnav-deliver">&#128205; ${area.split(',')[0]}</span>
        <a href="contact.html" class="subnav-support">&#127911; Support: +880 1700-000000</a>
      </div>
    </div>
  </div>
</header>`;
        }

        const footerHost = document.getElementById('pv-footer');
        if (footerHost) {
            footerHost.innerHTML = `
<footer class="site-footer">
  <div class="container footer-grid footer-grid-5">
    <div class="footer-brand">
      <a href="demo.html" class="brand"><span class="brand-leaf">&#127807;</span><span class="brand-wordmark"><strong>Astha</strong><small>grocery.com</small></span></a>
      <p>Fresh Food &middot; Better Life. Affordable everyday groceries delivered locally with simple Cash on Delivery.</p>
    </div>
    <div><h4>Quick Links</h4><ul><li><a href="demo.html">Home</a></li><li><a href="shop.html">Shop All</a></li><li><a href="deals.html">Daily Deals</a></li><li><a href="best-sellers.html">Best Sellers</a></li><li><a href="about.html">About Us</a></li><li><a href="contact.html">Contact</a></li></ul></div>
    <div><h4>Categories</h4><ul>${categories.slice(0,6).map(c => `<li><a href="shop.html?category=${c.slug}">${c.name}</a></li>`).join('')}</ul></div>
    <div><h4>Policies &amp; Help</h4><ul><li><a href="policies.html?tab=privacy">Privacy Policy</a></li><li><a href="policies.html?tab=terms">Terms &amp; Conditions</a></li><li><a href="policies.html?tab=returns">Return &amp; Refund</a></li><li><a href="policies.html?tab=delivery">Delivery Policy</a></li><li><a href="track-order.html">Track Order</a></li><li><a href="login.html">My Account</a></li></ul></div>
    <div><h4>Get In Touch</h4><ul class="footer-contact-list"><li>+880 1700-000000</li><li>support@asthagrocery.local</li><li>Dhaka, Bangladesh</li></ul><p class="footer-cod-badge">Cash on Delivery (COD)</p></div>
  </div>
  <div class="footer-bottom"><div class="container footer-bottom-inner"><span>&copy; 2026 Astha Grocery. All rights reserved.</span><div class="footer-legal"><a href="policies.html?tab=privacy">Privacy</a><a href="policies.html?tab=terms">Terms</a><a href="policies.html?tab=returns">Returns</a><a href="policies.html?tab=delivery">Delivery</a><a href="contact.html">Help</a></div></div></div>
</footer>`;
        }
        syncBadges();
    }

    document.addEventListener('click', (e) => {
        const add = e.target.closest('[data-pv-add]');
        if (add) {
            const id = String(add.dataset.pvAdd);
            const p = products.find(x => String(x.id) === id);
            if (!p || p.stock <= 0) return;
            const c = getCart();
            c[id] = Math.min(p.stock, Number(c[id] || 0) + 1);
            saveCart(c);
            toast(`${p.name} added to cart.`);
        }
        const wish = e.target.closest('[data-pv-wish]');
        if (wish) {
            const id = Number(wish.dataset.pvWish);
            const p = products.find(x => x.id === id);
            if (!p) return;
            const list = getWish();
            const idx = list.findIndex(x => Number(x.id) === id);
            if (idx >= 0) {
                list.splice(idx, 1);
                wish.setAttribute('aria-pressed', 'false');
                toast(`Removed ${p.name} from wishlist.`);
            } else {
                list.push({ id: p.id, name: p.name, slug: p.slug, unit: p.unit, price: eff(p), image: imgFor(p.slug), url: `product.html?slug=${p.slug}` });
                wish.setAttribute('aria-pressed', 'true');
                toast(`Saved ${p.name} to wishlist.`);
            }
            saveWish(list);
        }
    });

    function initCountdown(hostId) {
        const host = document.getElementById(hostId);
        if (!host) return;
        const pad = n => String(Math.max(0, n)).padStart(2, '0');
        const tick = () => {
            const now = new Date();
            const bst = new Date(now.getTime() + now.getTimezoneOffset() * 60000 + 6 * 3600000);
            const mid = new Date(bst); mid.setHours(24, 0, 0, 0);
            const d = Math.max(0, Math.floor((mid - bst) / 1000));
            const h = host.querySelector('[data-cd="hrs"]');
            const m = host.querySelector('[data-cd="mins"]');
            const s = host.querySelector('[data-cd="secs"]');
            if (h) h.textContent = pad(Math.floor(d / 3600));
            if (m) m.textContent = pad(Math.floor((d % 3600) / 60));
            if (s) s.textContent = pad(d % 60);
        };
        tick(); setInterval(tick, 1000);
    }

    window.AsthaPreview = {
        categories, products, eff, fmt, imgFor, PLACEHOLDER,
        getCart, saveCart, getWish, saveWish, toast, syncBadges,
        cardHtml, renderChrome, initCountdown,
    };
})();
