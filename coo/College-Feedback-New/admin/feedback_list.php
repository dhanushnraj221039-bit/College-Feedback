<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id !== null) {
            $del = $pdo->prepare('DELETE FROM feedback WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Feedback submission deleted.');
        }
        redirect('/admin/feedback_list.php');
    }
}

// View single detailed feedback record
$viewRecord = null;
$viewResponses = [];
$viewId = validate_int_range($_GET['view'] ?? null, 1, 999999999);
if ($viewId !== null) {
    $vStmt = $pdo->prepare(
        'SELECT fb.*, st.roll_number, st.full_name AS student_name, st.semester AS student_semester,
                sub.subject_code, sub.subject_name, dept.code AS dept_code, dept.name AS dept_name,
                fac.full_name AS faculty_name, fac.designation, fac.employee_id
         FROM feedback fb
         INNER JOIN students st ON st.id = fb.student_id
         INNER JOIN subjects sub ON sub.id = fb.subject_id
         INNER JOIN departments dept ON dept.id = sub.department_id
         INNER JOIN faculty fac ON fac.id = fb.faculty_id
         WHERE fb.id = ? LIMIT 1'
    );
    $vStmt->execute([$viewId]);
    $viewRecord = $vStmt->fetch() ?: null;

    if ($viewRecord) {
        $rStmt = $pdo->prepare(
            'SELECT fp.title, fp.description, fr.rating
             FROM feedback_responses fr
             INNER JOIN feedback_parameters fp ON fp.id = fr.parameter_id
             WHERE fr.feedback_id = ?
             ORDER BY fp.display_order ASC, fp.id ASC'
        );
        $rStmt->execute([$viewId]);
        $viewResponses = $rStmt->fetchAll();
    }
}

// Filter dropdown options
$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY code ASC')->fetchAll();
$facultyList = $pdo->query('SELECT id, full_name FROM faculty ORDER BY full_name ASC')->fetchAll();
$subjectList = $pdo->query('SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC')->fetchAll();
$periods     = $pdo->query('SELECT DISTINCT feedback_period FROM feedback ORDER BY feedback_period DESC')->fetchAll(PDO::FETCH_COLUMN);

$filterDept    = validate_int_range($_GET['dept_id'] ?? null, 1, 999999999) ?? 0;
$filterFaculty = validate_int_range($_GET['faculty_id'] ?? null, 1, 999999999) ?? 0;
$filterSubject = validate_int_range($_GET['subject_id'] ?? null, 1, 999999999) ?? 0;
$filterPeriod  = get_str('period');
$filterOrigin  = get_str('origin', 'all');
$search        = get_str('q');

$sql = 'SELECT fb.*, st.roll_number, st.full_name AS student_name,
               sub.subject_code, sub.subject_name, dept.code AS dept_code,
               fac.full_name AS faculty_name, fac.designation
        FROM feedback fb
        INNER JOIN students st ON st.id = fb.student_id
        INNER JOIN subjects sub ON sub.id = fb.subject_id
        INNER JOIN departments dept ON dept.id = sub.department_id
        INNER JOIN faculty fac ON fac.id = fb.faculty_id
        WHERE 1=1';
$params = [];

