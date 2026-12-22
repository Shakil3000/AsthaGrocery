<?php
/**
 * Astha Grocery - 404 Not Found Page
 */

declare(strict_types=1);

http_response_code(404);
$pageTitle = 'Page Not Found';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="empty-state">
            <h1>404 — Page Not Found</h1>
            <p>The page or product you requested could not be found.</p>
            <a href="<?= e(url('index.php')) ?>" class="btn btn-primary">Return Home</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
