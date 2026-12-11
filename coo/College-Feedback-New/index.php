<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$collegeName = get_college_name();
$tagline     = get_college_tagline();
$period      = get_active_feedback_period();

$stats = ['departments' => 0, 'faculty' => 0, 'subjects' => 0, 'parameters' => 0];
try {
    $pdo = get_db();
    $stats['departments'] = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $stats['faculty']     = (int) $pdo->query("SELECT COUNT(*) FROM faculty WHERE status = 'active'")->fetchColumn();
    $stats['subjects']    = (int) $pdo->query("SELECT COUNT(*) FROM subjects WHERE status = 'active'")->fetchColumn();
    $stats['parameters']  = (int) $pdo->query('SELECT COUNT(*) FROM feedback_parameters WHERE is_active = 1')->fetchColumn();
} catch (Throwable $e) {
    // Allow landing page to render cleanly even prior to DB setup
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(APP_NAME) ?> | <?= e($collegeName) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body class="public-page">
  <header class="public-navbar">
    <div class="container public-nav-inner">
      <a href="<?= e(url('/index.php')) ?>" class="brand-lockup">
        <div class="brand-crest">
          <?= svg_icon('graduation-cap', 'icon-lg') ?>
        </div>
        <div>
          <div class="brand-name"><?= e($collegeName) ?></div>
          <div class="brand-sub"><?= e($tagline) ?></div>
        </div>
      </a>

      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <a href="<?= e(url('/student/login.php')) ?>" class="btn btn-outline-blue btn-sm">
          <?= svg_icon('users') ?> Student Login
        </a>
        <a href="<?= e(url('/admin/login.php')) ?>" class="btn btn-primary btn-sm">
          <?= svg_icon('shield') ?> Admin Login
        </a>
      </div>
    </div>
  </header>

  <main>
    <section class="hero-section">
      <div class="container hero-grid">
        <div>
          <div class="hero-pill">
            <?= svg_icon('calendar') ?>
            <span>Active Feedback Cycle: <?= e($period) ?></span>
          </div>

          <h1 class="hero-title">
            Elevate Teaching Quality Through <span>Structured Academic Feedback</span>
          </h1>

          <p class="hero-desc">
            A centralized, transparent, and secure college feedback platform connecting students and academic leadership to review course delivery, faculty mentorship, and departmental excellence.
          </p>

          <div class="hero-cta-group">
            <a href="<?= e(url('/student/login.php')) ?>" class="btn btn-primary btn-lg">
              <?= svg_icon('graduation-cap') ?>
              <span>Enter Student Portal</span>
              <?= svg_icon('arrow-right') ?>
            </a>
            <a href="<?= e(url('/admin/login.php')) ?>" class="btn btn-secondary btn-lg">
              <?= svg_icon('shield') ?>
              <span>Administrator Console</span>
            </a>
          </div>

          <div class="hero-metrics">
            <div>
              <div class="hero-metric-val"><?= $stats['departments'] ?></div>
              <div class="hero-metric-lbl">Academic Departments</div>
            </div>
            <div>
              <div class="hero-metric-val"><?= $stats['faculty'] ?></div>
              <div class="hero-metric-lbl">Active Faculty</div>
            </div>
            <div>
              <div class="hero-metric-val"><?= $stats['subjects'] ?></div>
              <div class="hero-metric-lbl">Courses Mapped</div>
            </div>
            <div>
              <div class="hero-metric-val"><?= $stats['parameters'] ?></div>
              <div class="hero-metric-lbl">Evaluation Criteria</div>
            </div>
          </div>
        </div>

        <div class="portal-cards">
          <div class="portal-card">
            <div class="portal-card-head">
              <div class="portal-icon"><?= svg_icon('graduation-cap', 'icon-lg') ?></div>
              <div>
                <h3>Student Feedback Portal</h3>
                <span class="badge badge-primary">Students</span>
              </div>
            </div>
            <p>
              Sign in with your Roll Number or College Email, select your semester subjects and faculty, submit 1–5 parameter ratings with optional comments, and receive instant confirmation.
            </p>
            <a href="<?= e(url('/student/login.php')) ?>" class="btn btn-outline-blue">
              <span>Sign In as Student</span>
              <?= svg_icon('arrow-right') ?>
            </a>
          </div>

          <div class="portal-card portal-card-admin">
            <div class="portal-card-head">
              <div class="portal-icon"><?= svg_icon('shield', 'icon-lg') ?></div>
              <div>
                <h3>Academic Administration Portal</h3>
                <span class="badge badge-info">Administrators</span>
              </div>
            </div>
            <p>
              Manage departments, students, faculty, subjects, and evaluation parameters. Analyze filtered faculty and subject feedback reports with print-ready academic summaries.
            </p>
            <a href="<?= e(url('/admin/login.php')) ?>" class="btn btn-primary">
              <span>Sign In as Admin</span>
              <?= svg_icon('arrow-right') ?>
            </a>
          </div>
        </div>
      </div>
    </section>

    <section class="features-strip">
      <div class="container features-grid">
        <div class="feature-box">
          <div class="feature-box-icon"><?= svg_icon('check-circle') ?></div>
          <h4>Duplicate-Protected Submissions</h4>
          <p>Enforces one evaluation per student, subject, and faculty within each active feedback period at both application and database levels.</p>
        </div>
        <div class="feature-box">
          <div class="feature-box-icon"><?= svg_icon('sliders') ?></div>
          <h4>Configurable Evaluation Parameters</h4>
          <p>Assess Subject Knowledge, Communication Skills, Teaching Method, Time Management, Doubt Clarification, and Overall Performance.</p>
        </div>
        <div class="feature-box">
          <div class="feature-box-icon"><?= svg_icon('printer') ?></div>
          <h4>Analytical &amp; Printable Reports</h4>
          <p>Filter average ratings and student comments by faculty, department, or subject, export CSV files, and print official academic reports.</p>
        </div>
      </div>
    </section>
  </main>

  <footer class="public-footer">
    <div class="container" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <span>&copy; <?= date('Y') ?> <?= e($collegeName) ?> &mdash; <?= e(APP_NAME) ?></span>
      <span>Built with Core PHP, PDO &amp; MySQL</span>
    </div>
  </footer>
  <script src="<?= e(url('/assets/js/main.js')) ?>"></script>
</body>
</html>
