<?php
/**
 * Astha Grocery - Printable COD Order Invoice / Packing Slip
 * GET /admin/order-print.php?id=<order_id>
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$orderId = (int)($_GET['id'] ?? 0);
if ($orderId <= 0) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

$iStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id ASC');
$iStmt->execute(['id' => $orderId]);
$items = $iStmt->fetchAll();

$statusLabels = order_statuses();
$statusText = $statusLabels[$order['status']] ?? ucfirst((string)$order['status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= e($order['order_number']) ?> — <?= e(APP_NAME) ?></title>
    <style>
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #0f291e; background: #f3f7f4; margin: 0; padding: 1.5rem; }
        .invoice { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #d7e4dc; border-radius: 12px; padding: 2rem; box-shadow: 0 10px 26px rgba(10, 48, 28, 0.08); }
        .inv-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0e5a32; padding-bottom: 1rem; margin-bottom: 1.25rem; gap: 1rem; }
        .inv-brand h1 { margin: 0; font-size: 1.5rem; color: #0a3f23; }
        .inv-brand p { margin: 0.25rem 0 0; font-size: 0.86rem; color: #475569; }
        .inv-meta { text-align: right; font-size: 0.88rem; }
        .inv-meta strong { font-size: 1.05rem; color: #0a3f23; }
        .inv-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem; font-size: 0.9rem; }
        .inv-box { background: #f6fbf8; border: 1px solid #e2ece5; border-radius: 8px; padding: 0.85rem 1rem; }
        .inv-box h2 { margin: 0 0 0.45rem; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.08em; color: #0e5a32; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1.25rem; font-size: 0.9rem; }
        th, td { padding: 0.65rem 0.55rem; border-bottom: 1px solid #e2ece5; text-align: left; }
        th { background: #f2f7f4; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em; color: #334155; }
        .num { text-align: right; }
        .totals { width: 280px; margin-left: auto; font-size: 0.92rem; }
        .totals div { display: flex; justify-content: space-between; padding: 0.35rem 0; }
        .totals .grand { border-top: 2px solid #0e5a32; margin-top: 0.35rem; padding-top: 0.55rem; font-size: 1.08rem; font-weight: 800; color: #0a3f23; }
        .inv-foot { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px dashed #cbd5e1; font-size: 0.82rem; color: #475569; display: flex; justify-content: space-between; gap: 1rem; }
        .print-actions { max-width: 760px; margin: 0 auto 1rem; display: flex; justify-content: space-between; gap: 0.75rem; }
        .btn { padding: 0.55rem 1rem; border-radius: 8px; border: 1px solid #0e5a32; background: #0e5a32; color: #fff; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 0.88rem; }
        .btn-out { background: #fff; color: #0e5a32; }
        @media print {
            body { background: #fff; padding: 0; }
            .print-actions { display: none; }
            .invoice { border: 0; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
<div class="print-actions">
    <a href="<?= e(url('admin/orders.php')) ?>" class="btn btn-out">&larr; Back to Orders</a>
    <button type="button" class="btn" onclick="window.print()">Print Invoice</button>
</div>

<article class="invoice">
    <header class="inv-head">
        <div class="inv-brand">
            <h1>Astha Grocery</h1>
            <p>Fresh Food &middot; Better Life &middot; Dhaka, Bangladesh</p>
            <p>Support: +880 1700-000000 &middot; support@asthagrocery.local</p>
        </div>
        <div class="inv-meta">
            <div><strong><?= e($order['order_number']) ?></strong></div>
            <div>Date: <?= e(date('d M Y, h:i A', strtotime((string)$order['created_at']))) ?></div>
            <div>Status: <strong><?= e($statusText) ?></strong></div>
            <div>Payment: <strong>Cash on Delivery (COD)</strong></div>
        </div>
    </header>

    <section class="inv-cols">
        <div class="inv-box">
            <h2>Deliver To</h2>
            <div><strong><?= e($order['customer_name']) ?></strong></div>
            <div>Phone: <?= e($order['customer_phone']) ?></div>
            <div><?= nl2br(e($order['delivery_address'])) ?></div>
        </div>
        <div class="inv-box">
            <h2>Delivery Notes</h2>
            <div><?= $order['notes'] ? nl2br(e($order['notes'])) : 'No special delivery instructions.' ?></div>
        </div>
    </section>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="num">Unit Price</th>
                <th class="num">Qty</th>
                <th class="num">Line Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $item): ?>
                <tr>
                    <td><?= $idx + 1 ?></td>
                    <td><?= e($item['product_name']) ?></td>
                    <td class="num"><?= e(format_bdt((float)$item['unit_price'])) ?></td>
                    <td class="num"><?= (int)$item['quantity'] ?></td>
                    <td class="num"><strong><?= e(format_bdt((float)$item['line_total'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span><?= e(format_bdt((float)$order['subtotal'])) ?></span></div>
        <div><span>Delivery Fee</span><span><?= (float)$order['delivery_fee'] > 0 ? e(format_bdt((float)$order['delivery_fee'])) : 'Free' ?></span></div>
        <div class="grand"><span>Total Due (COD)</span><span><?= e(format_bdt((float)$order['total_amount'])) ?></span></div>
    </div>

    <footer class="inv-foot">
        <span>Please inspect fresh produce upon delivery.</span>
        <span>Thank you for shopping with Astha Grocery!</span>
    </footer>
</article>
</body>
</html>
