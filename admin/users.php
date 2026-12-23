<?php
/**
 * Astha Grocery - Admin Users & Customer Directory
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$roleFilter = trim((string)($_GET['role'] ?? ''));
$whereSql = '';
$params = [];
if (in_array($roleFilter, ['customer', 'admin'], true)) {
    $whereSql = 'WHERE u.role = :role';
    $params['role'] = $roleFilter;
}

$stmt = db()->prepare(
    "SELECT
        u.id, u.name, u.email, u.phone, u.address, u.role, u.created_at,
        COUNT(o.id) AS order_count,
        COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS lifetime_spend
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     {$whereSql}
     GROUP BY u.id
     ORDER BY u.role DESC, u.created_at DESC"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Users';
$activeNav = 'users';
require_once __DIR__ . '/_header.php';
?>

<div class="toolbar">
    <div class="filter-pills">
        <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-sm <?= $roleFilter === '' ? 'btn-primary' : 'btn-outline' ?>">All Users</a>
        <a href="<?= e(url('admin/users.php?role=customer')) ?>" class="btn btn-sm <?= $roleFilter === 'customer' ? 'btn-primary' : 'btn-outline' ?>">Customers</a>
        <a href="<?= e(url('admin/users.php?role=admin')) ?>" class="btn btn-sm <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-outline' ?>">Admins</a>
    </div>
    <span class="muted"><?= count($users) ?> account(s)</span>
</div>

<section class="card admin-panel-card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Orders</th>
                    <th>Lifetime COD Spend</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="muted">No accounts found.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?= e($u['name']) ?></strong></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e((string)($u['phone'] ?: '—')) ?></td>
                            <td>
                                <span class="status-pill <?= $u['role'] === 'admin' ? 'status-confirmed' : 'status-pending' ?>">
                                    <?= e(ucfirst((string)$u['role'])) ?>
                                </span>
                            </td>
                            <td><?= (int)$u['order_count'] ?></td>
                            <td><strong><?= e(format_bdt((float)$u['lifetime_spend'])) ?></strong></td>
                            <td><small class="muted"><?= e(date('d M Y', strtotime((string)$u['created_at']))) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/_footer.php'; ?>
