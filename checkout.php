<?php
/**
 * Astha Grocery - Cash on Delivery Checkout (Transactional)
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

$user = require_login('checkout.php');
$cart = cart_summary();

if (empty($cart['items'])) {
    flash_set('warning', 'Your cart is empty. Add products before checking out.');
    redirect('products.php');
}

$errors = [];
$form = [
    'customer_name'    => (string)($user['name'] ?? ''),
    'customer_phone'   => (string)($user['phone'] ?? ''),
    'delivery_address' => (string)($user['address'] ?? ''),
    'notes'            => '',
];

if (is_post()) {
    require_csrf();
    $form['customer_name'] = trim((string)($_POST['customer_name'] ?? ''));
    $form['customer_phone'] = trim((string)($_POST['customer_phone'] ?? ''));
    $form['delivery_address'] = trim((string)($_POST['delivery_address'] ?? ''));
    $form['notes'] = trim((string)($_POST['notes'] ?? ''));

    if ($form['customer_name'] === '') {
        $errors[] = 'Please enter the recipient name.';
    }
    if ($form['customer_phone'] === '' || !preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s\-]+/', '', $form['customer_phone']) ?? '')) {
        $errors[] = 'Please enter a valid Bangladeshi phone number (e.g. 01XXXXXXXXX).';
    }
    if ($form['delivery_address'] === '' || strlen($form['delivery_address']) < 8) {
        $errors[] = 'Please enter a complete delivery address.';
    }

    if (empty($errors)) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Re-read authoritative prices & stock inside transaction
            $itemRows = [];
            $subtotal = 0.0;

            foreach ($cart['items'] as $cItem) {
                $pStmt = $pdo->prepare(
                    'SELECT id, name, price, discount_price, stock_qty, is_active
                     FROM products
                     WHERE id = :id
                     FOR UPDATE'
                );
                $pStmt->execute(['id' => (int)$cItem['product_id']]);
                $prod = $pStmt->fetch();

                if (!$prod || !(int)$prod['is_active']) {
                    throw new RuntimeException('One of the items in your cart is no longer available.');
                }
                if ((int)$prod['stock_qty'] < (int)$cItem['quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . $prod['name'] . '.');
                }

                $unitPrice = effective_price($prod);
                $lineTotal = round($unitPrice * (int)$cItem['quantity'], 2);
                $subtotal += $lineTotal;

                $itemRows[] = [
                    'product_id'   => (int)$prod['id'],
                    'product_name' => $prod['name'],
                    'unit_price'   => $unitPrice,
                    'quantity'     => (int)$cItem['quantity'],
                    'line_total'   => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $deliveryFee = calculate_delivery_fee($subtotal);
            $totalAmount = round($subtotal + $deliveryFee, 2);
            $orderNumber = generate_order_number();

            $oStmt = $pdo->prepare(
                'INSERT INTO orders
                 (user_id, order_number, customer_name, customer_phone, delivery_address, notes, payment_method, subtotal, delivery_fee, total_amount, status)
                 VALUES
                 (:uid, :num, :name, :phone, :addr, :notes, "cod", :sub, :fee, :total, "pending")'
            );
            $oStmt->execute([
                'uid'   => (int)$user['id'],
                'num'   => $orderNumber,
                'name'  => $form['customer_name'],
                'phone' => $form['customer_phone'],
                'addr'  => $form['delivery_address'],
                'notes' => $form['notes'] !== '' ? $form['notes'] : null,
                'sub'   => $subtotal,
                'fee'   => $deliveryFee,
                'total' => $totalAmount,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $oiStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (:oid, :pid, :pname, :uprice, :qty, :ltotal)'
            );
            $stockStmt = $pdo->prepare(
                'UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :pid'
            );

            foreach ($itemRows as $row) {
                $oiStmt->execute([
                    'oid'    => $orderId,
                    'pid'    => $row['product_id'],
                    'pname'  => $row['product_name'],
                    'uprice' => $row['unit_price'],
                    'qty'    => $row['quantity'],
                    'ltotal' => $row['line_total'],
                ]);
                $stockStmt->execute([
                    'qty' => $row['quantity'],
                    'pid' => $row['product_id'],
                ]);
            }

            $clearStmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :uid');
            $clearStmt->execute(['uid' => (int)$user['id']]);
            unset($_SESSION['guest_cart']);

            $pdo->commit();
            redirect('order-success.php?order=' . urlencode($orderNumber));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!($ex instanceof RuntimeException)) {
                error_log('Checkout failed for user ' . (int)$user['id'] . ': ' . $ex->getMessage());
            }
            $errors[] = $ex instanceof RuntimeException
                ? $ex->getMessage()
                : 'Could not place your order right now. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1>Checkout (Cash on Delivery)</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="cart-layout">
            <form action="<?= e(url('checkout.php')) ?>" method="post" class="card form-card">
                <?= csrf_field() ?>
                <h2>Delivery Details</h2>

                <div class="form-group">
                    <label for="customer_name">Full Name *</label>
                    <input id="customer_name" type="text" name="customer_name" value="<?= e($form['customer_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="customer_phone">Phone Number *</label>
                    <input id="customer_phone" type="tel" name="customer_phone" placeholder="01XXXXXXXXX" value="<?= e($form['customer_phone']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="delivery_address">Delivery Address *</label>
                    <textarea id="delivery_address" name="delivery_address" rows="3" placeholder="House, road, area, city" required><?= e($form['delivery_address']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="notes">Order Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Landmark or delivery instructions"><?= e($form['notes']) ?></textarea>
                </div>

                <div class="cod-box">
                    <strong>Payment Method: Cash on Delivery (COD)</strong>
                    <p class="muted">Pay in cash when your groceries arrive at your door.</p>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Place Order</button>
            </form>

            <aside class="summary-card">
                <h2>Order Summary</h2>
                <ul class="checkout-list">
                    <?php foreach ($cart['items'] as $item): ?>
                        <li>
                            <span><?= e($item['name']) ?> &times; <?= (int)$item['quantity'] ?></span>
                            <strong><?= e(format_bdt($item['line_total'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= e(format_bdt($cart['subtotal'])) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <strong><?= $cart['delivery_fee'] == 0.0 ? 'Free' : e(format_bdt($cart['delivery_fee'])) ?></strong>
                </div>
                <div class="summary-row summary-total">
                    <span>Payable on Delivery</span>
                    <strong><?= e(format_bdt($cart['total'])) ?></strong>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
