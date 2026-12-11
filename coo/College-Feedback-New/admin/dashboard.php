<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$counts = [
    'students'    => (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'faculty'     => (int) $pdo->query('SELECT COUNT(*) FROM faculty')->fetchColumn(),
    'subjects'    => (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'feedback'    => (int) $pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn(),
    'departments' => (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn(),
    'parameters'  => (int) $pdo->query('SELECT COUNT(*) FROM feedback_parameters WHERE is_active = 1')->fetchColumn(),
];

$avgRow = $pdo->query('SELECT AVG(average_rating) AS overall_avg, SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END) AS demo_count FROM feedback')->fetch();
$overallAvg = $avgRow['overall_avg'] !== null ? (float) $avgRow['overall_avg'] : 0.0;
$demoCount  = (int) ($avgRow['demo_count'] ?? 0);

// Top Faculty Ratings Overview
$facultyRatings = $pdo->query(
    'SELECT f.id, f.full_name, f.designation, d.code AS dept_code,
            COUNT(fb.id) AS total_reviews,
            COALESCE(ROUND(AVG(fb.average_rating), 2), 0) AS avg_score
     FROM faculty f
     INNER JOIN departments d ON d.id = f.department_id
     LEFT JOIN feedback fb ON fb.faculty_id = f.id
     GROUP BY f.id, f.full_name, f.designation, d.code
     ORDER BY avg_score DESC, total_reviews DESC, f.full_name ASC
     LIMIT 6'
)->fetchAll();

// Parameter Averages
$paramStats = $pdo->query(
    'SELECT fp.title, COUNT(fr.id) AS response_count,
            COALESCE(ROUND(AVG(fr.rating), 2), 0) AS avg_rating
     FROM feedback_parameters fp
     LEFT JOIN feedback_responses fr ON fr.parameter_id = fp.id
     WHERE fp.is_active = 1
     GROUP BY fp.id, fp.title, fp.display_order
     ORDER BY fp.display_order ASC, fp.id ASC'
)->fetchAll();

// Recent Feedback Submissions
$recentFeedback = $pdo->query(
    'SELECT fb.id, fb.average_rating, fb.feedback_period, fb.is_demo, fb.submitted_at,
            st.roll_number, st.full_name AS student_name,
            sub.subject_code, sub.subject_name,
            fac.full_name AS faculty_name
     FROM feedback fb
     INNER JOIN students st ON st.id = fb.student_id
     INNER JOIN subjects sub ON sub.id = fb.subject_id
     INNER JOIN faculty fac ON fac.id = fb.faculty_id
     ORDER BY fb.submitted_at DESC, fb.id DESC
     LIMIT 6'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="stats-grid">
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Students</div>
      <div class="stat-value"><?= $counts['students'] ?></div>
      <div class="stat-sub">Across <?= $counts['departments'] ?> departments</div>
    </div>
    <div class="stat-icon"><?= svg_icon('users', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-indigo">
    <div>
      <div class="stat-label">Total Faculty</div>
      <div class="stat-value"><?= $counts['faculty'] ?></div>
      <div class="stat-sub">Teaching staff registered</div>
    </div>
    <div class="stat-icon"><?= svg_icon('user-check', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-amber">
    <div>
      <div class="stat-label">Total Subjects</div>
      <div class="stat-value"><?= $counts['subjects'] ?></div>
      <div class="stat-sub"><?= $counts['parameters'] ?> active parameters</div>
    </div>
    <div class="stat-icon"><?= svg_icon('book-open', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-green">
    <div>
      <div class="stat-label">Submitted Feedback</div>
      <div class="stat-value"><?= $counts['feedback'] ?></div>
      <div class="stat-sub">Avg Score: <strong><?= number_format($overallAvg, 2) ?> / 5.00</strong></div>
    </div>
    <div class="stat-icon"><?= svg_icon('message-square', 'icon-lg') ?></div>
  </div>
</div>

<?php if ($demoCount > 0): ?>
  <div class="alert alert-info">
    <span class="alert-icon"><?= svg_icon('info') ?></span>
    <div class="alert-body">
      <strong>Prototype Notice:</strong> <?= $demoCount ?> pre-loaded feedback submission(s) are explicitly labeled <span class="badge badge-demo">Demo Sample</span> so you can inspect analytics immediately. Live student submissions appear without this tag.
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('dashboard') ?> Quick Academic Actions</h2>
      <p class="card-subtitle">Manage institution records or jump directly to feedback reports.</p>
    </div>
  </div>
  <div class="card-body" style="display:flex;flex-wrap:wrap;gap:12px;">
    <a href="<?= e(url('/admin/departments.php')) ?>" class="btn btn-outline-blue"><?= svg_icon('building') ?> Manage Departments</a>
    <a href="<?= e(url('/admin/students.php')) ?>" class="btn btn-outline-blue"><?= svg_icon('users') ?> Manage Students</a>
    <a href="<?= e(url('/admin/faculty.php')) ?>" class="btn btn-outline-blue"><?= svg_icon('user-check') ?> Manage Faculty</a>
    <a href="<?= e(url('/admin/subjects.php')) ?>" class="btn btn-outline-blue"><?= svg_icon('book-open') ?> Manage Subjects</a>
    <a href="<?= e(url('/admin/parameters.php')) ?>" class="btn btn-outline-blue"><?= svg_icon('sliders') ?> Parameters &amp; Period</a>
    <a href="<?= e(url('/admin/reports.php')) ?>" class="btn btn-primary"><?= svg_icon('bar-chart') ?> View &amp; Print Reports</a>
  </div>
</div>

<div class="dashboard-grid-2">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title"><?= svg_icon('award') ?> Faculty Rating Overview</h3>
        <p class="card-subtitle">Average feedback performance across active faculty.</p>
      </div>
      <a href="<?= e(url('/admin/reports.php')) ?>" class="btn btn-secondary btn-sm">Full Report</a>
    </div>
    <div class="card-body">
      <?php if (empty($facultyRatings)): ?>
        <div class="empty-state"><p>No faculty members registered yet.</p></div>
      <?php else: ?>
        <div style="display:grid;gap:16px;">
          <?php foreach ($facultyRatings as $f): ?>
            <?php $pct = ((float) $f['avg_score'] / 5) * 100; ?>
            <div>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:5px;">
                <div>
                  <strong style="color:var(--navy-900);"><?= e($f['full_name']) ?></strong>
                  <span class="badge badge-muted" style="margin-left:6px;"><?= e($f['dept_code']) ?></span>
                </div>
                <div style="font-size:0.86rem;font-weight:700;color:var(--blue-700);">
                  <?= (int) $f['total_reviews'] > 0 ? number_format((float) $f['avg_score'], 2) . ' / 5.00 (' . (int) $f['total_reviews'] . ')' : 'No reviews yet' ?>
                </div>
              </div>
              <div class="progress-track">
                <div class="progress-fill <?= (float) $f['avg_score'] >= 4.2 ? 'success' : '' ?>" style="width:<?= number_format($pct, 1) ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title"><?= svg_icon('sliders') ?> Parameter-wise Averages</h3>
        <p class="card-subtitle">Institution scores across evaluation criteria.</p>
      </div>
      <a href="<?= e(url('/admin/parameters.php')) ?>" class="btn btn-secondary btn-sm">Configure</a>
    </div>
    <div class="card-body">
      <?php if (empty($paramStats)): ?>
        <div class="empty-state"><p>No active evaluation parameters.</p></div>
      <?php else: ?>
        <div style="display:grid;gap:15px;">
          <?php foreach ($paramStats as $ps): ?>
            <?php $pct = ((float) $ps['avg_rating'] / 5) * 100; ?>
            <div>
              <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:0.9rem;">
                <span style="font-weight:600;color:var(--navy-900);"><?= e($ps['title']) ?></span>
                <span style="font-weight:700;color:var(--navy-900);">
                  <?= (int) $ps['response_count'] > 0 ? number_format((float) $ps['avg_rating'], 2) . ' / 5' : '—' ?>
                </span>
              </div>
              <div class="progress-track">
                <div class="progress-fill" style="width:<?= number_format($pct, 1) ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('message-square') ?> Recent Feedback Submissions</h3>
      <p class="card-subtitle">Latest faculty evaluations stored in MySQL.</p>
    </div>
    <a href="<?= e(url('/admin/feedback_list.php')) ?>" class="btn btn-outline-blue btn-sm">View All Feedback</a>
  </div>

  <?php if (empty($recentFeedback)): ?>
    <div class="empty-state">
      <?= svg_icon('message-square') ?>
      <p>No feedback submissions recorded yet.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Student</th>
            <th>Subject</th>
            <th>Faculty</th>
            <th>Period</th>
            <th>Avg Rating</th>
            <th>Origin</th>
            <th>Submitted</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentFeedback as $fb): ?>
            <tr>
              <td><span class="badge badge-primary">#FB-<?= str_pad((string) $fb['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
              <td>
                <strong><?= e($fb['student_name']) ?></strong>
                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($fb['roll_number']) ?></div>
              </td>
              <td><strong><?= e($fb['subject_code']) ?></strong> &mdash; <?= e($fb['subject_name']) ?></td>
              <td><?= e($fb['faculty_name']) ?></td>
              <td><?= e($fb['feedback_period']) ?></td>
              <td><?= render_stars((float) $fb['average_rating']) ?></td>
              <td>
                <?php if ((int) $fb['is_demo'] === 1): ?>
                  <span class="badge badge-demo">Demo Sample</span>
                <?php else: ?>
                  <span class="badge badge-success">Live Student</span>
                <?php endif; ?>
              </td>
              <td><?= e(format_datetime($fb['submitted_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_layout_end.php'; ?>
