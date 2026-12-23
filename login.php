<?php
/**
 * Astha Grocery - User Login
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$email = '';

if (is_post()) {
    require_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $lockRemaining = login_lockout_remaining($email);

    if ($lockRemaining > 0) {
        $mins = (int)ceil($lockRemaining / 60);
        $errors[] = 'Too many failed attempts. Please wait ' . $mins . ' minute(s) before trying again.';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            login_record_failure($email);
            $afterLock = login_lockout_remaining($email);
            if ($afterLock > 0) {
                $mins = (int)ceil($afterLock / 60);
                $errors[] = 'Too many failed attempts. Account sign-in locked for ' . $mins . ' minute(s).';
            } else {
                $errors[] = 'Invalid email or password.';
            }
        } else {
            login_user($user);
            flash_set('success', 'Welcome back, ' . $user['name'] . '!');
            $intended = (string)($_SESSION['intended_url'] ?? '');
            unset($_SESSION['intended_url']);

            if ($intended !== '') {
                redirect($intended);
            }
            redirect(($user['role'] ?? '') === 'admin' ? 'admin/index.php' : 'index.php');
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="card auth-card">
            <h1>Sign In</h1>
            <p class="muted">Access your cart, order history, and fast checkout.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?= e(url('login.php')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input id="email" type="email" name="email" value="<?= e($email) ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <?= icon('login', 18) ?> <span>Sign In</span>
                </button>
            </form>

            <p class="auth-switch">
                New to Astha Grocery? <a href="<?= e(url('register.php')) ?>">Create an account</a>
            </p>
            <p class="auth-switch" style="margin-top:0.5rem;">
                <a href="<?= e(url('index.php')) ?>" class="muted">&larr; Back to Store</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
