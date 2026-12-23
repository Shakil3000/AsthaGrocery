<?php
/**
 * Astha Grocery - Dedicated Wishlist Page (localStorage Demo State)
 */

declare(strict_types=1);

$pageTitle = 'Saved Wishlist';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Wishlist</span>
        </nav>

        <div class="section-head">
            <div>
                <h1>Your Saved Wishlist</h1>
                <p class="muted" style="margin:0.2rem 0 0;font-size:0.9rem;">Items you hearted are saved locally in this browser for quick shopping.</p>
            </div>
            <a href="<?= e(url('products.php')) ?>" class="btn btn-primary btn-sm"><?= icon('cart', 15) ?> <span>Continue Shopping</span></a>
        </div>

        <div class="product-grid" id="wishlist-page-grid"></div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('wishlist-page-grid');
    if (!grid) return;
    const render = () => {
        let list = [];
        try { list = JSON.parse(localStorage.getItem('astha_wishlist') || '[]'); } catch (_) {}
        if (!Array.isArray(list) || list.length === 0) {
            grid.innerHTML = '<div class="empty-state" style="grid-column:1/-1;"><h3>Your wishlist is empty</h3><p>Tap the heart icon on any grocery item to save it here.</p><a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Browse Groceries</a></div>';
            return;
        }
        grid.innerHTML = '';
        const safeUrl = (raw, fallback) => {
            if (typeof raw !== 'string' || raw.trim() === '') return fallback;
            const trimmed = raw.trim();
            if (/^https?:\/\//i.test(trimmed) || trimmed.startsWith('/') || trimmed.startsWith('./')) {
                return trimmed;
            }
            return fallback;
        };
        list.forEach((item) => {
            const card = document.createElement('article');
            card.className = 'product-card';
            const prodUrl = safeUrl(item.url, '#');
            card.setAttribute('data-product-card', '');
            if (prodUrl !== '#') card.setAttribute('data-href', prodUrl);

            const mediaWrap = document.createElement('div');
            mediaWrap.className = 'product-media-wrap';

            const thumbLink = document.createElement('a');
            thumbLink.className = 'product-thumb';
            thumbLink.href = safeUrl(item.url, '#');

            const img = document.createElement('img');
            img.src = safeUrl(item.image, '<?= e(asset('images/placeholder.svg')) ?>');
            img.alt = typeof item.name === 'string' ? item.name : 'Saved product';
            img.loading = 'lazy';
            thumbLink.appendChild(img);
            mediaWrap.appendChild(thumbLink);

            const body = document.createElement('div');
            body.className = 'product-body';

            const title = document.createElement('h3');
            title.className = 'product-title';
            const titleLink = document.createElement('a');
            titleLink.href = safeUrl(item.url, '#');
            titleLink.textContent = typeof item.name === 'string' ? item.name : 'Item';
            title.appendChild(titleLink);

            const unit = document.createElement('span');
            unit.className = 'product-unit';
            unit.textContent = typeof item.unit === 'string' ? item.unit : '';

            const priceRow = document.createElement('div');
            priceRow.className = 'product-price-row';
            const priceEl = document.createElement('span');
            priceEl.className = 'price-current';
            priceEl.textContent = '৳' + Number(item.price || 0).toFixed(2);
            priceRow.appendChild(priceEl);

            const actions = document.createElement('div');
            actions.style.display = 'flex';
            actions.style.gap = '0.45rem';
            actions.style.marginTop = 'auto';

            const cartForm = document.createElement('form');
            cartForm.method = 'post';
            cartForm.action = '<?= e(url('cart.php')) ?>';
            cartForm.setAttribute('data-ajax-cart', '');
            cartForm.style.flex = '1';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?= e(csrf_token()) ?>';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'add';

            const pidInput = document.createElement('input');
            pidInput.type = 'hidden';
            pidInput.name = 'product_id';
            pidInput.value = String(Number(item.id || 0));

            const qtyInput = document.createElement('input');
            qtyInput.type = 'hidden';
            qtyInput.name = 'quantity';
            qtyInput.value = '1';

            const addBtn = document.createElement('button');
            addBtn.type = 'submit';
            addBtn.className = 'btn btn-primary btn-sm btn-block';
            addBtn.textContent = 'Add to Cart';

            cartForm.append(csrfInput, actionInput, pidInput, qtyInput, addBtn);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-danger-outline btn-sm';
            removeBtn.setAttribute('data-rm', String(Number(item.id || 0)));
            removeBtn.textContent = 'Remove';

            actions.append(cartForm, removeBtn);
            body.append(title, unit, priceRow, actions);
            card.append(mediaWrap, body);
            grid.appendChild(card);
        });
    };
    grid.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-rm]');
        if (!rm) return;
        const id = Number(rm.getAttribute('data-rm'));
        try {
            const list = JSON.parse(localStorage.getItem('astha_wishlist') || '[]').filter(x => Number(x.id) !== id);
            localStorage.setItem('astha_wishlist', JSON.stringify(list));
            const b = document.getElementById('wishlist-badge');
            if (b) b.textContent = String(list.length);
        } catch (_) {}
        render();
    });
    render();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
