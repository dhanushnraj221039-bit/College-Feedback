<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

if (current_student()) {
    redirect('/student/dashboard.php');
}

$error = '';
$loginInput = '';

if (is_post()) {
    verify_csrf();
    $loginInput = post_str('login_id');
    $password   = (string) ($_POST['password'] ?? '');

    if ($loginInput === '' || $password === '') {
        $error = 'Please enter your Roll Number (or Email) and Password.';
    } else {
        $stmt = get_db()->prepare(
            'SELECT s.id, s.roll_number, s.full_name, s.email, s.department_id, s.semester, s.academic_year,
                    s.password_hash, s.status, d.code AS department_code, d.name AS department_name
             FROM students s
             INNER JOIN departments d ON d.id = s.department_id
             WHERE s.roll_number = ? OR s.email = ?
             LIMIT 1'
        );
        $stmt->execute([$loginInput, $loginInput]);
        $student = $stmt->fetch();

        if (!$student || !password_verify($password, $student['password_hash'])) {
            $error = 'Invalid Roll Number / Email or Password.';
        } elseif ($student['status'] !== 'active') {
            $error = 'Your student account is currently inactive. Please contact the administrator.';
        } else {
            login_student($student);
            set_flash('success', 'Welcome back, ' . $student['full_name'] . '!');
            redirect('/student/dashboard.php');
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
  <title>Student Login | <?= e($collegeName) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-shell">
    <div class="auth-brand-panel">
      <div>
        <div class="auth-panel-badge">
          <?= svg_icon('graduation-cap') ?>
          <span>Student Feedback Portal</span>
        </div>
        <h1><?= e($collegeName) ?></h1>
        <p>Share constructive course &amp; faculty evaluations to help strengthen teaching excellence across every department.</p>

        <ul class="auth-highlights">
          <li><?= svg_icon('check-circle') ?> <span>Rate faculty across structured academic parameters (1–5)</span></li>
          <li><?= svg_icon('check-circle') ?> <span>One evaluation per subject &amp; faculty each feedback cycle</span></li>
          <li><?= svg_icon('check-circle') ?> <span>Instant submission confirmation &amp; tracking</span></li>
        </ul>
      </div>

      <div style="font-size:0.82rem;color:rgba(255,255,255,0.72);margin-top:28px;">
        Active Period: <strong style="color:#fff;"><?= e(get_active_feedback_period()) ?></strong>
      </div>
    </div>

    <div class="auth-form-panel">
      <div class="auth-form-header">
        <h2>Student Sign In</h2>
        <p>Use your university Roll Number or registered College Email.</p>
      </div>

      <?= render_flash() ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon"><?= svg_icon('alert-circle') ?></span>
          <div class="alert-body"><?= e($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(url('/student/login.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label class="form-label" for="login_id">Roll Number or Email <span class="required">*</span></label>
          <input type="text" id="login_id" name="login_id" class="form-control"
                 placeholder="e.g., 24CSE001" value="<?= e($loginInput) ?>" required autofocus>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password <span class="required">*</span></label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" class="form-control"
                   placeholder="Enter your password" required>
            <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">
              <?= svg_icon('eye') ?>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">
          <span>Login to Student Portal</span>
          <?= svg_icon('arrow-right') ?>
        </button>
      </form>

      <div class="demo-box">
        <strong>Demo Student Accounts (Password: <code>Student@123</code>)</strong>
        <div>CSE Sem 5: <code>24CSE001</code> (Aarav Mehta) &bull; ECE Sem 5: <code>24ECE001</code> (Rohan Verma)</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
          <button type="button" class="btn btn-outline-blue btn-sm"
                  data-fill-user="24CSE001" data-fill-pass="Student@123"
                  data-user-target="login_id" data-pass-target="password">
            Fill 24CSE001
          </button>
          <button type="button" class="btn btn-outline-blue btn-sm"
                  data-fill-user="24ECE001" data-fill-pass="Student@123"
                  data-user-target="login_id" data-pass-target="password">
            Fill 24ECE001
          </button>
        </div>
      </div>

      <div class="auth-footer-links">
        <a href="<?= e(url('/index.php')) ?>">&larr; Back to Home</a>
        <a href="<?= e(url('/admin/login.php')) ?>">Admin Login &rarr;</a>
      </div>
    </div>
  </div>
  <script src="<?= e(url('/assets/js/main.js')) ?>"></script>
</body>
</html>
