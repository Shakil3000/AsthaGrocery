<?php
/**
 * Astha Grocery - Admin Layout Header (Enforces Admin Role)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();
$pageTitle = $pageTitle ?? 'Admin Panel';
$activeNav = $activeNav ?? 'dashboard';
$flashes = flash_pop_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Admin — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="<?= e(url('admin/index.php')) ?>" class="admin-brand">
            <span class="brand-mark" aria-hidden="true">A</span>
            <span>Astha Admin</span>
        </a>
        <nav class="admin-nav" aria-label="Admin navigation">
            <a href="<?= e(url('admin/index.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= e(url('admin/products.php')) ?>" class="<?= $activeNav === 'products' ? 'active' : '' ?>">Products</a>
            <a href="<?= e(url('admin/categories.php')) ?>" class="<?= $activeNav === 'categories' ? 'active' : '' ?>">Categories</a>
            <a href="<?= e(url('admin/orders.php')) ?>" class="<?= $activeNav === 'orders' ? 'active' : '' ?>">Orders</a>
            <a href="<?= e(url('admin/users.php')) ?>" class="<?= $activeNav === 'users' ? 'active' : '' ?>">Users</a>
            <a href="<?= e(url('admin/messages.php')) ?>" class="<?= $activeNav === 'messages' ? 'active' : '' ?>">Messages</a>
            <hr class="admin-divider">
            <a href="<?= e(url('index.php')) ?>">View Storefront &rarr;</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <span class="admin-page-title"><?= e($pageTitle) ?></span>
            <div class="admin-user">
                <span><?= e($admin['name']) ?></span>
                <form action="<?= e(url('logout.php')) ?>" method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline">Logout</button>
                </form>
            </div>
        </header>

        <main class="admin-content">
            <?php if (!empty($flashes)): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?>">
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
