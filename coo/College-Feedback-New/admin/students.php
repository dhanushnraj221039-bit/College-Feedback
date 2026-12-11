<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$editRecord = null;
$editId = validate_int_range($_GET['edit'] ?? null, 1, 999999999);
if ($editId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $id           = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        $rollNumber   = strtoupper(post_str('roll_number'));
        $fullName     = post_str('full_name');
        $email        = strtolower(post_str('email'));
        $deptId       = validate_int_range($_POST['department_id'] ?? null, 1, 999999999);
        $semester     = validate_int_range($_POST['semester'] ?? null, 1, 8);
        $academicYear = post_str('academic_year', '2026-27');
        $status       = post_str('status', 'active') === 'inactive' ? 'inactive' : 'active';
        $password     = (string) ($_POST['password'] ?? '');

        if ($rollNumber === '' || $fullName === '' || !validate_email($email) || $deptId === null || $semester === null) {
            set_flash('error', 'Please fill in a valid Roll Number, Full Name, Email, Department, and Semester (1–8).');
            redirect('/admin/students.php' . ($id ? '?edit=' . $id : ''));
        }
        if ($id === null && strlen($password) < 6) {
            set_flash('error', 'Password must be at least 6 characters when creating a new student.');
            redirect('/admin/students.php');
        }
        if ($id !== null && $password !== '' && strlen($password) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
            redirect('/admin/students.php?edit=' . $id);
        }

        try {
            if ($id !== null) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare(
                        'UPDATE students SET roll_number = ?, full_name = ?, email = ?, department_id = ?, semester = ?, academic_year = ?, status = ?, password_hash = ? WHERE id = ?'
                    );
                    $stmt->execute([$rollNumber, $fullName, $email, $deptId, $semester, $academicYear, $status, $hash, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE students SET roll_number = ?, full_name = ?, email = ?, department_id = ?, semester = ?, academic_year = ?, status = ? WHERE id = ?'
                    );
                    $stmt->execute([$rollNumber, $fullName, $email, $deptId, $semester, $academicYear, $status, $id]);
                }
                set_flash('success', 'Student "' . $fullName . '" updated successfully.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare(
                    'INSERT INTO students (roll_number, full_name, email, department_id, semester, academic_year, password_hash, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$rollNumber, $fullName, $email, $deptId, $semester, $academicYear, $hash, $status]);
                set_flash('success', 'Student "' . $fullName . '" (' . $rollNumber . ') added successfully.');
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'A student with that Roll Number or Email already exists.');
            } else {
                set_flash('error', 'Database error while saving student.');
            }
        }
        redirect('/admin/students.php');
    }

    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id !== null) {
            $del = $pdo->prepare('DELETE FROM students WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Student record removed successfully.');
        }
        redirect('/admin/students.php');
    }
}

$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY code ASC')->fetchAll();

// Filters
$search     = get_str('q');
$filterDept = validate_int_range($_GET['dept_id'] ?? null, 1, 999999999) ?? 0;
$filterSem  = validate_int_range($_GET['semester'] ?? null, 1, 8) ?? 0;

