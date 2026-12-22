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

    if ($orderId > 0 && isset($statusLabels[$newStatus])) {
        $stmt = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $newStatus, 'id' => $orderId]);
        flash_set('success', 'Order status updated to ' . $statusLabels[$newStatus] . '.');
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
                    <strong>Total (COD): <?= e(format_bdt((float)$order['total_amount'])) ?></strong>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>
