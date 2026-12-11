<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$editRecord = null;
$editId = validate_int_range($_GET['edit'] ?? null, 1, 999999999);
if ($editId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $id          = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        $subjectCode = strtoupper(post_str('subject_code'));
        $subjectName = post_str('subject_name');
        $deptId      = validate_int_range($_POST['department_id'] ?? null, 1, 999999999);
        $facultyId   = validate_int_range($_POST['faculty_id'] ?? null, 1, 999999999);
        $semester    = validate_int_range($_POST['semester'] ?? null, 1, 8);
        $credits     = validate_int_range($_POST['credits'] ?? null, 1, 10) ?? 4;
        $status      = post_str('status', 'active') === 'inactive' ? 'inactive' : 'active';

        if ($subjectCode === '' || $subjectName === '' || $deptId === null || $facultyId === null || $semester === null) {
            set_flash('error', 'Subject Code, Subject Name, Department, Faculty, and Semester are required.');
            redirect('/admin/subjects.php' . ($id ? '?edit=' . $id : ''));
        }

        try {
            if ($id !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE subjects SET subject_code = ?, subject_name = ?, department_id = ?, faculty_id = ?, semester = ?, credits = ?, status = ? WHERE id = ?'
                );
                $stmt->execute([$subjectCode, $subjectName, $deptId, $facultyId, $semester, $credits, $status, $id]);
                set_flash('success', 'Subject "' . $subjectCode . ' - ' . $subjectName . '" updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO subjects (subject_code, subject_name, department_id, faculty_id, semester, credits, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$subjectCode, $subjectName, $deptId, $facultyId, $semester, $credits, $status]);
                set_flash('success', 'Subject "' . $subjectCode . ' - ' . $subjectName . '" added successfully.');
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'A subject with code "' . $subjectCode . '" already exists.');
            } else {
                set_flash('error', 'Database error while saving subject.');
            }
        }
        redirect('/admin/subjects.php');
    }

    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id !== null) {
            $del = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Subject removed successfully.');
        }
        redirect('/admin/subjects.php');
    }
}

$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY code ASC')->fetchAll();
$facultyList = $pdo->query(
    'SELECT f.id, f.employee_id, f.full_name, d.code AS dept_code
     FROM faculty f
     INNER JOIN departments d ON d.id = f.department_id
     ORDER BY f.full_name ASC'
)->fetchAll();

$search        = get_str('q');
$filterDept    = validate_int_range($_GET['dept_id'] ?? null, 1, 999999999) ?? 0;
$filterSem     = validate_int_range($_GET['semester'] ?? null, 1, 8) ?? 0;
$filterFaculty = validate_int_range($_GET['faculty_id'] ?? null, 1, 999999999) ?? 0;

