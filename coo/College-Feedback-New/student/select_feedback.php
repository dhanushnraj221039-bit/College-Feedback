<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$student = require_student();
$pdo = get_db();
$activePeriod = get_active_feedback_period();

// Filters default to student's department & semester, with option to explore all
$deptFilter = isset($_GET['dept_id']) ? (int) $_GET['dept_id'] : (int) $student['department_id'];
$semFilter  = isset($_GET['semester']) ? (int) $_GET['semester'] : (int) $student['semester'];

$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY name ASC')->fetchAll();

// Build subject-faculty query safely with prepared parameters
$sql = 'SELECT sub.id AS subject_id, sub.subject_code, sub.subject_name, sub.semester, sub.credits,
               dept.id AS dept_id, dept.code AS dept_code, dept.name AS dept_name,
               fac.id AS faculty_id, fac.employee_id, fac.full_name AS faculty_name, fac.designation,
               fb.id AS feedback_id, fb.average_rating
        FROM subjects sub
        INNER JOIN departments dept ON dept.id = sub.department_id
        INNER JOIN faculty fac ON fac.id = sub.faculty_id
        LEFT JOIN feedback fb
          ON fb.subject_id = sub.id
         AND fb.faculty_id = sub.faculty_id
         AND fb.student_id = ?
         AND fb.feedback_period = ?
        WHERE sub.status = "active" AND fac.status = "active"';

$params = [$student['id'], $activePeriod];

if ($deptFilter > 0) {
    $sql .= ' AND sub.department_id = ?';
    $params[] = $deptFilter;
}
if ($semFilter > 0) {
    $sql .= ' AND sub.semester = ?';
    $params[] = $semFilter;
}

$sql .= ' ORDER BY sub.semester ASC, sub.subject_code ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

$pageTitle = 'Select Subject & Faculty';
require __DIR__ . '/../includes/student_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('clipboard') ?> Subject &amp; Faculty Selection</h2>
      <p class="card-subtitle">Choose a subject and its assigned faculty member to submit feedback for <strong><?= e($activePeriod) ?></strong>.</p>
    </div>
    <a href="<?= e(url('/student/dashboard.php')) ?>" class="btn btn-secondary btn-sm">
      <?= svg_icon('arrow-left') ?> Back to Dashboard
    </a>
  </div>

  <div class="card-body" style="border-bottom:1px solid var(--border);background:#f8fbff;">
    <form method="GET" action="<?= e(url('/student/select_feedback.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="dept_id">Department</label>
        <select name="dept_id" id="dept_id" class="form-control">
          <option value="0" <?= $deptFilter === 0 ? 'selected' : '' ?>>All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $deptFilter === (int) $d['id'] ? 'selected' : '' ?>>
              <?= e($d['code'] . ' - ' . $d['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:210px;">
        <label class="form-label" for="semester">Semester</label>
        <select name="semester" id="semester" class="form-control">
          <option value="0" <?= $semFilter === 0 ? 'selected' : '' ?>>All Semesters</option>
          <?php for ($s = 1; $s <= 8; $s++): ?>
            <option value="<?= $s ?>" <?= $semFilter === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('filter') ?> Filter Subjects
        </button>
        <a href="<?= e(url('/student/select_feedback.php?dept_id=0&semester=0')) ?>" class="btn btn-secondary">
          Show All
        </a>
      </div>
    </form>
  </div>

  <div class="card-body">
    <!-- Quick Dropdown Selector for Direct Selection -->
    <?php
    $pendingOptions = array_filter($subjects, static fn($s) => empty($s['feedback_id']));
    ?>
    <?php if (!empty($pendingOptions)): ?>
      <form method="GET" action="<?= e(url('/student/feedback_form.php')) ?>"
            style="padding:16px 20px;border:1px solid var(--border-blue);background:var(--blue-50);border-radius:12px;margin-bottom:24px;display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;">
        <div style="flex:1;min-width:260px;">
          <label class="form-label" for="quick_subject_id">Quick Select Subject &amp; Faculty</label>
          <select name="subject_id" id="quick_subject_id" class="form-control" required>
            <option value="">-- Choose Pending Subject &amp; Faculty --</option>
            <?php foreach ($pendingOptions as $opt): ?>
              <option value="<?= (int) $opt['subject_id'] ?>">
                <?= e($opt['subject_code'] . ' : ' . $opt['subject_name'] . ' — ' . $opt['faculty_name'] . ' (' . $opt['designation'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">
          <span>Open Feedback Form</span>
          <?= svg_icon('arrow-right') ?>
        </button>
      </form>
    <?php endif; ?>

    <?php if (empty($subjects)): ?>
      <div class="empty-state">
        <?= svg_icon('book-open') ?>
        <p>No active subjects matched your selected Department and Semester filter.</p>
        <a href="<?= e(url('/student/select_feedback.php?dept_id=0&semester=0')) ?>" class="btn btn-outline-blue btn-sm">
          View All Available Subjects
        </a>
      </div>
    <?php else: ?>
      <div class="subject-cards-grid">
        <?php foreach ($subjects as $sub): ?>
          <?php $alreadySubmitted = !empty($sub['feedback_id']); ?>
          <div class="subject-card" style="<?= $alreadySubmitted ? 'background:#f8fafc;' : '' ?>">
            <div>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
                <span class="badge badge-primary"><?= e($sub['subject_code']) ?> &bull; Sem <?= (int) $sub['semester'] ?></span>
                <?php if ($alreadySubmitted): ?>
                  <span class="badge badge-success"><?= svg_icon('check-circle') ?> Submitted</span>
                <?php else: ?>
                  <span class="badge badge-warning">Pending</span>
                <?php endif; ?>
              </div>

              <h3 style="font-size:1.05rem;color:var(--navy-900);margin:0 0 6px;"><?= e($sub['subject_name']) ?></h3>
              <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:14px;">
                <?= e($sub['dept_name']) ?> &bull; <?= (int) $sub['credits'] ?> Credits
              </div>

              <div style="padding:12px;background:var(--blue-50);border-radius:10px;border:1px solid var(--blue-100);">
                <div style="font-size:0.74rem;text-transform:uppercase;letter-spacing:.04em;color:var(--blue-700);font-weight:700;">
                  Assigned Faculty
                </div>
                <div style="font-weight:700;color:var(--navy-900);margin-top:2px;">
                  <?= e($sub['faculty_name']) ?>
                </div>
                <div style="font-size:0.8rem;color:var(--text-sub);">
                  <?= e($sub['designation']) ?> &bull; ID: <?= e($sub['employee_id']) ?>
                </div>
              </div>
            </div>

            <div style="padding-top:6px;">
              <?php if ($alreadySubmitted): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                  <span style="font-size:0.82rem;color:var(--success);font-weight:600;">
                    Rated <?= number_format((float) $sub['average_rating'], 2) ?> / 5
                  </span>
                  <a href="<?= e(url('/student/confirmation.php?id=' . (int) $sub['feedback_id'])) ?>" class="btn btn-secondary btn-sm">
                    <?= svg_icon('eye') ?> View Confirmation
                  </a>
                </div>
              <?php else: ?>
                <a href="<?= e(url('/student/feedback_form.php?subject_id=' . (int) $sub['subject_id'])) ?>" class="btn btn-primary" style="width:100%;">
                  <span>Evaluate Faculty</span>
                  <?= svg_icon('arrow-right') ?>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/student_layout_end.php'; ?>
