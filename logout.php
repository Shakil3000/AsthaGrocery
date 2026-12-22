<?php
/**
 * Astha Grocery - Logout Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_post()) {
    require_csrf();
}

logout_user();
session_start();
flash_set('info', 'You have been signed out.');
redirect('index.php');
