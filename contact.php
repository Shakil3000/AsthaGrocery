<?php
/**
 * Astha Grocery - Contact Page
 */

declare(strict_types=1);

$pageTitle = 'Contact Us';
$skipDbInHeader = true;
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$submitted = false;
$errors = [];
$form = ['name' => '', 'email' => '', 'message' => ''];

if (is_post()) {
    require_csrf();
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['email'] = trim((string)($_POST['email'] ?? ''));
    $form['message'] = trim((string)($_POST['message'] ?? ''));

    if ($form['name'] === '') {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($form['message']) < 10) {
        $errors[] = 'Message must be at least 10 characters.';
    }

    if (empty($errors)) {
        try {
            $ins = db()->prepare(
                'INSERT INTO contact_messages (name, email, message, ip_address)
                 VALUES (:name, :email, :message, :ip)'
            );
            $ins->execute([
                'name'    => $form['name'],
                'email'   => $form['email'],
                'message' => $form['message'],
                'ip'      => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
            ]);
            $submitted = true;
            $form = ['name' => '', 'email' => '', 'message' => ''];
        } catch (Throwable $ex) {
            error_log('Contact message insert failed: ' . $ex->getMessage());
            $errors[] = 'Could not send your message right now. Please try again later.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span>Contact Us</span>
        </nav>

        <h1 style="margin-top:0;">Contact Astha Grocery</h1>

        <div class="info-grid">
            <div class="card form-card">
                <h2>Get in Touch</h2>
                <p class="muted">Questions about your Cash on Delivery order or our catalog? Reach out anytime.</p>
                <ul class="footer-contact-list" style="list-style:none;padding:0;margin:1rem 0;display:grid;gap:0.75rem;">
                    <li><?= icon('phone', 18) ?> <span>+880 1700-000000 (9:00 AM &ndash; 10:00 PM)</span></li>
                    <li><?= icon('mail', 18) ?> <span>support@asthagrocery.local</span></li>
                    <li><?= icon('pin', 18) ?> <span>Dhaka, Bangladesh</span></li>
                </ul>
                <div class="cod-box" style="margin-top:1rem;">
                    <strong>Delivery Hours</strong>
                    <p>Daily doorstep delivery across Bangladesh with simple Cash on Delivery.</p>
                </div>
            </div>

            <div class="card form-card">
                <h2>Send a Message</h2>
                <?php if ($submitted): ?>
                    <div class="alert alert-success">
                        <span>Thank you! Your message has been received. Our support team will reply soon.</span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= e(url('contact.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="c-name">Your Name *</label>
                        <input id="c-name" type="text" name="name" value="<?= e($form['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="c-email">Email Address *</label>
                        <input id="c-email" type="email" name="email" value="<?= e($form['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="c-msg">Message *</label>
                        <textarea id="c-msg" name="message" rows="4" required><?= e($form['message']) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
