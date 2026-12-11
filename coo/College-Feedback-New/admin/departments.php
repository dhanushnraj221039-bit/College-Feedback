<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$editRecord = null;
$editId = validate_int_range($_GET['edit'] ?? null, 1, 999999999);
if ($editId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM departments WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $id          = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        $code        = strtoupper(post_str('code'));
        $name        = post_str('name');
        $hodName     = post_str('hod_name');
        $description = post_str('description');

        if ($code === '' || $name === '') {
            set_flash('error', 'Department Code and Department Name are required.');
            redirect('/admin/departments.php' . ($id ? '?edit=' . $id : ''));
        }
        if (mb_strlen($code) > 20 || !preg_match('/^[A-Z0-9_-]+$/', $code)) {
            set_flash('error', 'Department Code must be 1–20 uppercase letters or digits (e.g., CSE, IT, MECH).');
            redirect('/admin/departments.php' . ($id ? '?edit=' . $id : ''));
        }

        try {
            if ($id !== null) {
                $stmt = $pdo->prepare('UPDATE departments SET code = ?, name = ?, hod_name = ?, description = ? WHERE id = ?');
                $stmt->execute([$code, $name, $hodName !== '' ? $hodName : null, $description !== '' ? $description : null, $id]);
                set_flash('success', 'Department "' . $name . '" updated successfully.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO departments (code, name, hod_name, description) VALUES (?, ?, ?, ?)');
                $stmt->execute([$code, $name, $hodName !== '' ? $hodName : null, $description !== '' ? $description : null]);
                set_flash('success', 'Department "' . $name . '" added successfully.');
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'A department with this Code or Name already exists.');
            } else {
                set_flash('error', 'Database error while saving department.');
            }
        }
        redirect('/admin/departments.php');
    }

    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id === null) {
            set_flash('error', 'Invalid department selected.');
            redirect('/admin/departments.php');
        }

        $depCheck = $pdo->prepare(
            'SELECT
               (SELECT COUNT(*) FROM students WHERE department_id = ?) AS student_cnt,
               (SELECT COUNT(*) FROM faculty WHERE department_id = ?) AS faculty_cnt,
               (SELECT COUNT(*) FROM subjects WHERE department_id = ?) AS subject_cnt'
        );
        $depCheck->execute([$id, $id, $id]);
        $deps = $depCheck->fetch();

        if (($deps['student_cnt'] + $deps['faculty_cnt'] + $deps['subject_cnt']) > 0) {
            set_flash(
                'error',
                sprintf(
                    'Cannot delete department because %d student(s), %d faculty member(s), and %d subject(s) are assigned to it.',
                    (int) $deps['student_cnt'],
                    (int) $deps['faculty_cnt'],
                    (int) $deps['subject_cnt']
                )
            );
            redirect('/admin/departments.php');
        }

        $del = $pdo->prepare('DELETE FROM departments WHERE id = ?');
        $del->execute([$id]);
        set_flash('success', 'Department deleted successfully.');
        redirect('/admin/departments.php');
    }
}

$departments = $pdo->query(
    'SELECT d.*,
            (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS student_count,
            (SELECT COUNT(*) FROM faculty f WHERE f.department_id = d.id) AS faculty_count,
            (SELECT COUNT(*) FROM subjects sub WHERE sub.department_id = d.id) AS subject_count
     FROM departments d
     ORDER BY d.code ASC'
)->fetchAll();

$pageTitle = 'Department Management';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">
        <?= svg_icon($editRecord ? 'edit' : 'plus') ?>
        <?= $editRecord ? 'Edit Department: ' . e($editRecord['name']) : 'Add New Department' ?>
      </h2>
      <p class="card-subtitle">Create and maintain academic departments across the institution.</p>
    </div>
    <?php if ($editRecord): ?>
      <a href="<?= e(url('/admin/departments.php')) ?>" class="btn btn-secondary btn-sm">Cancel Edit</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= e(url('/admin/departments.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <?php if ($editRecord): ?>
        <input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label" for="dept_code">Department Code <span class="required">*</span></label>
          <input type="text" id="dept_code" name="code" class="form-control" maxlength="20"
                 placeholder="e.g., IT, MECH, CIVIL" value="<?= e($editRecord['code'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="dept_name">Department Name <span class="required">*</span></label>
          <input type="text" id="dept_name" name="name" class="form-control" maxlength="150"
                 placeholder="e.g., Information Technology" value="<?= e($editRecord['name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label class="form-label" for="hod_name">Head of Department (HOD)</label>
          <input type="text" id="hod_name" name="hod_name" class="form-control" maxlength="120"
                 placeholder="e.g., Dr. Suresh Nair" value="<?= e($editRecord['hod_name'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label class="form-label" for="dept_desc">Description</label>
          <input type="text" id="dept_desc" name="description" class="form-control" maxlength="255"
                 placeholder="Brief overview of programs offered" value="<?= e($editRecord['description'] ?? '') ?>">
        </div>
      </div>

      <div style="margin-top:18px;display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon($editRecord ? 'check-circle' : 'plus') ?>
          <span><?= $editRecord ? 'Update Department' : 'Add Department' ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('building') ?> Registered Departments (<?= count($departments) ?>)</h3>
    </div>
  </div>

  <?php if (empty($departments)): ?>
    <div class="empty-state">
      <?= svg_icon('building') ?>
      <p>No departments added yet.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Department Name</th>
            <th>HOD</th>
            <th>Students</th>
            <th>Faculty</th>
            <th>Subjects</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($departments as $dept): ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($dept['code']) ?></span></td>
              <td>
                <strong><?= e($dept['name']) ?></strong>
                <?php if (!empty($dept['description'])): ?>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($dept['description']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= e($dept['hod_name'] ?: '—') ?></td>
              <td><?= (int) $dept['student_count'] ?></td>
              <td><?= (int) $dept['faculty_count'] ?></td>
              <td><?= (int) $dept['subject_count'] ?></td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/departments.php?edit=' . (int) $dept['id'])) ?>" class="btn btn-outline-blue btn-sm" title="Edit">
                    <?= svg_icon('edit') ?> Edit
                  </a>
                  <form method="POST" action="<?= e(url('/admin/departments.php')) ?>"
                        data-confirm="Delete department <?= e($dept['code']) ?>? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete">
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
