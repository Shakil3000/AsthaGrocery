<?php
/**
 * Astha Grocery - Shared Storefront Header Partial
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';

$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$cartCount = cart_count();
$searchQuery = trim((string)($_GET['q'] ?? ''));
$flashes = flash_pop_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription ?? 'Astha Grocery — Fresh groceries delivered across Bangladesh with Cash on Delivery.') ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(url('')) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<div class="topbar">
    <div class="container topbar-inner">
        <span>Free delivery on orders over <?= e(format_bdt(FREE_DELIVERY_THRESHOLD)) ?></span>
        <span>Cash on Delivery available</span>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('index.php')) ?>" class="brand" aria-label="<?= e(APP_NAME) ?> home">
            <span class="brand-mark" aria-hidden="true">A</span>
            <span class="brand-text">Astha<span>Grocery</span></span>
        </a>

        <form class="header-search" action="<?= e(url('products.php')) ?>" method="get" role="search">
            <label for="header-search-input" class="sr-only">Search groceries</label>
            <input
                id="header-search-input"
                type="search"
                name="q"
                value="<?= e($searchQuery) ?>"
                placeholder="Search rice, mango, milk, oil..."
                autocomplete="off"
                data-live-search
            >
            <button type="submit" aria-label="Search products">Search</button>
            <div class="search-dropdown" id="search-dropdown" hidden></div>
        </form>

        <div class="header-actions">
            <a href="<?= e(url('cart.php')) ?>" class="icon-btn cart-link" aria-label="Shopping cart">
                <span>Cart</span>
                <span class="cart-badge" id="cart-badge"><?= $cartCount ?></span>
            </a>

            <?php if ($user !== null): ?>
                <div class="account-links">
                    <a href="<?= e(url('orders.php')) ?>" class="nav-link">Orders</a>
                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                        <a href="<?= e(url('admin/index.php')) ?>" class="nav-link nav-admin">Admin</a>
                    <?php endif; ?>
                    <form action="<?= e(url('logout.php')) ?>" method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-link btn-link">Logout</button>
                    </form>
                </div>
            <?php else: ?>
                <a href="<?= e(url('login.php')) ?>" class="btn btn-sm btn-outline">Login</a>
            <?php endif; ?>

            <button
                type="button"
                class="nav-toggle"
                aria-label="Toggle navigation menu"
                aria-expanded="false"
                aria-controls="main-nav"
                id="nav-toggle"
            >
                &#9776;
            </button>
        </div>
    </div>

    <nav id="main-nav" class="main-nav" aria-label="Primary navigation">
        <div class="container main-nav-inner">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('products.php')) ?>">All Products</a>
            <a href="<?= e(url('products.php?deal=1')) ?>">Daily Deals</a>
            <a href="<?= e(url('products.php?best_seller=1')) ?>">Best Sellers</a>
            <a href="<?= e(url('products.php?category=fresh-fruits')) ?>">Fruits</a>
            <a href="<?= e(url('products.php?category=vegetables')) ?>">Vegetables</a>
            <a href="<?= e(url('products.php?category=dairy-eggs')) ?>">Dairy &amp; Eggs</a>
            <a href="<?= e(url('products.php?category=rice-dal-oil')) ?>">Staples</a>
        </div>
    </nav>
</header>

<main id="main-content" class="site-main">
    <?php if (!empty($flashes)): ?>
        <div class="container flash-stack" role="status" aria-live="polite">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Dismiss message">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
