<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$student = require_student();
$pdo = get_db();
$activePeriod = get_active_feedback_period();

$subjectId = validate_int_range($_POST['subject_id'] ?? $_GET['subject_id'] ?? null, 1, 999999999);
if ($subjectId === null) {
    set_flash('warning', 'Please select a subject and faculty member first.');
    redirect('/student/select_feedback.php');
}

// Fetch subject, faculty, and department
$stmt = $pdo->prepare(
    'SELECT sub.id AS subject_id, sub.subject_code, sub.subject_name, sub.semester, sub.credits, sub.status AS subject_status,
            dept.code AS dept_code, dept.name AS dept_name,
            fac.id AS faculty_id, fac.employee_id, fac.full_name AS faculty_name, fac.designation, fac.status AS faculty_status
     FROM subjects sub
     INNER JOIN departments dept ON dept.id = sub.department_id
     INNER JOIN faculty fac ON fac.id = sub.faculty_id
     WHERE sub.id = ? LIMIT 1'
);
$stmt->execute([$subjectId]);
$course = $stmt->fetch();

if (!$course || $course['subject_status'] !== 'active' || $course['faculty_status'] !== 'active') {
    set_flash('error', 'The selected subject or faculty member is unavailable for feedback.');
    redirect('/student/select_feedback.php');
}

// Check duplicate feedback for (student, subject, faculty, active_period)
$dupStmt = $pdo->prepare(
    'SELECT id FROM feedback
     WHERE student_id = ? AND subject_id = ? AND faculty_id = ? AND feedback_period = ?
     LIMIT 1'
);
$dupStmt->execute([$student['id'], $course['subject_id'], $course['faculty_id'], $activePeriod]);
$existingFeedback = $dupStmt->fetch();

if ($existingFeedback) {
    set_flash('info', 'You have already submitted feedback for ' . $course['subject_code'] . ' (' . $course['faculty_name'] . ') in ' . $activePeriod . '.');
    redirect('/student/confirmation.php?id=' . (int) $existingFeedback['id']);
}

// Load active feedback parameters
$parameters = $pdo->query(
    'SELECT id, title, description
     FROM feedback_parameters
     WHERE is_active = 1
     ORDER BY display_order ASC, id ASC'
)->fetchAll();

$errors = [];
$postedRatings = [];
$comments = '';

if (is_post()) {
    verify_csrf();

    if (empty($parameters)) {
        $errors[] = 'No active feedback parameters are currently configured. Please contact the administrator.';
    }

    $comments = post_str('comments');
    if (mb_strlen($comments) > 1000) {
        $errors[] = 'Comments must not exceed 1000 characters.';
    }

    $ratingSum = 0;
    $rawRatings = $_POST['ratings'] ?? [];

    foreach ($parameters as $param) {
        $pid = (int) $param['id'];
        $val = validate_int_range($rawRatings[$pid] ?? null, 1, 5);
        if ($val === null) {
            $errors[] = 'Please select a rating (1 to 5) for "' . $param['title'] . '".';
        } else {
            $postedRatings[$pid] = $val;
            $ratingSum += $val;
        }
    }

    if (empty($errors)) {
        $avgRating = round($ratingSum / count($parameters), 2);

        try {
            $pdo->beginTransaction();

            // Double-check inside transaction to prevent race-condition duplicates
            $recheck = $pdo->prepare(
                'SELECT id FROM feedback
                 WHERE student_id = ? AND subject_id = ? AND faculty_id = ? AND feedback_period = ?
                 FOR UPDATE'
            );
            $recheck->execute([$student['id'], $course['subject_id'], $course['faculty_id'], $activePeriod]);
            if ($dupRow = $recheck->fetch()) {
                $pdo->rollBack();
                set_flash('info', 'Feedback was already submitted for this subject and faculty in ' . $activePeriod . '.');
                redirect('/student/confirmation.php?id=' . (int) $dupRow['id']);
            }

            $insFeedback = $pdo->prepare(
                'INSERT INTO feedback (student_id, subject_id, faculty_id, feedback_period, average_rating, comments, is_demo)
                 VALUES (?, ?, ?, ?, ?, ?, 0)'
            );
            $insFeedback->execute([
                $student['id'],
                $course['subject_id'],
                $course['faculty_id'],
                $activePeriod,
                $avgRating,
                $comments !== '' ? $comments : null,
            ]);
            $feedbackId = (int) $pdo->lastInsertId();

            $insResp = $pdo->prepare(
                'INSERT INTO feedback_responses (feedback_id, parameter_id, rating) VALUES (?, ?, ?)'
            );
            foreach ($postedRatings as $pid => $rating) {
                $insResp->execute([$feedbackId, $pid, $rating]);
            }

            $pdo->commit();
            set_flash('success', 'Thank you! Your faculty feedback has been saved successfully.');
            redirect('/student/confirmation.php?id=' . $feedbackId);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                set_flash('warning', 'Duplicate feedback detected for this subject and faculty in the active period.');
                redirect('/student/select_feedback.php');
            }
            $errors[] = 'Could not save your feedback due to a database error. Please try again.';
        }
    }
}

$ratingLabels = [
    1 => 'Poor',
    2 => 'Fair',
    3 => 'Good',
    4 => 'Very Good',
    5 => 'Excellent',
];

