<?php
/**
 * Astha Grocery - Admin Contact Messages Inbox
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$statusOptions = [
    'new'      => 'New',
    'read'     => 'Read',
    'resolved' => 'Resolved',
];

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'status');
    $id = (int)($_POST['id'] ?? 0);

    try {
        if ($action === 'delete' && $id > 0) {
            $del = db()->prepare('DELETE FROM contact_messages WHERE id = :id');
            $del->execute(['id' => $id]);
            flash_set('success', 'Message deleted.');
        } elseif ($action === 'status' && $id > 0) {
            $status = (string)($_POST['status'] ?? '');
            if (isset($statusOptions[$status])) {
                $upd = db()->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
                $upd->execute(['status' => $status, 'id' => $id]);
                flash_set('success', 'Message marked as ' . $statusOptions[$status] . '.');
            }
        }
    } catch (PDOException $ex) {
        error_log('Admin contact message update failed: ' . $ex->getMessage());
        flash_set('error', 'Could not update message. Make sure step2_features.sql migration has been imported.');
    }
    redirect('admin/messages.php');
}

$filterStatus = trim((string)($_GET['status'] ?? ''));
$messages = [];
$tableMissing = false;

try {
    if ($filterStatus !== '' && isset($statusOptions[$filterStatus])) {
        $stmt = db()->prepare('SELECT * FROM contact_messages WHERE status = :status ORDER BY created_at DESC');
        $stmt->execute(['status' => $filterStatus]);
    } else {
        $stmt = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC');
    }
    $messages = $stmt->fetchAll();
} catch (PDOException $ex) {
    $tableMissing = true;
    error_log('Admin contact_messages query failed: ' . $ex->getMessage());
}

$pageTitle = 'Messages';
$activeNav = 'messages';
require_once __DIR__ . '/_header.php';
?>

<div class="toolbar">
    <div class="filter-pills">
        <a href="<?= e(url('admin/messages.php')) ?>" class="btn btn-sm <?= $filterStatus === '' ? 'btn-primary' : 'btn-outline' ?>">All</a>
        <?php foreach ($statusOptions as $key => $label): ?>
            <a href="<?= e(url('admin/messages.php?status=' . urlencode($key))) ?>"
               class="btn btn-sm <?= $filterStatus === $key ? 'btn-primary' : 'btn-outline' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <span class="muted"><?= count($messages) ?> message(s)</span>
</div>

<?php if ($tableMissing): ?>
    <div class="alert alert-error">
        <span>The <code>contact_messages</code> table is not installed yet. Import <code>database/migrations/step2_features.sql</code> in phpMyAdmin to enable the inbox.</span>
    </div>
<?php elseif (empty($messages)): ?>
    <section class="card empty-state">
        <p class="muted">No customer inquiries found.</p>
    </section>
<?php else: ?>
    <div class="orders-stack">
        <?php foreach ($messages as $msg): ?>
            <article class="card order-card">
                <div class="order-card-head">
                    <div>
                        <strong><?= e($msg['name']) ?></strong>
                        <span class="muted"> &middot; <?= e($msg['email']) ?></span>
                        <br><small class="muted"><?= e(date('d M Y, h:i A', strtotime((string)$msg['created_at']))) ?></small>
                    </div>
                    <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                        <form action="<?= e(url('admin/messages.php')) ?>" method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                            <label class="sr-only" for="msg-status-<?= (int)$msg['id'] ?>">Message status</label>
                            <select id="msg-status-<?= (int)$msg['id'] ?>" name="status" class="status-select">
                                <?php foreach ($statusOptions as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $msg['status'] === $key ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                        </form>
                        <form action="<?= e(url('admin/messages.php')) ?>" method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger-outline" data-confirm="Delete this message?">Delete</button>
                        </form>
                    </div>
                </div>
                <p style="margin:0.75rem 0 0;white-space:pre-line;"><?= e($msg['message']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/_footer.php'; ?>
