<?php
/**
 * Astha Grocery - Track Order Page
 * Logged-in customers redirect to orders.php; guests can look up status via Order Number + Phone.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('orders.php');
}

$errors = [];
$foundOrder = null;
$foundItems = [];
$orderNumber = '';
$phone = '';
$statusLabels = order_statuses();

if (is_post()) {
    require_csrf();
    $orderNumber = strtoupper(trim((string)($_POST['order_number'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $normalizedPhone = preg_replace('/[\s\-]+/', '', $phone) ?? '';
    $normalizedPhone = preg_replace('/^\+?88/', '', $normalizedPhone) ?? $normalizedPhone;

    if ($orderNumber === '' || $normalizedPhone === '') {
        $errors[] = 'Please enter both your Order Number and Phone Number.';
    } else {
        $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = :num LIMIT 1');
        $stmt->execute(['num' => $orderNumber]);
        $row = $stmt->fetch();

        $storedPhone = '';
        if ($row) {
            $storedPhone = preg_replace('/[\s\-]+/', '', (string)$row['customer_phone']) ?? '';
            $storedPhone = preg_replace('/^\+?88/', '', $storedPhone) ?? $storedPhone;
        }

        if (!$row || $storedPhone === '' || !hash_equals($storedPhone, $normalizedPhone)) {
            $errors[] = 'No order matched that Order Number and Phone Number.';
        } else {
            $foundOrder = $row;
            $iStmt = db()->prepare('SELECT product_name, quantity, line_total FROM order_items WHERE order_id = :oid ORDER BY id ASC');
            $iStmt->execute(['oid' => (int)$row['id']]);
            $foundItems = $iStmt->fetchAll();
        }
    }
}

$pageTitle = 'Track Order';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Track Order</span>
        </nav>

        <div class="info-grid">
            <div class="card form-card">
                <span class="hero-eyebrow">Order Status</span>
                <h1>Track Your Order</h1>
                <p class="muted">Enter your Order Number and the phone number used at checkout to check live delivery progress.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= e(url('track-order.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="track-order-number">Order Number *</label>
                        <input id="track-order-number" type="text" name="order_number" placeholder="AST-20261223-XXXX" value="<?= e($orderNumber) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="track-phone">Phone Number *</label>
                        <input id="track-phone" type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?= e($phone) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Check Order Status</button>
                </form>

                <p class="auth-switch" style="margin-top:1rem;">
                    Have an account? <a href="<?= e(url('login.php')) ?>">Sign in to view all orders</a>
                </p>
            </div>

            <div class="card form-card">
                <?php if ($foundOrder !== null): ?>
                    <div class="order-card-head">
                        <div>
                            <h2 style="margin:0;"><?= e($foundOrder['order_number']) ?></h2>
                            <small class="muted"><?= e(date('d M Y, h:i A', strtotime((string)$foundOrder['created_at']))) ?></small>
                        </div>
                        <span class="status-pill status-<?= e($foundOrder['status']) ?>">
                            <?= e($statusLabels[$foundOrder['status']] ?? ucfirst((string)$foundOrder['status'])) ?>
                        </span>
                    </div>

                    <ul class="order-items-list" style="margin-top:1rem;">
                        <?php foreach ($foundItems as $li): ?>
                            <li>
                                <span><?= e($li['product_name']) ?> &times; <?= (int)$li['quantity'] ?></span>
                                <span><?= e(format_bdt((float)$li['line_total'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="order-card-foot" style="margin-top:1rem;">
                        <span class="muted">Payment: Cash on Delivery</span>
                        <strong>Total: <?= e(format_bdt((float)$foundOrder['total_amount'])) ?></strong>
                    </div>
                <?php else: ?>
                    <h2>Delivery Stages</h2>
                    <ul class="order-items-list" style="margin-top:0.75rem;">
                        <li><span><strong>1. Pending</strong></span><span class="muted">Order received</span></li>
                        <li><span><strong>2. Confirmed</strong></span><span class="muted">Verified by team</span></li>
                        <li><span><strong>3. Processing</strong></span><span class="muted">Packing fresh items</span></li>
                        <li><span><strong>4. Out for Delivery</strong></span><span class="muted">Rider on the way</span></li>
                        <li><span><strong>5. Delivered</strong></span><span class="muted">Paid via COD</span></li>
                    </ul>
                    <div class="cod-box" style="margin-top:1.25rem;margin-bottom:0;">
                        <strong>Need help?</strong>
                        <p>If you cannot find your order number, visit our <a href="<?= e(url('contact.php')) ?>">Contact page</a>.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
