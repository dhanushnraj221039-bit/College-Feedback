<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

if (current_admin()) {
    redirect('/admin/dashboard.php');
}

$error = '';
$loginInput = '';

if (is_post()) {
    verify_csrf();
    $loginInput = post_str('login_id');
    $password   = (string) ($_POST['password'] ?? '');

    if ($loginInput === '' || $password === '') {
        $error = 'Please enter your Administrator Username (or Email) and Password.';
    } else {
        $stmt = get_db()->prepare(
            'SELECT id, full_name, username, email, password_hash, role
             FROM admins
             WHERE username = ? OR email = ?
             LIMIT 1'
        );
        $stmt->execute([$loginInput, $loginInput]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $error = 'Invalid Administrator credentials. Please verify your username and password.';
        } else {
            login_admin($admin);
            set_flash('success', 'Welcome to the Admin Control Center, ' . $admin['full_name'] . '.');
            redirect('/admin/dashboard.php');
        }
    }
}

$collegeName = get_college_name();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | <?= e($collegeName) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-shell">
    <div class="auth-brand-panel">
      <div>
        <div class="auth-panel-badge">
          <?= svg_icon('shield') ?>
          <span>Administrator Console</span>
        </div>
        <h1>Academic Feedback Management</h1>
        <p>Centralized governance portal for departments, students, faculty, courses, evaluation parameters, and institutional reports.</p>

        <ul class="auth-highlights">
          <li><?= svg_icon('check-circle') ?> <span>Full CRUD management across academic entities</span></li>
          <li><?= svg_icon('check-circle') ?> <span>Real-time faculty &amp; subject rating analytics</span></li>
          <li><?= svg_icon('check-circle') ?> <span>Print-ready and CSV exportable academic reports</span></li>
        </ul>
      </div>

      <div style="font-size:0.82rem;color:rgba(255,255,255,0.72);margin-top:28px;">
        Protected by PDO Prepared Statements &amp; Bcrypt Security
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-form-header">
        <h2>Administrator Sign In</h2>
        <p>Enter your admin username or institutional email address.</p>
      </div>

      <?= render_flash() ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon"><?= svg_icon('alert-circle') ?></span>
          <div class="alert-body"><?= e($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('/admin/login.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label class="form-label" for="admin_login_id">Username or Email <span class="required">*</span></label>
          <input type="text" id="admin_login_id" name="login_id" class="form-control"
                 placeholder="e.g., admin" value="<?= e($loginInput) ?>" required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="admin_password">Password <span class="required">*</span></label>
          <div class="password-wrap">
            <input type="password" id="admin_password" name="password" class="form-control"
                   placeholder="Enter administrator password" required>
            <button type="button" class="password-toggle" data-toggle-password="admin_password" aria-label="Show password">
              <?= svg_icon('eye') ?>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">
          <span>Sign In to Admin Dashboard</span>
          <?= svg_icon('arrow-right') ?>
        </button>
      </form>

      <div class="demo-box">
        <strong>Demo Administrator Credentials</strong>
        <div>Username: <code>admin</code> &bull; Password: <code>Admin@123</code></div>
        <button type="button" class="btn btn-outline-blue btn-sm demo-fill-btn"
                data-fill-user="admin" data-fill-pass="Admin@123"
                data-user-target="admin_login_id" data-pass-target="admin_password">
          Fill Demo Admin Credentials
        </button>
      </div>

      <div class="auth-footer-links">
        <a href="<?= e(url('/index.php')) ?>">&larr; Back to Home</a>
        <a href="<?= e(url('/student/login.php')) ?>">Student Login &rarr;</a>
      </div>
    </div>
  </div>
  <script src="<?= e(url('/assets/js/main.js')) ?>"></script>
</body>
</html>
