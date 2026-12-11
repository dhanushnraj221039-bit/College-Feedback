<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$student = require_student();
$pdo = get_db();

$feedbackId = validate_int_range($_GET['id'] ?? null, 1, 999999999);
if ($feedbackId === null) {
    set_flash('warning', 'Feedback receipt not specified.');
    redirect('/student/dashboard.php');
}

// Fetch submission strictly scoped to logged-in student
$stmt = $pdo->prepare(
    'SELECT fb.id, fb.feedback_period, fb.average_rating, fb.comments, fb.submitted_at,
            sub.subject_code, sub.subject_name, sub.semester,
            dept.name AS dept_name,
            fac.full_name AS faculty_name, fac.designation, fac.employee_id
     FROM feedback fb
     INNER JOIN subjects sub ON sub.id = fb.subject_id
     INNER JOIN departments dept ON dept.id = sub.department_id
     INNER JOIN faculty fac ON fac.id = fb.faculty_id
     WHERE fb.id = ? AND fb.student_id = ?
     LIMIT 1'
);
$stmt->execute([$feedbackId, $student['id']]);
$submission = $stmt->fetch();

if (!$submission) {
    set_flash('error', 'Feedback submission receipt not found.');
    redirect('/student/dashboard.php');
}

$respStmt = $pdo->prepare(
    'SELECT fp.title, fp.description, fr.rating
     FROM feedback_responses fr
     INNER JOIN feedback_parameters fp ON fp.id = fr.parameter_id
     WHERE fr.feedback_id = ?
     ORDER BY fp.display_order ASC, fp.id ASC'
);
$respStmt->execute([$feedbackId]);
$responses = $respStmt->fetchAll();

$ratingMeta = rating_badge((float) $submission['average_rating']);

$pageTitle = 'Feedback Confirmation';
require __DIR__ . '/../includes/student_layout_start.php';
?>

<div class="card" style="max-width:860px;margin:0 auto;">
  <div class="confirmation-hero">
    <div class="confirmation-check"><?= svg_icon('check-circle') ?></div>
    <h2 style="margin:0 0 8px;font-size:1.65rem;color:var(--navy-900);">Feedback Successfully Submitted!</h2>
    <p style="margin:0 0 14px;color:var(--text-sub);max-width:56ch;margin-left:auto;margin-right:auto;">
      Thank you, <strong><?= e($student['full_name']) ?></strong>. Your evaluation has been securely recorded for the active feedback cycle.
    </p>
    <span class="badge badge-primary" style="font-size:0.85rem;padding:6px 14px;">
      Confirmation ID: #FB-<?= str_pad((string) $submission['id'], 4, '0', STR_PAD_LEFT) ?>
    </span>
  </div>

  <div class="card-body">
    <div class="form-grid" style="background:#f8fbff;padding:18px;border-radius:12px;border:1px solid var(--border);margin-bottom:24px;">
      <div>
        <div style="font-size:0.78rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Subject</div>
        <div style="font-weight:700;color:var(--navy-900);"><?= e($submission['subject_code']) ?> &mdash; <?= e($submission['subject_name']) ?></div>
        <div style="font-size:0.84rem;color:var(--text-sub);"><?= e($submission['dept_name']) ?> &bull; Semester <?= (int) $submission['semester'] ?></div>
      </div>

      <div>
        <div style="font-size:0.78rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Faculty Evaluated</div>
        <div style="font-weight:700;color:var(--navy-900);"><?= e($submission['faculty_name']) ?></div>
        <div style="font-size:0.84rem;color:var(--text-sub);"><?= e($submission['designation']) ?> (<?= e($submission['employee_id']) ?>)</div>
      </div>

      <div>
        <div style="font-size:0.78rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Feedback Period</div>
        <div style="font-weight:600;color:var(--navy-900);"><?= e($submission['feedback_period']) ?></div>
        <div style="font-size:0.84rem;color:var(--text-sub);">Submitted on <?= e(format_datetime($submission['submitted_at'])) ?></div>
      </div>

      <div>
        <div style="font-size:0.78rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Overall Average Score</div>
        <div style="display:flex;align-items:center;gap:10px;margin-top:4px;">
          <?= render_stars((float) $submission['average_rating']) ?>
          <span class="badge <?= e($ratingMeta['class']) ?>"><?= e($ratingMeta['label']) ?></span>
        </div>
      </div>
    </div>

    <h3 style="font-size:1rem;color:var(--navy-900);margin-bottom:12px;">Parameter-wise Rating Summary</h3>
    <div class="table-responsive" style="border:1px solid var(--border);border-radius:10px;margin-bottom:20px;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Evaluation Parameter</th>
            <th style="width:200px;">Your Rating</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($responses as $resp): ?>
            <tr>
              <td>
                <div style="font-weight:600;"><?= e($resp['title']) ?></div>
                <?php if (!empty($resp['description'])): ?>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($resp['description']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= render_stars((float) $resp['rating']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="padding:16px;border-radius:10px;border:1px solid var(--border);background:#ffffff;margin-bottom:24px;">
      <div style="font-size:0.8rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">Your Comments</div>
      <div style="color:var(--text-main);font-size:0.94rem;">
        <?= !empty($submission['comments']) ? nl2br(e($submission['comments'])) : '<em style="color:var(--text-muted);">No additional comments provided.</em>' ?>
      </div>
    </div>

    <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
      <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-primary">
        <?= svg_icon('clipboard') ?> Submit Another Feedback
      </a>
      <a href="<?= e(url('/student/dashboard.php')) ?>" class="btn btn-secondary">
        <?= svg_icon('dashboard') ?> Return to Dashboard
      </a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/student_layout_end.php'; ?>
