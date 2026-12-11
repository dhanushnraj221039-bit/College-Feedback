<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$error = '';

if (is_post()) {
    verify_csrf();
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword     = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        $error = 'All password fields are required.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation password do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$admin['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            $error = 'Your current password is incorrect.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $upd = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $upd->execute([$newHash, $admin['id']]);
            set_flash('success', 'Administrator password updated successfully.');
            redirect('/admin/change_password.php');
        }
    }
}

$pageTitle = 'Change Password';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="card" style="max-width:600px;">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('lock') ?> Update Administrator Password</h2>
      <p class="card-subtitle">Signed in as <strong><?= e($admin['username']) ?></strong> (<?= e($admin['email']) ?>).</p>
    </div>
  </div>
  <div class="card-body">
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <span class="alert-icon"><?= svg_icon('alert-circle') ?></span>
        <div class="alert-body"><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('/admin/change_password.php')) ?>">
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="current_password">Current Password <span class="required">*</span></label>
        <div class="password-wrap">
          <input type="password" id="current_password" name="current_password" class="form-control" required>
          <button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Show password">
            <?= svg_icon('eye') ?>
          </button>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="new_password">New Password <span class="required">*</span></label>
        <div class="password-wrap">
          <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
          <button type="button" class="password-toggle" data-toggle-password="new_password" aria-label="Show password">
            <?= svg_icon('eye') ?>
          </button>
        </div>
        <span class="form-help">Minimum 6 characters; use a mix of letters, numbers, and symbols.</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="confirm_password">Confirm New Password <span class="required">*</span></label>
        <div class="password-wrap">
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
          <button type="button" class="password-toggle" data-toggle-password="confirm_password" aria-label="Show password">
            <?= svg_icon('eye') ?>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary">
        <?= svg_icon('check-circle') ?> Update Password
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/admin_layout_end.php'; ?>
