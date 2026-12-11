<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$editRecord = null;
$editId = validate_int_range($_GET['edit'] ?? null, 1, 999999999);
if ($editId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM faculty WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $id          = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        $empId       = strtoupper(post_str('employee_id'));
        $fullName    = post_str('full_name');
        $email       = strtolower(post_str('email'));
        $designation = post_str('designation', 'Assistant Professor');
        $deptId      = validate_int_range($_POST['department_id'] ?? null, 1, 999999999);
        $phone       = post_str('phone');
        $status      = post_str('status', 'active') === 'inactive' ? 'inactive' : 'active';

        if ($empId === '' || $fullName === '' || !validate_email($email) || $deptId === null || $designation === '') {
            set_flash('error', 'Employee ID, Full Name, valid Email, Designation, and Department are required.');
            redirect('/admin/faculty.php' . ($id ? '?edit=' . $id : ''));
        }

        try {
            if ($id !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE faculty SET employee_id = ?, full_name = ?, email = ?, designation = ?, department_id = ?, phone = ?, status = ? WHERE id = ?'
                );
                $stmt->execute([$empId, $fullName, $email, $designation, $deptId, $phone !== '' ? $phone : null, $status, $id]);
                set_flash('success', 'Faculty member "' . $fullName . '" updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO faculty (employee_id, full_name, email, designation, department_id, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$empId, $fullName, $email, $designation, $deptId, $phone !== '' ? $phone : null, $status]);
                set_flash('success', 'Faculty member "' . $fullName . '" added successfully.');
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'A faculty member with this Employee ID or Email already exists.');
            } else {
                set_flash('error', 'Database error while saving faculty member.');
            }
        }
        redirect('/admin/faculty.php');
    }

    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id === null) {
            redirect('/admin/faculty.php');
        }

        $subCheck = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE faculty_id = ?');
        $subCheck->execute([$id]);
        $subCount = (int) $subCheck->fetchColumn();

        if ($subCount > 0) {
            set_flash('error', 'Cannot delete faculty member because ' . $subCount . ' subject(s) are assigned to them. Reassign or remove those subjects first.');
            redirect('/admin/faculty.php');
        }

        $del = $pdo->prepare('DELETE FROM faculty WHERE id = ?');
        $del->execute([$id]);
        set_flash('success', 'Faculty record deleted successfully.');
        redirect('/admin/faculty.php');
    }
}

$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY code ASC')->fetchAll();

$search     = get_str('q');
$filterDept = validate_int_range($_GET['dept_id'] ?? null, 1, 999999999) ?? 0;

