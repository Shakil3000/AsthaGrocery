<?php
/**
 * Astha Grocery - Customer Profile & Password Management
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = require_login('profile.php');
$errors = [];
$passwordErrors = [];

$form = [
    'name'    => (string)($user['name'] ?? ''),
    'phone'   => (string)($user['phone'] ?? ''),
    'address' => (string)($user['address'] ?? ''),
];

if (is_post()) {
    require_csrf();
    $action = (string)($_POST['action'] ?? 'profile');

    if ($action === 'profile') {
        $form['name'] = trim((string)($_POST['name'] ?? ''));
        $form['phone'] = trim((string)($_POST['phone'] ?? ''));
        $form['address'] = trim((string)($_POST['address'] ?? ''));

        if (mb_strlen($form['name']) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if ($form['phone'] !== '') {
            $normalized = preg_replace('/[\s\-]+/', '', $form['phone']) ?? '';
            if (!preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', $normalized)) {
                $errors[] = 'Please enter a valid Bangladeshi phone number (e.g. 01XXXXXXXXX).';
            }
        }

        if (empty($errors)) {
            $stmt = db()->prepare(
                'UPDATE users SET name = :name, phone = :phone, address = :address WHERE id = :id'
            );
            $stmt->execute([
                'name'    => $form['name'],
                'phone'   => $form['phone'] !== '' ? $form['phone'] : null,
                'address' => $form['address'] !== '' ? $form['address'] : null,
                'id'      => (int)$user['id'],
            ]);
            flash_set('success', 'Your profile details have been updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '') {
            $passwordErrors[] = 'Please enter both your current and new password.';
        } elseif (strlen($newPassword) < 6) {
            $passwordErrors[] = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordErrors[] = 'New passwords do not match.';
        } else {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => (int)$user['id']]);
            $hash = (string)$stmt->fetchColumn();

            if (!$hash || !password_verify($currentPassword, $hash)) {
                $passwordErrors[] = 'Your current password is incorrect.';
            } else {
                $upd = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $upd->execute([
                    'hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id'   => (int)$user['id'],
                ]);
                session_regenerate_id(true);
                flash_set('success', 'Password changed successfully.');
                redirect('profile.php');
            }
        }
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h1>My Profile</h1>
                <p class="muted" style="margin:0.2rem 0 0;font-size:0.9rem;">Manage your delivery details and account password.</p>
            </div>
            <a href="<?= e(url('orders.php')) ?>" class="btn btn-outline btn-sm">&larr; My Orders</a>
        </div>

        <div class="info-grid">
            <form action="<?= e(url('profile.php')) ?>" method="post" class="card form-card">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <h2>Delivery &amp; Contact Details</h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="profile-email">Email Address</label>
                    <input id="profile-email" type="email" value="<?= e((string)$user['email']) ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="profile-name">Full Name *</label>
                    <input id="profile-name" type="text" name="name" value="<?= e($form['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="profile-phone">Phone Number</label>
                    <input id="profile-phone" type="tel" name="phone" placeholder="01XXXXXXXXX" value="<?= e($form['phone']) ?>">
                </div>

                <div class="form-group">
                    <label for="profile-address">Default Delivery Address</label>
                    <textarea id="profile-address" name="address" rows="3" placeholder="House, road, area, city"><?= e($form['address']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Profile</button>
            </form>

            <form action="<?= e(url('profile.php')) ?>" method="post" class="card form-card">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <h2>Change Password</h2>

                <?php if (!empty($passwordErrors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($passwordErrors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="current-password">Current Password *</label>
                    <input id="current-password" type="password" name="current_password" required>
                </div>

                <div class="form-group">
                    <label for="new-password">New Password (min 6 chars) *</label>
                    <input id="new-password" type="password" name="new_password" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirm New Password *</label>
                    <input id="confirm-password" type="password" name="confirm_password" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-outline">Update Password</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
