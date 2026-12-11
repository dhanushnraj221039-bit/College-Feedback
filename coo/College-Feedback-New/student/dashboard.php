<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$student = require_student();
$pdo = get_db();
$activePeriod = get_active_feedback_period();

// Subjects assigned to student's department and semester + submission status
$stmt = $pdo->prepare(
    'SELECT sub.id AS subject_id, sub.subject_code, sub.subject_name, sub.semester, sub.credits,
            fac.id AS faculty_id, fac.full_name AS faculty_name, fac.designation,
            dept.code AS dept_code,
            fb.id AS feedback_id, fb.average_rating, fb.submitted_at
     FROM subjects sub
     INNER JOIN faculty fac ON fac.id = sub.faculty_id
     INNER JOIN departments dept ON dept.id = sub.department_id
     LEFT JOIN feedback fb
       ON fb.subject_id = sub.id
      AND fb.faculty_id = sub.faculty_id
      AND fb.student_id = ?
      AND fb.feedback_period = ?
     WHERE sub.department_id = ? AND sub.semester = ? AND sub.status = "active"
     ORDER BY sub.subject_code ASC'
);
$stmt->execute([$student['id'], $activePeriod, $student['department_id'], $student['semester']]);
$mySubjects = $stmt->fetchAll();

// All feedback submitted by this student in active period (even cross-semester electives)
$subStmt = $pdo->prepare(
    'SELECT fb.id, fb.average_rating, fb.submitted_at, fb.feedback_period,
            sub.subject_code, sub.subject_name, fac.full_name AS faculty_name
     FROM feedback fb
     INNER JOIN subjects sub ON sub.id = fb.subject_id
     INNER JOIN faculty fac ON fac.id = fb.faculty_id
     WHERE fb.student_id = ? AND fb.feedback_period = ?
     ORDER BY fb.submitted_at DESC'
);
$subStmt->execute([$student['id'], $activePeriod]);
$submittedList = $subStmt->fetchAll();

$totalAssigned  = count($mySubjects);
$submittedCount = count(array_filter($mySubjects, static fn($row) => !empty($row['feedback_id'])));
$pendingCount   = max(0, $totalAssigned - $submittedCount);
$completionPct  = $totalAssigned > 0 ? (int) round(($submittedCount / $totalAssigned) * 100) : 0;

$pageTitle = 'Student Dashboard';
require __DIR__ . '/../includes/student_layout_start.php';
?>