$sql = 'SELECT f.*, d.code AS dept_code, d.name AS dept_name,
               (SELECT COUNT(*) FROM subjects sub WHERE sub.faculty_id = f.id) AS subject_count,
               (SELECT COUNT(*) FROM feedback fb WHERE fb.faculty_id = f.id) AS review_count,
               (SELECT ROUND(AVG(fb.average_rating), 2) FROM feedback fb WHERE fb.faculty_id = f.id) AS avg_rating
        FROM faculty f
        INNER JOIN departments d ON d.id = f.department_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (f.employee_id LIKE ? OR f.full_name LIKE ? OR f.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($filterDept > 0) {
    $sql .= ' AND f.department_id = ?';
    $params[] = $filterDept;
}
$sql .= ' ORDER BY f.employee_id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$facultyList = $stmt->fetchAll();

$designations = ['Professor', 'Associate Professor', 'Assistant Professor', 'Senior Lecturer', 'Visiting Faculty'];

$pageTitle = 'Faculty Management';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">
        <?= svg_icon($editRecord ? 'edit' : 'plus') ?>
        <?= $editRecord ? 'Edit Faculty: ' . e($editRecord['full_name']) : 'Add New Faculty Member' ?>
      </h2>
      <p class="card-subtitle">Maintain teaching staff profiles and department assignments.</p>
    </div>
    <?php if ($editRecord): ?>
      <a href="<?= e(url('/admin/faculty.php')) ?>" class="btn btn-secondary btn-sm">Cancel Edit</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= e(url('/admin/faculty.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <?php if ($editRecord): ?>
        <input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>">
      <?php endif; ?>

      <div class="form-grid-3">
        <div class="form-group">
          <label class="form-label" for="employee_id">Employee ID <span class="required">*</span></label>
          <input type="text" id="employee_id" name="employee_id" class="form-control" maxlength="40"
                 placeholder="e.g., FAC301" value="<?= e($editRecord['employee_id'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="faculty_name">Full Name <span class="required">*</span></label>
          <input type="text" id="faculty_name" name="full_name" class="form-control" maxlength="120"
                 placeholder="e.g., Dr. Sunita Hegde" value="<?= e($editRecord['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="faculty_email">Email Address <span class="required">*</span></label>
          <input type="email" id="faculty_email" name="email" class="form-control" maxlength="120"
                 placeholder="faculty@apextech.edu" value="<?= e($editRecord['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="designation">Designation <span class="required">*</span></label>
          <select id="designation" name="designation" class="form-control" required>
            <?php $curDesig = $editRecord['designation'] ?? 'Assistant Professor'; ?>
            <?php foreach ($designations as $des): ?>
              <option value="<?= e($des) ?>" <?= $curDesig === $des ? 'selected' : '' ?>><?= e($des) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="faculty_dept">Department <span class="required">*</span></label>
          <select id="faculty_dept" name="department_id" class="form-control" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (int) ($editRecord['department_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                <?= e($d['code'] . ' - ' . $d['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="faculty_phone">Phone Number</label>
          <input type="text" id="faculty_phone" name="phone" class="form-control" maxlength="30"
                 placeholder="e.g., 9876543210" value="<?= e($editRecord['phone'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="faculty_status">Status</label>
          <select id="faculty_status" name="status" class="form-control">
            <option value="active" <?= ($editRecord['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($editRecord['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
      </div>

      <div style="margin-top:18px;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon($editRecord ? 'check-circle' : 'plus') ?>
          <span><?= $editRecord ? 'Update Faculty' : 'Add Faculty' ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('user-check') ?> Faculty Directory (<?= count($facultyList) ?>)</h3>
    </div>
  </div>

  <div class="card-body" style="background:#f8fbff;border-bottom:1px solid var(--border);">
    <form method="GET" action="<?= e(url('/admin/faculty.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="q">Search ID / Name / Email</label>
        <input type="text" id="q" name="q" class="form-control" placeholder="Search faculty..." value="<?= e($search) ?>">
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
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><?= svg_icon('search') ?> Filter</button>
        <a href="<?= e(url('/admin/faculty.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </form>
  </div>

  <?php if (empty($facultyList)): ?>
    <div class="empty-state">
      <?= svg_icon('user-check') ?>
      <p>No faculty members matched your filter criteria.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Emp ID</th>
            <th>Faculty Name &amp; Email</th>
            <th>Designation</th>
            <th>Department</th>
            <th>Subjects</th>
            <th>Avg Rating</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($facultyList as $f): ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($f['employee_id']) ?></span></td>
              <td>
                <strong><?= e($f['full_name']) ?></strong>
                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($f['email']) ?></div>
              </td>
              <td><?= e($f['designation']) ?></td>
              <td><?= e($f['dept_code']) ?></td>
              <td><?= (int) $f['subject_count'] ?></td>
              <td>
                <?php if ((int) $f['review_count'] > 0): ?>
                  <?= render_stars((float) $f['avg_rating']) ?>
                  <div style="font-size:0.76rem;color:var(--text-muted);"><?= (int) $f['review_count'] ?> review(s)</div>
                <?php else: ?>
                  <span style="color:var(--text-muted);font-size:0.84rem;">No reviews</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= $f['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>">
                  <?= e(ucfirst($f['status'])) ?>
                </span>
              </td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/faculty.php?edit=' . (int) $f['id'])) ?>" class="btn btn-outline-blue btn-sm">
                    <?= svg_icon('edit') ?> Edit
                  </a>
                  <form method="POST" action="<?= e(url('/admin/faculty.php')) ?>"
                        data-confirm="Delete faculty <?= e($f['full_name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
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