$sql = 'SELECT sub.*, d.code AS dept_code, d.name AS dept_name,
               f.employee_id, f.full_name AS faculty_name,
               (SELECT COUNT(*) FROM feedback fb WHERE fb.subject_id = sub.id) AS feedback_count,
               (SELECT ROUND(AVG(fb.average_rating), 2) FROM feedback fb WHERE fb.subject_id = sub.id) AS avg_rating
        FROM subjects sub
        INNER JOIN departments d ON d.id = sub.department_id
        INNER JOIN faculty f ON f.id = sub.faculty_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (sub.subject_code LIKE ? OR sub.subject_name LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($filterDept > 0) {
    $sql .= ' AND sub.department_id = ?';
    $params[] = $filterDept;
}
if ($filterSem > 0) {
    $sql .= ' AND sub.semester = ?';
    $params[] = $filterSem;
}
if ($filterFaculty > 0) {
    $sql .= ' AND sub.faculty_id = ?';
    $params[] = $filterFaculty;
}
$sql .= ' ORDER BY d.code ASC, sub.semester ASC, sub.subject_code ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

$pageTitle = 'Subject Management';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">
        <?= svg_icon($editRecord ? 'edit' : 'plus') ?>
        <?= $editRecord ? 'Edit Subject: ' . e($editRecord['subject_code']) : 'Add New Subject & Assign Faculty' ?>
      </h2>
      <p class="card-subtitle">Map courses to departments, semesters, and teaching faculty.</p>
    </div>
    <?php if ($editRecord): ?>
      <a href="<?= e(url('/admin/subjects.php')) ?>" class="btn btn-secondary btn-sm">Cancel Edit</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= e(url('/admin/subjects.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <?php if ($editRecord): ?>
        <input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>">
      <?php endif; ?>

      <div class="form-grid-3">
        <div class="form-group">
          <label class="form-label" for="subject_code">Subject Code <span class="required">*</span></label>
          <input type="text" id="subject_code" name="subject_code" class="form-control" maxlength="30"
                 placeholder="e.g., CS504" value="<?= e($editRecord['subject_code'] ?? '') ?>" required>
        </div>

        <div class="form-group" style="grid-column: span 2;">
          <label class="form-label" for="subject_name">Subject Name <span class="required">*</span></label>
          <input type="text" id="subject_name" name="subject_name" class="form-control" maxlength="150"
                 placeholder="e.g., Operating Systems" value="<?= e($editRecord['subject_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="sub_dept">Department <span class="required">*</span></label>
          <select id="sub_dept" name="department_id" class="form-control" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (int) ($editRecord['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                <?= e($d['code'] . ' - ' . $d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="sub_faculty">Assigned Faculty <span class="required">*</span></label>
          <select id="sub_faculty" name="faculty_id" class="form-control" required>
            <option value="">-- Select Faculty --</option>
            <?php foreach ($facultyList as $f): ?>
              <option value="<?= (int) $f['id'] ?>" <?= (int) ($editRecord['faculty_id'] ?? 0) === (int) $f['id'] ? 'selected' : '' ?>>
                <?= e($f['full_name'] . ' (' . $f['dept_code'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="sub_sem">Semester <span class="required">*</span></label>
          <select id="sub_sem" name="semester" class="form-control" required>
            <?php for ($s = 1; $s <= 8; $s++): ?>
              <option value="<?= $s ?>" <?= (int) ($editRecord['semester'] ?? 5) === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
            <?php endfor; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="credits">Credits</label>
          <input type="number" id="credits" name="credits" class="form-control" min="1" max="10"
                 value="<?= (int) ($editRecord['credits'] ?? 4) ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="sub_status">Status</label>
          <select id="sub_status" name="status" class="form-control">
            <option value="active" <?= ($editRecord['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($editRecord['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
      </div>

      <div style="margin-top:18px;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon($editRecord ? 'check-circle' : 'plus') ?>
          <span><?= $editRecord ? 'Update Subject' : 'Add Subject' ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('book-open') ?> Course &amp; Subject Catalog (<?= count($subjects) ?>)</h3>
    </div>
  </div>

  <div class="card-body" style="background:#f8fbff;border-bottom:1px solid var(--border);">
    <form method="GET" action="<?= e(url('/admin/subjects.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="q">Search Code / Title</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="Search subjects..." value="<?= e($search) ?>">
      </div>
      <div class="filter-item">
        <label class="form-label" for="f_dept">Department</label>
        <select id="f_dept" name="dept_id" class="form-control">
          <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $filterDept === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['code'] . ' - ' . $d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-item" style="max-width:160px;">
        <label class="form-label" for="f_sem">Semester</label>
        <select id="f_sem" name="semester" class="form-control">
          <option value="">All</option>
          <?php for ($s = 1; $s <= 8; $s++): ?>
            <option value="<?= $s ?>" <?= $filterSem === $s ? 'selected' : '' ?>>Sem <?= $s ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="filter-item">
        <label class="form-label" for="f_fac">Faculty</label>
        <select id="f_fac" name="faculty_id" class="form-control">
          <option value="">All Faculty</option>
          <?php foreach ($facultyList as $f): ?>
            <option value="<?= (int) $f['id'] ?>" <?= $filterFaculty === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><?= svg_icon('search') ?> Filter</button>
        <a href="<?= e(url('/admin/subjects.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </form>
  </div>

  <?php if (empty($subjects)): ?>
    <div class="empty-state">
      <?= svg_icon('book-open') ?>
      <p>No subjects matched your filter criteria.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Subject Name</th>
            <th>Dept &amp; Sem</th>
            <th>Assigned Faculty</th>
            <th>Credits</th>
            <th>Avg Rating</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($subjects as $sub): ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($sub['subject_code']) ?></span></td>
              <td><strong><?= e($sub['subject_name']) ?></strong></td>
              <td><?= e($sub['dept_code']) ?> &bull; Sem <?= (int) $sub['semester'] ?></td>
              <td>
                <div style="font-weight:600;"><?= e($sub['faculty_name']) ?></div>
                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($sub['employee_id']) ?></div>
              </td>
              <td><?= (int) $sub['credits'] ?></td>
              <td>
                <?php if ((int) $sub['feedback_count'] > 0): ?>
                  <?= render_stars((float) $sub['avg_rating']) ?>
                  <div style="font-size:0.76rem;color:var(--text-muted);"><?= (int) $sub['feedback_count'] ?> review(s)</div>
                <?php else: ?>
                  <span style="color:var(--text-muted);font-size:0.84rem;">No reviews</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= $sub['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>">
                  <?= e(ucfirst($sub['status'])) ?>
                </span>
              </td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/subjects.php?edit=' . (int) $sub['id'])) ?>" class="btn btn-outline-blue btn-sm">
                    <?= svg_icon('edit') ?> Edit
                  </a>
                  <form method="POST" action="<?= e(url('/admin/subjects.php')) ?>"
                        data-confirm="Delete subject <?= e($sub['subject_code']) ?>? Associated feedback records will also be removed.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                      <?= svg_icon('trash') ?> Delete
                    </button>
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
