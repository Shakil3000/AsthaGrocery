<?php
/**
 * Astha Grocery - Admin Dashboard Overview
 */

declare(strict_types=1);

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/_header.php';

$pdo = db();
$totalProducts = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$totalOrders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();

$lowStockStmt = $pdo->prepare('SELECT id, name, unit, stock_qty FROM products WHERE is_active = 1 AND stock_qty <= :t ORDER BY stock_qty ASC LIMIT 8');
$lowStockStmt->execute(['t' => LOW_STOCK_THRESHOLD]);
$lowStock = $lowStockStmt->fetchAll();

$recentOrders = $pdo->query('SELECT id, order_number, customer_name, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll();
$statusLabels = order_statuses();
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Active Products</span>
        <strong class="kpi-value"><?= $totalProducts ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Total Orders</span>
        <strong class="kpi-value"><?= $totalOrders ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Pending Orders</span>
        <strong class="kpi-value kpi-warn"><?= $pendingOrders ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Customers</span>
        <strong class="kpi-value"><?= $totalCustomers ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Gross Sales (COD)</span>
        <strong class="kpi-value"><?= e(format_bdt($totalRevenue)) ?></strong>
    </div>
</div>

<div class="admin-grid-2">
    <section class="card admin-panel-card">
        <div class="panel-head">
            <h2>Recent Orders</h2>
            <a href="<?= e(url('admin/orders.php')) ?>">Manage all &rarr;</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <p class="muted">No customer orders yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?= e($order['order_number']) ?></td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= e(format_bdt((float)$order['total_amount'])) ?></td>
                                <td><span class="status-pill status-<?= e($order['status']) ?>"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card admin-panel-card">
        <div class="panel-head">
            <h2>Low Stock Alerts (&le; <?= LOW_STOCK_THRESHOLD ?>)</h2>
            <a href="<?= e(url('admin/products.php')) ?>">Inventory &rarr;</a>
        </div>
        <?php if (empty($lowStock)): ?>
            <p class="muted">All active products are well stocked.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit</th>
                            <th>Stock</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStock as $prod): ?>
                            <tr>
                                <td><?= e($prod['name']) ?></td>
                                <td><?= e($prod['unit']) ?></td>
                                <td><strong class="<?= (int)$prod['stock_qty'] === 0 ? 'text-danger' : 'text-warn' ?>"><?= (int)$prod['stock_qty'] ?></strong></td>
                                <td><a href="<?= e(url('admin/product-form.php?id=' . (int)$prod['id'])) ?>">Restock</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/_footer.php'; ?>