if ($filterDept > 0) {
    $sql .= ' AND sub.department_id = ?';
    $params[] = $filterDept;
}
if ($filterFaculty > 0) {
    $sql .= ' AND fb.faculty_id = ?';
    $params[] = $filterFaculty;
}
if ($filterSubject > 0) {
    $sql .= ' AND fb.subject_id = ?';
    $params[] = $filterSubject;
}
if ($filterPeriod !== '') {
    $sql .= ' AND fb.feedback_period = ?';
    $params[] = $filterPeriod;
}
if ($filterOrigin === 'live') {
    $sql .= ' AND fb.is_demo = 0';
} elseif ($filterOrigin === 'demo') {
    $sql .= ' AND fb.is_demo = 1';
}
if ($search !== '') {
    $sql .= ' AND (st.roll_number LIKE ? OR st.full_name LIKE ? OR fb.comments LIKE ? OR sub.subject_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY fb.submitted_at DESC, fb.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$feedbackRows = $stmt->fetchAll();

$pageTitle = 'Submitted Feedback';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<?php if ($viewRecord): ?>
  <div class="card" style="border-color:var(--blue-400);box-shadow:var(--shadow-md);">
    <div class="card-header" style="background:var(--blue-50);">
      <div>
        <h2 class="card-title">
          <?= svg_icon('eye') ?>
          Feedback Inspection #FB-<?= str_pad((string) $viewRecord['id'], 4, '0', STR_PAD_LEFT) ?>
          <?php if ((int) $viewRecord['is_demo'] === 1): ?>
            <span class="badge badge-demo">Demo Sample</span>
          <?php else: ?>
            <span class="badge badge-success">Live Submission</span>
          <?php endif; ?>
        </h2>
        <p class="card-subtitle">Submitted on <?= e(format_datetime($viewRecord['submitted_at'])) ?> &bull; <?= e($viewRecord['feedback_period']) ?></p>
      </div>
      <a href="<?= e(url('/admin/feedback_list.php')) ?>" class="btn btn-secondary btn-sm">Close Details</a>
    </div>
    <div class="card-body">
      <div class="form-grid-3" style="margin-bottom:20px;">
        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Student</div>
          <div style="font-weight:700;"><?= e($viewRecord['student_name']) ?></div>
          <div style="font-size:0.84rem;color:var(--text-sub);"><?= e($viewRecord['roll_number']) ?> &bull; Sem <?= (int) $viewRecord['student_semester'] ?></div>
        </div>
        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Subject &amp; Department</div>
          <div style="font-weight:700;"><?= e($viewRecord['subject_code']) ?> &mdash; <?= e($viewRecord['subject_name']) ?></div>
          <div style="font-size:0.84rem;color:var(--text-sub);"><?= e($viewRecord['dept_name']) ?></div>
        </div>
        <div>
          <div style="font-size:0.75rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Faculty &amp; Score</div>
          <div style="font-weight:700;"><?= e($viewRecord['faculty_name']) ?> (<?= e($viewRecord['designation']) ?>)</div>
          <div style="margin-top:4px;"><?= render_stars((float) $viewRecord['average_rating']) ?></div>
        </div>
      </div>

      <div class="table-responsive" style="border:1px solid var(--border);border-radius:10px;margin-bottom:16px;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Parameter</th>
              <th style="width:200px;">Rating</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($viewResponses as $resp): ?>
              <tr>
                <td><strong><?= e($resp['title']) ?></strong></td>
                <td><?= render_stars((float) $resp['rating']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="padding:14px 16px;background:#f8fbff;border:1px solid var(--border);border-radius:10px;">
        <div style="font-size:0.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Student Comments</div>
        <div><?= !empty($viewRecord['comments']) ? nl2br(e($viewRecord['comments'])) : '<em style="color:var(--text-muted);">No comments written.</em>' ?></div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('message-square') ?> Submitted Feedback Explorer (<?= count($feedbackRows) ?>)</h2>
      <p class="card-subtitle">Filter submissions by faculty, subject, department, cycle, or comment keyword.</p>
    </div>
    <a href="<?= e(url('/admin/reports.php')) ?>" class="btn btn-primary btn-sm">
      <?= svg_icon('bar-chart') ?> Open Analytics &amp; Print Reports
    </a>
  </div>

  <div class="card-body" style="background:#f8fbff;border-bottom:1px solid var(--border);">
    <form method="GET" action="<?= e(url('/admin/feedback_list.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="faculty_id">Faculty</label>
        <select name="faculty_id" id="faculty_id" class="form-control">
          <option value="">All Faculty</option>
          <?php foreach ($facultyList as $f): ?>
            <option value="<?= (int) $f['id'] ?>" <?= $filterFaculty === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item">
        <label class="form-label" for="subject_id">Subject</label>
        <select name="subject_id" id="subject_id" class="form-control">
          <option value="">All Subjects</option>
          <?php foreach ($subjectList as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $filterSubject === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['subject_code'] . ' - ' . $s['subject_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:170px;">
        <label class="form-label" for="dept_id">Department</label>
        <select name="dept_id" id="dept_id" class="form-control">
          <option value="">All</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $filterDept === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:190px;">
        <label class="form-label" for="period">Feedback Period</label>
        <select name="period" id="period" class="form-control">
          <option value="">All Periods</option>
          <?php foreach ($periods as $p): ?>
            <option value="<?= e($p) ?>" <?= $filterPeriod === $p ? 'selected' : '' ?>><?= e($p) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:170px;">
        <label class="form-label" for="origin">Data Type</label>
        <select name="origin" id="origin" class="form-control">
          <option value="all" <?= $filterOrigin === 'all' ? 'selected' : '' ?>>All Submissions</option>
          <option value="live" <?= $filterOrigin === 'live' ? 'selected' : '' ?>>Live Student Only</option>
          <option value="demo" <?= $filterOrigin === 'demo' ? 'selected' : '' ?>>Demo Sample Only</option>
        </select>
      </div>

      <div class="filter-item">
        <label class="form-label" for="q">Search Comment / Student</label>
        <input type="text" name="q" id="q" class="form-control" placeholder="Keyword or Roll No..." value="<?= e($search) ?>">
      </div>

      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><?= svg_icon('filter') ?> Filter</button>
        <a href="<?= e(url('/admin/feedback_list.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </form>
  </div>

  <?php if (empty($feedbackRows)): ?>
    <div class="empty-state">
      <?= svg_icon('message-square') ?>
      <p>No feedback records matched your filter selection.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table compact-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Student</th>
            <th>Subject</th>
            <th>Faculty</th>
            <th>Avg Rating</th>
            <th>Comments</th>
            <th>Origin</th>
            <th>Submitted</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($feedbackRows as $fb): ?>
            <?php $badge = rating_badge((float) $fb['average_rating']); ?>
            <tr>
              <td><span class="badge badge-primary">#FB-<?= str_pad((string) $fb['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
              <td>
                <strong><?= e($fb['student_name']) ?></strong>
                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($fb['roll_number']) ?></div>
              </td>
              <td>
                <strong><?= e($fb['subject_code']) ?></strong>
                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($fb['subject_name']) ?> (<?= e($fb['dept_code']) ?>)</div>
              </td>
              <td><?= e($fb['faculty_name']) ?></td>
              <td>
                <?= render_stars((float) $fb['average_rating']) ?>
                <div style="margin-top:3px;"><span class="badge <?= e($badge['class']) ?>"><?= e($badge['label']) ?></span></div>
              </td>
              <td style="max-width:190px;">
                <?php if (!empty($fb['comments'])): ?>
                  <span style="font-size:0.83rem;"><?= e(mb_strimwidth($fb['comments'], 0, 75, '...')) ?></span>
                <?php else: ?>
                  <span style="color:var(--text-muted);font-size:0.82rem;">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int) $fb['is_demo'] === 1): ?>
                  <span class="badge badge-demo">Demo Sample</span>
                <?php else: ?>
                  <span class="badge badge-success">Live Student</span>
                <?php endif; ?>
              </td>
              <td style="white-space:nowrap;font-size:0.84rem;"><?= e(format_datetime($fb['submitted_at'])) ?></td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/feedback_list.php?view=' . (int) $fb['id'])) ?>" class="btn btn-outline-blue btn-sm">
                    <?= svg_icon('eye') ?> View
                  </a>
                  <form method="POST" action="<?= e(url('/admin/feedback_list.php')) ?>"
                        data-confirm="Delete feedback #FB-<?= (int) $fb['id'] ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $fb['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete"><?= svg_icon('trash') ?></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin_layout_end.php'; ?>
