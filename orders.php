<?php
/**
 * Astha Grocery - Customer Order History Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_login('orders.php');

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC');
$stmt->execute(['uid' => (int)$user['id']]);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $iStmt = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $row) {
        $itemsByOrder[(int)$row['order_id']][] = $row;
    }
}

$statusLabels = order_statuses();
$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h1>My Orders</h1>
            <a href="<?= e(url('products.php')) ?>" class="section-link">Shop again &rarr;</a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <h3>You have no orders yet</h3>
                <p>Once you place an order, you can track its status right here.</p>
                <a href="<?= e(url('products.php')) ?>" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-stack">
                <?php foreach ($orders as $order): ?>
                    <article class="card order-card">
                        <div class="order-card-head">
                            <div>
                                <strong><?= e($order['order_number']) ?></strong>
                                <span class="muted"> &middot; <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></span>
                            </div>
                            <span class="status-pill status-<?= e($order['status']) ?>">
                                <?= e($statusLabels[$order['status']] ?? ucfirst($order['status'])) ?>
                            </span>
                        </div>

                        <ul class="order-items-list">
                            <?php foreach ($itemsByOrder[(int)$order['id']] ?? [] as $li): ?>
                                <li>
                                    <span><?= e($li['product_name']) ?> &times; <?= (int)$li['quantity'] ?></span>
                                    <span><?= e(format_bdt((float)$li['line_total'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="order-card-foot">
                            <span class="muted">Address: <?= e($order['delivery_address']) ?></span>
                            <strong>Total (COD): <?= e(format_bdt((float)$order['total_amount'])) ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
