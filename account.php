<?php
/**
 * Astha Grocery - Account Redirect Router
 * Admin -> admin/index.php | Customer -> orders.php | Guest -> login.php
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
if ($user === null) {
    redirect('login.php');
}
if (($user['role'] ?? '') === 'admin') {
    redirect('admin/index.php');
}
redirect('orders.php');
