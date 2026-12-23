<?php
/**
 * Astha Grocery - Customer Order History Page (with Self-Service Pending Order Cancellation)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_login('orders.php');

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'cancel' && $orderId > 0) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $chk = $pdo->prepare('SELECT status FROM orders WHERE id = :id AND user_id = :uid FOR UPDATE');
            $chk->execute(['id' => $orderId, 'uid' => (int)$user['id']]);
            $currentStatus = $chk->fetchColumn();

            if ($currentStatus === false) {
                $pdo->rollBack();
                flash_set('error', 'Order not found.');
            } elseif ($currentStatus !== 'pending') {
                $pdo->rollBack();
                flash_set('error', 'Only pending orders can be cancelled online. Please contact support for assistance.');
            } else {
                $upd = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id AND user_id = :uid");
                $upd->execute(['id' => $orderId, 'uid' => (int)$user['id']]);

                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid AND product_id IS NOT NULL');
                $itemsStmt->execute(['oid' => $orderId]);
                $restoreStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
                foreach ($itemsStmt->fetchAll() as $item) {
                    $restoreStmt->execute([
                        'qty' => (int)$item['quantity'],
                        'pid' => (int)$item['product_id'],
                    ]);
                }

                $pdo->commit();
                flash_set('success', 'Your order has been cancelled and reserved stock has been released.');
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Customer order cancel failed: ' . $ex->getMessage());
            flash_set('error', 'Could not cancel this order right now. Please try again.');
        }
    }
    redirect('orders.php');
}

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
            <div style="display:flex;gap:0.65rem;align-items:center;flex-wrap:wrap;">
                <a href="<?= e(url('profile.php')) ?>" class="btn btn-outline btn-sm"><?= icon('user', 15) ?> <span>My Profile</span></a>
                <a href="<?= e(url('products.php')) ?>" class="section-link">Shop again &rarr;</a>
            </div>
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
                            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                                <?php if ($order['status'] === 'pending'): ?>
                                    <form action="<?= e(url('orders.php')) ?>" method="post" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger-outline" data-confirm="Cancel order <?= e($order['order_number']) ?>?">Cancel Order</button>
                                    </form>
                                <?php endif; ?>
                                <strong>Total (COD): <?= e(format_bdt((float)$order['total_amount'])) ?></strong>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
