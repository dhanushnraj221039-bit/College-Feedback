<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$editRecord = null;
$editId = validate_int_range($_GET['edit'] ?? null, 1, 999999999);
if ($editId !== null) {
    $stmt = $pdo->prepare('SELECT * FROM feedback_parameters WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch() ?: null;
}

if (is_post()) {
    verify_csrf();
    $action = post_str('action');

    if ($action === 'save_period') {
        $period      = post_str('active_feedback_period');
        $collegeName = post_str('college_name');

        if ($period === '' || $collegeName === '') {
            set_flash('error', 'Active Feedback Period and College Name cannot be empty.');
            redirect('/admin/parameters.php');
        }

        $upsert = $pdo->prepare(
            'INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $upsert->execute(['active_feedback_period', $period]);
        $upsert->execute(['college_name', $collegeName]);
        set_flash('success', 'Active Feedback Period & Institution settings updated.');
        redirect('/admin/parameters.php');
    }

    if ($action === 'save_param') {
        $id           = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        $title        = post_str('title');
        $description  = post_str('description');
        $displayOrder = validate_int_range($_POST['display_order'] ?? null, 1, 999) ?? 1;
        $isActive     = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            set_flash('error', 'Parameter title is required.');
            redirect('/admin/parameters.php' . ($id ? '?edit=' . $id : ''));
        }

        try {
            if ($id !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE feedback_parameters SET title = ?, description = ?, display_order = ?, is_active = ? WHERE id = ?'
                );
                $stmt->execute([$title, $description !== '' ? $description : null, $displayOrder, $isActive, $id]);
                set_flash('success', 'Feedback parameter "' . $title . '" updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO feedback_parameters (title, description, display_order, is_active) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$title, $description !== '' ? $description : null, $displayOrder, $isActive]);
                set_flash('success', 'Feedback parameter "' . $title . '" added successfully.');
            }
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                set_flash('error', 'A feedback parameter with this title already exists.');
            } else {
                set_flash('error', 'Database error while saving parameter.');
            }
        }
        redirect('/admin/parameters.php');
    }

    if ($action === 'toggle') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id !== null) {
            $stmt = $pdo->prepare('UPDATE feedback_parameters SET is_active = 1 - is_active WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Parameter visibility status updated.');
        }
        redirect('/admin/parameters.php');
    }

    if ($action === 'delete') {
        $id = validate_int_range($_POST['id'] ?? null, 1, 999999999);
        if ($id !== null) {
            $respCheck = $pdo->prepare('SELECT COUNT(*) FROM feedback_responses WHERE parameter_id = ?');
            $respCheck->execute([$id]);
            $cnt = (int) $respCheck->fetchColumn();
            if ($cnt > 0) {
                set_flash('error', 'Cannot delete parameter with ' . $cnt . ' historical rating response(s). Disable it instead so historical reports stay accurate.');
                redirect('/admin/parameters.php');
            }
            $del = $pdo->prepare('DELETE FROM feedback_parameters WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Feedback parameter deleted successfully.');
        }
        redirect('/admin/parameters.php');
    }
}

$parameters = $pdo->query(
    'SELECT fp.*,
            (SELECT COUNT(*) FROM feedback_responses fr WHERE fr.parameter_id = fp.id) AS usage_count,
            (SELECT ROUND(AVG(fr.rating), 2) FROM feedback_responses fr WHERE fr.parameter_id = fp.id) AS avg_rating
     FROM feedback_parameters fp
     ORDER BY fp.display_order ASC, fp.id ASC'
)->fetchAll();

