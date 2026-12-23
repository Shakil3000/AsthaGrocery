<?php
/**
 * Astha Grocery - Customer Registration
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$form = ['name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if (is_post()) {
    require_csrf();
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['phone'] = trim((string)($_POST['phone'] ?? ''));
    $form['address'] = trim((string)($_POST['address'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($form['name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $check = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute(['email' => $form['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $insert = db()->prepare(
                'INSERT INTO users (name, email, phone, password_hash, address, role)
                 VALUES (:name, :email, :phone, :hash, :address, "customer")'
            );
            $insert->execute([
                'name'    => $form['name'],
                'email'   => $form['email'],
                'phone'   => $form['phone'] !== '' ? $form['phone'] : null,
                'hash'    => password_hash($password, PASSWORD_DEFAULT),
                'address' => $form['address'] !== '' ? $form['address'] : null,
            ]);

            $userId = (int)db()->lastInsertId();
            login_user(['id' => $userId, 'name' => $form['name'], 'role' => 'customer']);
            flash_set('success', 'Account created! Welcome to Astha Grocery.');
            redirect('index.php');
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card auth-card">
            <h1>Create Account</h1>
            <p class="muted">Register in seconds for faster Cash on Delivery ordering.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('register.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input id="name" type="text" name="name" value="<?= e($form['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input id="email" type="email" name="email" value="<?= e($form['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input id="phone" type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?= e($form['phone']) ?>">
                </div>

                <div class="form-group">
                    <label for="address">Default Delivery Address</label>
                    <textarea id="address" name="address" rows="2"><?= e($form['address']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="password">Password (min 6 chars) *</label>
                    <input id="password" type="password" name="password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirm Password *</label>
                    <input id="password_confirm" type="password" name="password_confirm" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <?= icon('user', 18) ?> <span>Create Account</span>
                </button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="<?= e(url('login.php')) ?>">Sign in</a>
            </p>
            <p class="auth-switch" style="margin-top:0.5rem;">
                <a href="<?= e(url('index.php')) ?>" class="muted">&larr; Back to Store</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