<div class="card" style="background:linear-gradient(135deg,#0f2952 0%,#1d4ed8 100%);color:#fff;border:none;">
  <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:20px;">
    <div>
      <div style="font-size:0.84rem;color:rgba(255,255,255,0.8);margin-bottom:4px;">
        Student Dashboard &bull; <?= e($student['department_name']) ?> (Semester <?= (int) $student['semester'] ?>)
      </div>
      <h2 style="margin:0 0 6px;font-size:1.6rem;">Welcome, <?= e($student['full_name']) ?></h2>
      <p style="margin:0;color:rgba(255,255,255,0.86);font-size:0.93rem;">
        Roll Number: <strong><?= e($student['roll_number']) ?></strong> &bull; Active Period: <strong><?= e($activePeriod) ?></strong>
      </p>
    </div>
    <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn" style="background:#ffffff;color:#1e3a8a;">
      <?= svg_icon('clipboard') ?>
      <span>Select Subject &amp; Faculty</span>
      <?= svg_icon('arrow-right') ?>
    </a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div>
      <div class="stat-label">Semester Subjects</div>
      <div class="stat-value"><?= $totalAssigned ?></div>
      <div class="stat-sub"><?= e($student['department_code']) ?> Semester <?= (int) $student['semester'] ?></div>
    </div>
    <div class="stat-icon"><?= svg_icon('book-open', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-green">
    <div>
      <div class="stat-label">Submitted Feedback</div>
      <div class="stat-value"><?= $submittedCount ?></div>
      <div class="stat-sub">Recorded for current cycle</div>
    </div>
    <div class="stat-icon"><?= svg_icon('check-circle', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-amber">
    <div>
      <div class="stat-label">Pending Evaluations</div>
      <div class="stat-value"><?= $pendingCount ?></div>
      <div class="stat-sub"><?= $pendingCount === 0 && $totalAssigned > 0 ? 'All completed!' : 'Awaiting your review' ?></div>
    </div>
    <div class="stat-icon"><?= svg_icon('clipboard', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-indigo">
    <div style="flex:1;">
      <div class="stat-label">Completion Progress</div>
      <div class="stat-value"><?= $completionPct ?>%</div>
      <div class="progress-track" style="margin-top:8px;">
        <div class="progress-fill <?= $completionPct === 100 ? 'success' : '' ?>" style="width:<?= $completionPct ?>%;"></div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('book-open') ?> Your Semester Subjects &amp; Faculty</h3>
      <p class="card-subtitle">Submit one evaluation per subject and faculty for <strong><?= e($activePeriod) ?></strong>.</p>
    </div>
    <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-outline-blue btn-sm">
      Browse All Subjects
    </a>
  </div>

  <?php if (empty($mySubjects)): ?>
    <div class="empty-state">
      <?= svg_icon('book-open') ?>
      <p>No active subjects found for <?= e($student['department_code']) ?> Semester <?= (int) $student['semester'] ?>.</p>
      <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-primary btn-sm">Browse Other Subjects</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Subject Code</th>
            <th>Subject Name</th>
            <th>Assigned Faculty</th>
            <th>Credits</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($mySubjects as $row): ?>
            <tr>
              <td><strong><?= e($row['subject_code']) ?></strong></td>
              <td><?= e($row['subject_name']) ?></td>
              <td>
                <div style="font-weight:600;"><?= e($row['faculty_name']) ?></div>
                <div style="font-size:0.79rem;color:var(--text-muted);"><?= e($row['designation']) ?></div>
              </td>
              <td><?= (int) $row['credits'] ?> Credits</td>
              <td>
                <?php if (!empty($row['feedback_id'])): ?>
                  <span class="badge badge-success"><?= svg_icon('check-circle') ?> Submitted</span>
                <?php else: ?>
                  <span class="badge badge-warning">Pending</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($row['feedback_id'])): ?>
                  <a href="<?= e(url('/student/confirmation.php?id=' . (int) $row['feedback_id'])) ?>" class="btn btn-secondary btn-sm">
                    <?= svg_icon('eye') ?> View Receipt
                  </a>
                <?php else: ?>
                  <a href="<?= e(url('/student/feedback_form.php?subject_id=' . (int) $row['subject_id'])) ?>" class="btn btn-primary btn-sm">
                    Give Feedback <?= svg_icon('arrow-right') ?>
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('check-circle') ?> Your Submitted Evaluations (<?= e($activePeriod) ?>)</h3>
      <p class="card-subtitle">History of your feedback receipts for the active academic cycle.</p>
    </div>
  </div>

  <?php if (empty($submittedList)): ?>
    <div class="empty-state">
      <?= svg_icon('message-square') ?>
      <p>You have not submitted any feedback in this cycle yet.</p>
      <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-primary btn-sm">Start Your First Evaluation</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Receipt ID</th>
            <th>Subject</th>
            <th>Faculty</th>
            <th>Avg Rating</th>
            <th>Submitted On</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($submittedList as $item): ?>
            <tr>
              <td><span class="badge badge-primary">#FB-<?= str_pad((string) $item['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
              <td><strong><?= e($item['subject_code']) ?></strong> &mdash; <?= e($item['subject_name']) ?></td>
              <td><?= e($item['faculty_name']) ?></td>
              <td><?= render_stars((float) $item['average_rating']) ?></td>
              <td><?= e(format_datetime($item['submitted_at'])) ?></td>
              <td>
                <a href="<?= e(url('/student/confirmation.php?id=' . (int) $item['id'])) ?>" class="btn btn-outline-blue btn-sm">
                  View Confirmation
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/student_layout_end.php'; ?>
