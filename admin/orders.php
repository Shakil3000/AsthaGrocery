<?php
/**
 * Astha Grocery - Admin Order Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$statusLabels = order_statuses();

if (is_post()) {
    require_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');

    $allowedTransitions = [
        'pending'          => ['confirmed', 'processing', 'cancelled'],
        'confirmed'        => ['processing', 'out_for_delivery', 'cancelled'],
        'processing'       => ['out_for_delivery', 'delivered', 'cancelled'],
        'out_for_delivery' => ['delivered', 'cancelled'],
        'delivered'        => [],
        'cancelled'        => [],
    ];

    if ($orderId > 0 && isset($statusLabels[$newStatus])) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $curStmt = $pdo->prepare('SELECT status FROM orders WHERE id = :id FOR UPDATE');
            $curStmt->execute(['id' => $orderId]);
            $currentStatus = $curStmt->fetchColumn();

            if ($currentStatus === false) {
                $pdo->rollBack();
                flash_set('error', 'Order not found.');
            } elseif ($currentStatus === $newStatus) {
                $pdo->rollBack();
                flash_set('info', 'Order is already ' . $statusLabels[$newStatus] . '.');
            } elseif (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                $pdo->rollBack();
                flash_set('error', 'Cannot change order from ' . ($statusLabels[$currentStatus] ?? $currentStatus) . ' to ' . $statusLabels[$newStatus] . '.');
            } else {
                $upd = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
                $upd->execute(['status' => $newStatus, 'id' => $orderId]);

                // Restore stock atomically when an order is cancelled
                if ($newStatus === 'cancelled') {
                    $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid AND product_id IS NOT NULL');
                    $itemsStmt->execute(['oid' => $orderId]);
                    $restoreStmt = $pdo->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
                    foreach ($itemsStmt->fetchAll() as $item) {
                        $restoreStmt->execute([
                            'qty' => (int)$item['quantity'],
                            'pid' => (int)$item['product_id'],
                        ]);
                    }
                    flash_set('success', 'Order cancelled and product stock restored.');
                } else {
                    flash_set('success', 'Order status updated to ' . $statusLabels[$newStatus] . '.');
                }

                $pdo->commit();
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin order status update failed: ' . $ex->getMessage());
            flash_set('error', 'Could not update order status. Please try again.');
        }
    } else {
        flash_set('error', 'Invalid order status.');
    }
    redirect('admin/orders.php');
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
if ($filterStatus !== '' && isset($statusLabels[$filterStatus])) {
    $stmt = db()->prepare('SELECT * FROM orders WHERE status = :status ORDER BY created_at DESC');
    $stmt->execute(['status' => $filterStatus]);
} else {
    $stmt = db()->query('SELECT * FROM orders ORDER BY created_at DESC');
}
$orders = $stmt->fetchAll();

$itemsByOrder = [];
if (!empty($orders)) {
    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $iStmt = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders)");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $li) {
        $itemsByOrder[(int)$li['order_id']][] = $li;
    }
}

$pageTitle = 'Orders';
$activeNav = 'orders';
require_once __DIR__ . '/_header.php';
?>

<div class="toolbar">
    <div class="filter-pills">
        <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-sm <?= $filterStatus === '' ? 'btn-primary' : 'btn-outline' ?>">All</a>
        <?php foreach ($statusLabels as $key => $label): ?>
            <a href="<?= e(url('admin/orders.php?status=' . urlencode($key))) ?>"
               class="btn btn-sm <?= $filterStatus === $key ? 'btn-primary' : 'btn-outline' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if (empty($orders)): ?>
    <section class="card empty-state">
        <p class="muted">No orders match this filter.</p>
    </section>
<?php else: ?>
    <div class="orders-stack">
        <?php foreach ($orders as $order): ?>
            <article class="card order-card">
                <div class="order-card-head">
                    <div>
                        <strong><?= e($order['order_number']) ?></strong>
                        <span class="muted"> &middot; <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)</span>
                        <br><small class="muted"><?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?> &middot; <?= e($order['delivery_address']) ?></small>
                    </div>
                    <form action="<?= e(url('admin/orders.php')) ?>" method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <label class="sr-only" for="status-<?= (int)$order['id'] ?>">Order status</label>
                        <select id="status-<?= (int)$order['id'] ?>" name="status" class="status-select">
                            <?php foreach ($statusLabels as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $order['status'] === $key ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Update</button>
                    </form>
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
                    <span class="muted"><?= $order['notes'] ? 'Note: ' . e($order['notes']) : 'No delivery notes' ?></span>
                    <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                        <a href="<?= e(url('admin/order-print.php?id=' . (int)$order['id'])) ?>" target="_blank" class="btn btn-sm btn-outline">Print Invoice</a>
                        <strong>Total (COD): <?= e(format_bdt((float)$order['total_amount'])) ?></strong>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>
