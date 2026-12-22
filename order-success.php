<?php
/**
 * Astha Grocery - Order Confirmation Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_login('orders.php');
$orderNumber = trim((string)($_GET['order'] ?? ''));

$stmt = db()->prepare(
    'SELECT * FROM orders WHERE order_number = :num AND user_id = :uid LIMIT 1'
);
$stmt->execute(['num' => $orderNumber, 'uid' => (int)$user['id']]);
$order = $stmt->fetch();

if (!$order) {
    flash_set('warning', 'Order not found.');
    redirect('orders.php');
}

$pageTitle = 'Order Confirmed';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card empty-state success-card">
            <div class="success-icon" aria-hidden="true">&#10003;</div>
            <h1>Thank you! Your order is confirmed.</h1>
            <p>Order Number: <strong><?= e($order['order_number']) ?></strong></p>
            <p>Total Payable (Cash on Delivery): <strong><?= e(format_bdt((float)$order['total_amount'])) ?></strong></p>
            <p class="muted">Delivering to: <?= e($order['delivery_address']) ?></p>
            <div class="hero-actions" style="justify-content:center;">
                <a href="<?= e(url('orders.php')) ?>" class="btn btn-primary">View My Orders</a>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-outline">Continue Shopping</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
