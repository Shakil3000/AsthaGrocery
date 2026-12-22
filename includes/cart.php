<?php
/**
 * Astha Grocery - Cart Management (Guest Session + Persistent DB Sync)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';

/** Return total item quantity currently in the cart. */
function cart_count(): int
{
    $user = current_user();
    if ($user !== null) {
        $stmt = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = :uid');
        $stmt->execute(['uid' => (int)$user['id']]);
        return (int)$stmt->fetchColumn();
    }

    $guestCart = $_SESSION['guest_cart'] ?? [];
    $total = 0;
    foreach ($guestCart as $qty) {
        $total += max(0, (int)$qty);
    }
    return $total;
}

/** Add a product quantity to the cart, respecting stock limits. */
function cart_add(int $productId, int $qty = 1): array
{
    $qty = max(1, $qty);
    $stmt = db()->prepare('SELECT id, name, stock_qty, is_active FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || !(int)$product['is_active']) {
        return ['ok' => false, 'message' => 'Product is unavailable.'];
    }
    $stock = (int)$product['stock_qty'];
    if ($stock <= 0) {
        return ['ok' => false, 'message' => 'Sorry, this item is currently out of stock.'];
    }

    $user = current_user();
    if ($user !== null) {
        $check = db()->prepare('SELECT quantity FROM cart_items WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $check->execute(['uid' => (int)$user['id'], 'pid' => $productId]);
        $existing = (int)$check->fetchColumn();
        $newQty = min($stock, $existing + $qty);

        $upsert = db()->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity)
             VALUES (:uid, :pid, :qty)
             ON DUPLICATE KEY UPDATE quantity = :qty_update'
        );
        $upsert->execute([
            'uid'        => (int)$user['id'],
            'pid'        => $productId,
            'qty'        => $newQty,
            'qty_update' => $newQty,
        ]);
    } else {
        $existing = (int)($_SESSION['guest_cart'][$productId] ?? 0);
        $_SESSION['guest_cart'][$productId] = min($stock, $existing + $qty);
    }

    return ['ok' => true, 'message' => $product['name'] . ' added to your cart.'];
}

/** Set an exact quantity for a cart item (0 removes it). */
function cart_update(int $productId, int $qty): array
{
    if ($qty <= 0) {
        return cart_remove($productId);
    }

    $stmt = db()->prepare('SELECT stock_qty, is_active FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || !(int)$product['is_active']) {
        cart_remove($productId);
        return ['ok' => false, 'message' => 'Product removed because it is no longer available.'];
    }

    $stock = (int)$product['stock_qty'];
    if ($stock <= 0) {
        cart_remove($productId);
        return ['ok' => false, 'message' => 'Product removed because it is out of stock.'];
    }

    $clamped = min($stock, $qty);
    $user = current_user();
    if ($user !== null) {
        $upd = db()->prepare('UPDATE cart_items SET quantity = :qty WHERE user_id = :uid AND product_id = :pid');
        $upd->execute(['qty' => $clamped, 'uid' => (int)$user['id'], 'pid' => $productId]);
    } elseif (isset($_SESSION['guest_cart'][$productId])) {
        $_SESSION['guest_cart'][$productId] = $clamped;
    }

    return ['ok' => true, 'message' => $clamped < $qty ? "Quantity adjusted to available stock ({$clamped})." : 'Cart updated.'];
}

/** Remove an item from the cart. */
function cart_remove(int $productId): array
{
    $user = current_user();
    if ($user !== null) {
        $del = db()->prepare('DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid');
        $del->execute(['uid' => (int)$user['id'], 'pid' => $productId]);
    } else {
        unset($_SESSION['guest_cart'][$productId]);
    }
    return ['ok' => true, 'message' => 'Item removed from cart.'];
}

/** Clear the active user's or guest's cart. */
function cart_clear(?int $userId = null): void
{
    if ($userId !== null) {
        $del = db()->prepare('DELETE FROM cart_items WHERE user_id = :uid');
        $del->execute(['uid' => $userId]);
        return;
    }
    $user = current_user();
    if ($user !== null) {
        $del = db()->prepare('DELETE FROM cart_items WHERE user_id = :uid');
        $del->execute(['uid' => (int)$user['id']]);
    }
    unset($_SESSION['guest_cart']);
}

