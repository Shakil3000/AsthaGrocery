<?php
/**
 * Astha Grocery - Shopping Cart Page (GET view, POST add/update/remove/clear)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/components.php';

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'add');
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    if ($action === 'add' && $productId > 0) {
        $res = cart_add($productId, $quantity);
        flash_set($res['ok'] ? 'success' : 'error', $res['message']);
    } elseif ($action === 'update' && $productId > 0) {
        $res = cart_update($productId, $quantity);
        flash_set($res['ok'] ? 'success' : 'warning', $res['message']);
    } elseif ($action === 'remove' && $productId > 0) {
        $res = cart_remove($productId);
        flash_set('info', $res['message']);
    } elseif ($action === 'clear') {
        cart_clear();
        flash_set('info', 'Your cart has been cleared.');
    }

    redirect('cart.php');
}

$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';

$cart = cart_summary();
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h1>Your Shopping Cart</h1>
            <a href="<?= e(url('products.php')) ?>" class="section-link">&larr; Continue shopping</a>
        </div>

        <?php if (empty($cart['items'])): ?>
            <div class="empty-state">
                <h3>Your cart is empty</h3>
                <p>Explore fresh fruits, vegetables, dairy, and pantry staples to start your order.</p>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Browse Groceries</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items-panel">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="cart-item">
                            <img src="<?= e(theme_product_image($item)) ?>" alt="<?= e($item['name']) ?>" class="cart-item-img">
                            <div class="cart-item-info">
                                <h3><a href="<?= e(url('product.php?slug=' . urlencode($item['slug']))) ?>"><?= e($item['name']) ?></a></h3>
                                <p class="muted"><?= e($item['unit']) ?> &middot; <?= e(format_bdt($item['unit_price'])) ?> each</p>
                                <div class="cart-item-controls">
                                    <form action="<?= e(url('cart.php')) ?>" method="post" class="qty-update-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                        <label class="sr-only" for="qty-<?= (int)$item['product_id'] ?>">Quantity</label>
                                        <input id="qty-<?= (int)$item['product_id'] ?>" type="number" name="quantity" min="1" max="<?= max(1, (int)$item['stock_qty']) ?>" value="<?= (int)$item['quantity'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline">Update</button>
                                    </form>
                                    <form action="<?= e(url('cart.php')) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Remove</button>
                                    </form>
                                </div>
                            </div>
                            <div class="cart-item-total">
                                <?= e(format_bdt($item['line_total'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <form action="<?= e(url('cart.php')) ?>" method="post" class="clear-cart-row">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-sm btn-outline" data-confirm="Clear all items from your cart?">Clear Cart</button>
                    </form>
                </div>

                <aside class="summary-card">
                    <h2>Order Summary</h2>
                    <div class="summary-row">
                        <span>Subtotal (<?= (int)$cart['count'] ?> items)</span>
                        <strong><?= e(format_bdt($cart['subtotal'])) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Fee</span>
                        <strong><?= $cart['delivery_fee'] == 0.0 ? 'Free' : e(format_bdt($cart['delivery_fee'])) ?></strong>
                    </div>
                    <?php if ($cart['delivery_fee'] > 0): ?>
                        <p class="muted small-note">
                            Add <?= e(format_bdt(FREE_DELIVERY_THRESHOLD - $cart['subtotal'])) ?> more for free delivery.
                        </p>
                    <?php endif; ?>
                    <div class="summary-row summary-total">
                        <span>Total (COD)</span>
                        <strong><?= e(format_bdt($cart['total'])) ?></strong>
                    </div>
                    <a href="<?= e(url('checkout.php')) ?>" class="btn btn-primary btn-block btn-lg">Proceed to Checkout</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