$sql = 'SELECT s.*, d.code AS dept_code, d.name AS dept_name,
               (SELECT COUNT(*) FROM feedback fb WHERE fb.student_id = s.id) AS feedback_count
        FROM students s
        INNER JOIN departments d ON d.id = s.department_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (s.roll_number LIKE ? OR s.full_name LIKE ? OR s.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($filterDept > 0) {
    $sql .= ' AND s.department_id = ?';
    $params[] = $filterDept;
}
if ($filterSem > 0) {
    $sql .= ' AND s.semester = ?';
    $params[] = $filterSem;
}
$sql .= ' ORDER BY s.roll_number ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Student Management';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">
        <?= svg_icon($editRecord ? 'edit' : 'plus') ?>
        <?= $editRecord ? 'Edit Student: ' . e($editRecord['full_name']) : 'Register New Student' ?>
      </h2>
      <p class="card-subtitle">Student login credentials are secured using Bcrypt password hashing.</p>
    </div>
    <?php if ($editRecord): ?>
      <a href="<?= e(url('/admin/students.php')) ?>" class="btn btn-secondary btn-sm">Cancel Edit</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= e(url('/admin/students.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <?php if ($editRecord): ?>
        <input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>">
      <?php endif; ?>

      <div class="form-grid-3">
        <div class="form-group">
          <label class="form-label" for="roll_number">Roll Number <span class="required">*</span></label>
          <input type="text" id="roll_number" name="roll_number" class="form-control" maxlength="40"
                 placeholder="e.g., 24CSE003" value="<?= e($editRecord['roll_number'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="student_name">Full Name <span class="required">*</span></label>
          <input type="text" id="student_name" name="full_name" class="form-control" maxlength="120"
                 placeholder="e.g., Priya Nair" value="<?= e($editRecord['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="student_email">Email Address <span class="required">*</span></label>
          <input type="email" id="student_email" name="email" class="form-control" maxlength="120"
                 placeholder="student@apextech.edu" value="<?= e($editRecord['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="student_dept">Department <span class="required">*</span></label>
          <select id="student_dept" name="department_id" class="form-control" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (int) ($editRecord['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                <?= e($d['code'] . ' - ' . $d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="student_sem">Semester <span class="required">*</span></label>
          <select id="student_sem" name="semester" class="form-control" required>
            <?php for ($s = 1; $s <= 8; $s++): ?>
              <option value="<?= $s ?>" <?= (int) ($editRecord['semester'] ?? 5) === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
            <?php endfor; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="academic_year">Academic Year</label>
          <input type="text" id="academic_year" name="academic_year" class="form-control" maxlength="20"
                 value="<?= e($editRecord['academic_year'] ?? '2026-27') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="student_status">Account Status</label>
          <select id="student_status" name="status" class="form-control">
            <option value="active" <?= ($editRecord['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($editRecord['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>

        <div class="form-group" style="grid-column: span 2;">
          <label class="form-label" for="student_password">
            <?= $editRecord ? 'Reset Password (leave blank to keep current password)' : 'Login Password' ?>
            <?php if (!$editRecord): ?><span class="required">*</span><?php endif; ?>
          </label>
          <input type="password" id="student_password" name="password" class="form-control"
                 placeholder="Minimum 6 characters" <?= $editRecord ? '' : 'required' ?>>
        </div>
      </div>

      <div style="margin-top:18px;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon($editRecord ? 'check-circle' : 'plus') ?>
          <span><?= $editRecord ? 'Update Student' : 'Add Student' ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('users') ?> Enrolled Students (<?= count($students) ?>)</h3>
    </div>
  </div>

  <div class="card-body" style="background:#f8fbff;border-bottom:1px solid var(--border);">
    <form method="GET" action="<?= e(url('/admin/students.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="q">Search Roll No / Name / Email</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="Search..." value="<?= e($search) ?>">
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
      <div class="filter-item" style="max-width:170px;">
        <label class="form-label" for="f_sem">Semester</label>
        <select id="f_sem" name="semester" class="form-control">
          <option value="">All Semesters</option>
          <?php for ($s = 1; $s <= 8; $s++): ?>
            <option value="<?= $s ?>" <?= $filterSem === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><?= svg_icon('search') ?> Filter</button>
        <a href="<?= e(url('/admin/students.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </form>
  </div>

  <?php if (empty($students)): ?>
    <div class="empty-state">
      <?= svg_icon('users') ?>
      <p>No students matched your filter criteria.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Roll No</th>
            <th>Student Name</th>
            <th>Department</th>
            <th>Semester</th>
            <th>Submissions</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $st): ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($st['roll_number']) ?></span></td>
              <td>
                <strong><?= e($st['full_name']) ?></strong>
                <div style="font-size:0.79rem;color:var(--text-muted);"><?= e($st['email']) ?></div>
              </td>
              <td><?= e($st['dept_code']) ?></td>
              <td>Sem <?= (int) $st['semester'] ?> (<?= e($st['academic_year']) ?>)</td>
              <td><?= (int) $st['feedback_count'] ?></td>
              <td>
                <span class="badge <?= $st['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>">
                  <?= e(ucfirst($st['status'])) ?>
                </span>
              </td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/students.php?edit=' . (int) $st['id'])) ?>" class="btn btn-outline-blue btn-sm">
                    <?= svg_icon('edit') ?> Edit
                  </a>
                  <form method="POST" action="<?= e(url('/admin/students.php')) ?>"
                        data-confirm="Delete student <?= e($st['roll_number']) ?> and their submitted feedback?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $st['id'] ?>">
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