/** Merge any guest session cart items into the DB cart right after login. */
function cart_merge_guest_into_db(int $userId): void
{
    $guestCart = $_SESSION['guest_cart'] ?? [];
    if (empty($guestCart) || !is_array($guestCart)) {
        return;
    }

    foreach ($guestCart as $productId => $qty) {
        $pid = (int)$productId;
        $q = max(1, (int)$qty);

        $stmt = db()->prepare('SELECT stock_qty, is_active FROM products WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $pid]);
        $product = $stmt->fetch();
        if (!$product || !(int)$product['is_active'] || (int)$product['stock_qty'] <= 0) {
            continue;
        }

        $check = db()->prepare('SELECT quantity FROM cart_items WHERE user_id = :uid AND product_id = :pid LIMIT 1');
        $check->execute(['uid' => $userId, 'pid' => $pid]);
        $existing = (int)$check->fetchColumn();
        $mergedQty = min((int)$product['stock_qty'], $existing + $q);

        $upsert = db()->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity)
             VALUES (:uid, :pid, :qty)
             ON DUPLICATE KEY UPDATE quantity = :qty_update'
        );
        $upsert->execute([
            'uid'        => $userId,
            'pid'        => $pid,
            'qty'        => $mergedQty,
            'qty_update' => $mergedQty,
        ]);
    }

    unset($_SESSION['guest_cart']);
}

/** Return detailed cart line items along with subtotal, delivery fee, and total. */
function cart_summary(): array
{
    $items = [];
    $subtotal = 0.0;
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare(
            'SELECT c.product_id, c.quantity, p.name, p.slug, p.unit, p.price, p.discount_price, p.stock_qty, p.image_url, p.is_active
             FROM cart_items c
             INNER JOIN products p ON p.id = c.product_id
             WHERE c.user_id = :uid
             ORDER BY c.created_at DESC'
        );
        $stmt->execute(['uid' => (int)$user['id']]);
        $rows = $stmt->fetchAll();
    } else {
        $guestCart = $_SESSION['guest_cart'] ?? [];
        $rows = [];
        if (!empty($guestCart)) {
            $ids = array_map('intval', array_keys($guestCart));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = db()->prepare(
                "SELECT id AS product_id, name, slug, unit, price, discount_price, stock_qty, image_url, is_active
                 FROM products
                 WHERE id IN ($placeholders)"
            );
            $stmt->execute($ids);
            foreach ($stmt->fetchAll() as $p) {
                $p['quantity'] = (int)($guestCart[(int)$p['product_id']] ?? 1);
                $rows[] = $p;
            }
        }
    }

    foreach ($rows as $row) {
        $qty = max(1, (int)$row['quantity']);
        $unitPrice = effective_price($row);
        $lineTotal = round($unitPrice * $qty, 2);
        $subtotal += $lineTotal;

        $items[] = [
            'product_id'     => (int)$row['product_id'],
            'name'           => $row['name'],
            'slug'           => $row['slug'],
            'unit'           => $row['unit'],
            'price'          => (float)$row['price'],
            'discount_price' => $row['discount_price'] !== null ? (float)$row['discount_price'] : null,
            'unit_price'     => $unitPrice,
            'quantity'       => $qty,
            'stock_qty'      => (int)$row['stock_qty'],
            'is_active'      => (int)$row['is_active'],
            'image_url'      => $row['image_url'],
            'line_total'     => $lineTotal,
        ];
    }

    $subtotal = round($subtotal, 2);
    $deliveryFee = calculate_delivery_fee($subtotal);

    return [
        'items'        => $items,
        'count'        => array_sum(array_column($items, 'quantity')),
        'subtotal'     => $subtotal,
        'delivery_fee' => $deliveryFee,
        'total'        => round($subtotal + $deliveryFee, 2),
    ];
}