$pageTitle = 'Feedback Parameter Management';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<div class="dashboard-grid-2">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">
          <?= svg_icon($editRecord ? 'edit' : 'plus') ?>
          <?= $editRecord ? 'Edit Parameter' : 'Add Feedback Parameter' ?>
        </h2>
        <p class="card-subtitle">Define rating criteria displayed on the Student Feedback Form.</p>
      </div>
      <?php if ($editRecord): ?>
        <a href="<?= e(url('/admin/parameters.php')) ?>" class="btn btn-secondary btn-sm">Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <form method="POST" action="<?= e(url('/admin/parameters.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_param">
        <?php if ($editRecord): ?>
          <input type="hidden" name="id" value="<?= (int) $editRecord['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
          <div class="form-group">
            <label class="form-label" for="param_title">Parameter Title <span class="required">*</span></label>
            <input type="text" id="param_title" name="title" class="form-control" maxlength="120"
                   placeholder="e.g., Course Material Quality" value="<?= e($editRecord['title'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="display_order">Display Order</label>
            <input type="number" id="display_order" name="display_order" class="form-control" min="1" max="99"
                   value="<?= (int) ($editRecord['display_order'] ?? (count($parameters) + 1)) ?>">
          </div>

          <div class="form-group form-full">
            <label class="form-label" for="param_desc">Description / Prompt</label>
            <input type="text" id="param_desc" name="description" class="form-control" maxlength="255"
                   placeholder="Guidance shown below the parameter title" value="<?= e($editRecord['description'] ?? '') ?>">
          </div>

          <div class="form-group form-full">
            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;">
              <input type="checkbox" name="is_active" value="1"
                     <?= ((int) ($editRecord['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
              <span>Active (visible on student feedback form)</span>
            </label>
          </div>
        </div>

        <div style="margin-top:16px;">
          <button type="submit" class="btn btn-primary">
            <?= svg_icon($editRecord ? 'check-circle' : 'plus') ?>
            <span><?= $editRecord ? 'Update Parameter' : 'Add Parameter' ?></span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><?= svg_icon('calendar') ?> Active Feedback Period &amp; Branding</h2>
        <p class="card-subtitle">Controls duplicate submission checks per academic cycle.</p>
      </div>
    </div>
    <div class="card-body">
      <form method="POST" action="<?= e(url('/admin/parameters.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_period">

        <div class="form-group">
          <label class="form-label" for="active_feedback_period">Active Feedback Period <span class="required">*</span></label>
          <input type="text" id="active_feedback_period" name="active_feedback_period" class="form-control" maxlength="60"
                 value="<?= e(get_active_feedback_period()) ?>" required>
          <span class="form-help">Students can submit once per subject &amp; faculty within this period name.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="college_name">Institution Name <span class="required">*</span></label>
          <input type="text" id="college_name" name="college_name" class="form-control" maxlength="120"
                 value="<?= e(get_college_name()) ?>" required>
        </div>

        <button type="submit" class="btn btn-outline-blue">
          <?= svg_icon('check-circle') ?> Save Cycle Settings
        </button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('sliders') ?> Configured Evaluation Parameters (<?= count($parameters) ?>)</h3>
    </div>
  </div>

  <?php if (empty($parameters)): ?>
    <div class="empty-state">
      <?= svg_icon('sliders') ?>
      <p>No feedback parameters configured yet.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Parameter Title &amp; Prompt</th>
            <th>Avg Rating</th>
            <th>Responses</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($parameters as $p): ?>
            <tr>
              <td><span class="badge badge-muted">#<?= (int) $p['display_order'] ?></span></td>
              <td>
                <strong><?= e($p['title']) ?></strong>
                <?php if (!empty($p['description'])): ?>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($p['description']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?= (int) $p['usage_count'] > 0 ? render_stars((float) $p['avg_rating']) : '<span style="color:var(--text-muted);font-size:0.84rem;">No data</span>' ?>
              </td>
              <td><?= (int) $p['usage_count'] ?></td>
              <td>
                <span class="badge <?= (int) $p['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                  <?= (int) $p['is_active'] === 1 ? 'Active' : 'Disabled' ?>
                </span>
              </td>
              <td>
                <div class="actions-cell">
                  <a href="<?= e(url('/admin/parameters.php?edit=' . (int) $p['id'])) ?>" class="btn btn-outline-blue btn-sm">
                    <?= svg_icon('edit') ?> Edit
                  </a>
                  <form method="POST" action="<?= e(url('/admin/parameters.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-secondary btn-sm">
                      <?= (int) $p['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                    </button>
                  </form>
                  <form method="POST" action="<?= e(url('/admin/parameters.php')) ?>"
                        data-confirm="Delete parameter '<?= e($p['title']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">
                      <?= svg_icon('trash') ?>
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