$pageTitle = 'Faculty Feedback Form';
require __DIR__ . '/../includes/student_layout_start.php';
?>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('star-filled') ?> Faculty Evaluation Form</h2>
      <p class="card-subtitle">Rate each academic parameter from <strong>1 (Poor)</strong> to <strong>5 (Excellent)</strong>.</p>
    </div>
    <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-secondary btn-sm">
      <?= svg_icon('arrow-left') ?> Change Subject
    </a>
  </div>

  <div class="card-body" style="background:#f8fbff;border-bottom:1px solid var(--border);">
    <div class="form-grid-3">
      <div>
        <div style="font-size:0.76rem;text-transform:uppercase;color:var(--text-muted);font-weight:700;">Subject</div>
        <div style="font-weight:700;color:var(--navy-900);font-size:1.03rem;">
          <?= e($course['subject_code']) ?> &mdash; <?= e($course['subject_name']) ?>
        </div>
        <div style="font-size:0.84rem;color:var(--text-sub);">
          <?= e($course['dept_name']) ?> &bull; Semester <?= (int) $course['semester'] ?>
        </div>
      </div>

      <div>
        <div style="font-size:0.76rem;text-transform:uppercase;color:var(--text-muted);font-weight:700;">Faculty Member</div>
        <div style="font-weight:700;color:var(--navy-900);font-size:1.03rem;"><?= e($course['faculty_name']) ?></div>
        <div style="font-size:0.84rem;color:var(--text-sub);">
          <?= e($course['designation']) ?> (<?= e($course['employee_id']) ?>)
        </div>
      </div>

      <div>
        <div style="font-size:0.76rem;text-transform:uppercase;color:var(--text-muted);font-weight:700;">Feedback Cycle</div>
        <div style="font-weight:700;color:var(--blue-700);font-size:1.03rem;"><?= e($activePeriod) ?></div>
        <div style="font-size:0.84rem;color:var(--text-sub);">
          Student: <?= e($student['full_name']) ?> (<?= e($student['roll_number']) ?>)
        </div>
      </div>
    </div>
  </div>

  <div class="card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <span class="alert-icon"><?= svg_icon('alert-circle') ?></span>
        <div class="alert-body">
          <strong>Please review the following:</strong>
          <ul style="margin:6px 0 0;padding-left:18px;">
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if (empty($parameters)): ?>
      <div class="empty-state">
        <?= svg_icon('sliders') ?>
        <p>No active evaluation parameters are available right now.</p>
      </div>
    <?php else: ?>
      <form method="POST" action="<?= e(url('/student/feedback_form.php')) ?>"
            id="feedbackForm" data-param-count="<?= count($parameters) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="subject_id" value="<?= (int) $course['subject_id'] ?>">

        <?php foreach ($parameters as $index => $param): ?>
          <?php $pid = (int) $param['id']; $selectedVal = $postedRatings[$pid] ?? 0; ?>
          <div class="param-rating-card">
            <div class="param-rating-row">
              <div class="param-info">
                <h4><?= ($index + 1) ?>. <?= e($param['title']) ?> <span class="required">*</span></h4>
                <?php if (!empty($param['description'])): ?>
                  <p><?= e($param['description']) ?></p>
                <?php endif; ?>
              </div>

              <div class="rating-selector" role="radiogroup" aria-label="<?= e($param['title']) ?>">
                <?php foreach ($ratingLabels as $score => $label): ?>
                  <label class="rating-option">
                    <input type="radio" name="ratings[<?= $pid ?>]" value="<?= $score ?>"
                           <?= $selectedVal === $score ? 'checked' : '' ?> required>
                    <span class="rating-pill">
                      <span class="num"><?= $score ?> <?= svg_icon('star-filled') ?></span>
                      <span class="txt"><?= e($label) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="form-group" style="margin-top:22px;">
          <label class="form-label" for="comments">Additional Comments / Suggestions (Optional)</label>
          <textarea id="comments" name="comments" class="form-control" maxlength="1000"
                    placeholder="Share specific strengths or constructive suggestions about teaching style, pace, or course clarity..."><?= e($comments) ?></textarea>
          <span class="form-help" id="commentCharCount">0 / 1000 characters</span>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;padding:18px 20px;background:var(--blue-50);border:1px solid var(--border-blue);border-radius:12px;margin-top:22px;">
          <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <div>
              <div style="font-size:0.78rem;color:var(--text-muted);font-weight:600;">Parameters Rated</div>
              <div style="font-size:1.15rem;font-weight:800;color:var(--navy-900);" id="answeredCount">0 / <?= count($parameters) ?></div>
            </div>
            <div>
              <div style="font-size:0.78rem;color:var(--text-muted);font-weight:600;">Live Average Score</div>
              <div style="font-size:1.15rem;font-weight:800;color:var(--blue-700);" id="liveAveragePreview">0.00 / 5.00</div>
            </div>
          </div>

          <div style="display:flex;gap:10px;">
            <a href="<?= e(url('/student/select_feedback.php')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary btn-lg">
              <?= svg_icon('check-circle') ?>
              <span>Submit Feedback</span>
            </button>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/student_layout_end.php'; ?>
