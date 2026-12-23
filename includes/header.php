<?php
/**
 * Astha Grocery - Reference-Style Header:
 * Row 1: White top bar (Logo + Wide Search w/ Flush Dark-Green Button + Utilities)
 * Row 2: Solid Dark Forest Green Sub-Nav Bar (Links + Support Hotline)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/components.php';

$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
$cartCount = cart_count();
$searchQuery = trim((string)($_GET['q'] ?? ''));
$flashes = flash_pop_all();
$currentScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$isHomePage = ($currentScript === 'index.php');

$navCategories = [];
if (empty($skipDbInHeader) && ($existingPdo = db(false)) instanceof PDO) {
    try {
        $navCategories = $existingPdo->query('SELECT name, slug FROM categories WHERE is_active = 1 ORDER BY id ASC LIMIT 10')->fetchAll();
    } catch (Throwable $ex) {
        $navCategories = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription ?? 'Astha Grocery — Fresh groceries delivered to your doorstep in Dhaka, Bangladesh with Cash on Delivery.') ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(url('')) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="site-header site-header-ref">
    <!-- Row 1: Clean White Top Header -->
    <div class="container header-top">
        <a href="<?= e(url('index.php')) ?>" class="brand" aria-label="<?= e(APP_NAME) ?> home">
            <span class="brand-leaf"><?= icon('leaf', 22) ?></span>
            <span class="brand-wordmark">
                <strong>Astha</strong>
                <small>grocery.com</small>
            </span>
        </a>

        <form class="header-search header-search-ref" action="<?= e(url('products.php')) ?>" method="get" role="search">
            <label for="header-search-input" class="sr-only">Search fresh groceries</label>
            <span class="search-prefix-icon" aria-hidden="true"><?= icon('search', 17) ?></span>
            <input
                id="header-search-input"
                type="search"
                name="q"
                value="<?= e($searchQuery) ?>"
                placeholder="Search for fresh groceries, fruits, staples and more..."
                autocomplete="off"
                data-live-search
            >
            <button type="submit" aria-label="Search products"><?= icon('search', 18) ?></button>
            <div class="search-dropdown" id="search-dropdown" hidden></div>
        </form>

        <div class="header-actions">
            <a href="<?= e(url('wishlist.php')) ?>" class="header-util <?= $currentScript === 'wishlist.php' ? 'active-util' : '' ?>" aria-label="Wishlist">
                <?= icon('heart', 20) ?>
                <span>Wishlist</span>
                <span class="util-badge util-badge-heart" id="wishlist-badge">0</span>
            </a>

            <a href="<?= e(url('track-order.php')) ?>" class="header-util header-util-desktop <?= in_array($currentScript, ['track-order.php', 'orders.php'], true) ? 'active-util' : '' ?>" aria-label="Track Order">
                <?= icon('package', 20) ?>
                <span>Track Order</span>
            </a>

            <a href="<?= e(url('cart.php')) ?>" class="header-util <?= $currentScript === 'cart.php' ? 'active-util' : '' ?>" aria-label="Shopping cart">
                <?= icon('cart', 20) ?>
                <span>Cart</span>
                <span class="util-badge util-badge-dark" id="cart-badge"><?= $cartCount ?></span>
            </a>

            <?php if ($user !== null): ?>
                <a href="<?= e(url('account.php')) ?>" class="header-util" aria-label="Account">
                    <?= icon('user', 20) ?>
                    <span><?= e(($user['role'] ?? '') === 'admin' ? 'Admin' : 'Account') ?></span>
                </a>
                <form action="<?= e(url('logout.php')) ?>" method="post" class="inline-form header-util-desktop">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-link" style="font-size:0.75rem;font-weight:700;">Logout</button>
                </form>
            <?php else: ?>
                <a href="<?= e(url('account.php')) ?>" class="header-util <?= $currentScript === 'login.php' || $currentScript === 'register.php' ? 'active-util' : '' ?>" aria-label="Sign in">
                    <?= icon('login', 20) ?>
                    <span>Login</span>
                </a>
            <?php endif; ?>

            <button
                type="button"
                class="nav-toggle"
                aria-label="Toggle navigation menu"
                aria-expanded="false"
                aria-controls="main-nav"
                id="nav-toggle"
            >
                <?= icon('menu', 20) ?>
            </button>
        </div>
    </div>

    <!-- Row 2: Solid Dark Forest Green Sub-Navigation Bar (Mobile drawer on home; full bar on inner pages) -->
    <div class="header-subnav <?= $isHomePage ? 'header-subnav-home-mobile' : '' ?>" id="main-nav">
        <div class="container header-subnav-inner">
            <?php if (!$isHomePage): ?>
                <div class="all-cats-wrap">
                    <button type="button" class="all-cats-btn all-cats-btn-sub" id="all-cats-btn" aria-expanded="false" aria-controls="cats-dropdown">
                        <?= icon('menu', 16) ?>
                        <span>Shop by Categories</span>
                        <?= icon('chevron', 14) ?>
                    </button>
                    <div class="cats-dropdown" id="cats-dropdown" hidden>
                        <?php if (!empty($navCategories)): ?>
                            <?php foreach ($navCategories as $nc): $ct = category_theme($nc['slug']); ?>
                                <a href="<?= e(url('products.php?category=' . urlencode($nc['slug']))) ?>">
                                    <span aria-hidden="true"><?= $ct['emoji'] ?></span>
                                    <span><?= e($nc['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <a href="<?= e(url('products.php?category=fresh-fruits')) ?>">🍎 Fresh Fruits</a>
                            <a href="<?= e(url('products.php?category=vegetables')) ?>">🥦 Vegetables</a>
                            <a href="<?= e(url('products.php?category=dairy-eggs')) ?>">🥛 Dairy &amp; Eggs</a>
                            <a href="<?= e(url('products.php?category=rice-dal-oil')) ?>">🌾 Rice, Dal &amp; Oil</a>
                            <a href="<?= e(url('products.php?category=spices-pantry')) ?>">🫙 Spices &amp; Pantry</a>
                            <a href="<?= e(url('products.php?category=snacks-drinks')) ?>">🍵 Snacks &amp; Drinks</a>
                            <a href="<?= e(url('products.php?category=household-care')) ?>">🧴 Household Care</a>
                            <a href="<?= e(url('products.php?category=meat-fish')) ?>">🐟 Meat &amp; Fish</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <nav class="subnav-links" aria-label="Primary navigation">
                <a href="<?= e(url('index.php')) ?>" class="<?= $isHomePage ? 'active' : '' ?>">Home</a>
                <a href="<?= e(url('products.php')) ?>" class="<?= $currentScript === 'products.php' ? 'active' : '' ?>">Shop</a>
                <a href="<?= e(url('deals.php')) ?>" class="<?= $currentScript === 'deals.php' ? 'active' : '' ?>">Deals</a>
                <a href="<?= e(url('best-sellers.php')) ?>" class="<?= $currentScript === 'best-sellers.php' ? 'active' : '' ?>">Best Sellers</a>
                <a href="<?= e(url('about.php')) ?>" class="<?= $currentScript === 'about.php' ? 'active' : '' ?>">About Us</a>
                <a href="<?= e(url('contact.php')) ?>" class="<?= $currentScript === 'contact.php' ? 'active' : '' ?>">Contact</a>
                <a href="<?= e(url('policy.php')) ?>" class="<?= in_array($currentScript, ['policy.php', 'privacy-policy.php', 'terms.php', 'return-policy.php', 'delivery-policy.php'], true) ? 'active' : '' ?>">Policies</a>
            </nav>

            <div class="subnav-right">
                <button type="button" class="subnav-deliver" data-open-modal="location-modal" aria-label="Change delivery location">
                    <?= icon('pin', 14) ?>
                    <span id="selected-location">Dhaka, Bangladesh</span>
                </button>
                <a href="<?= e(url('contact.php')) ?>" class="subnav-support">
                    <?= icon('headset', 16) ?>
                    <span>Support: +880 1700-000000</span>
                </a>
            </div>
        </div>
    </div>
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
