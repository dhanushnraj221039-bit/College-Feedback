<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$admin = require_admin();
$pdo = get_db();

$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY code ASC')->fetchAll();
$facultyList = $pdo->query('SELECT id, full_name FROM faculty ORDER BY full_name ASC')->fetchAll();
$subjectList = $pdo->query('SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC')->fetchAll();
$periods     = $pdo->query('SELECT DISTINCT feedback_period FROM feedback ORDER BY feedback_period DESC')->fetchAll(PDO::FETCH_COLUMN);

$filterDept    = validate_int_range($_GET['dept_id'] ?? null, 1, 999999999) ?? 0;
$filterFaculty = validate_int_range($_GET['faculty_id'] ?? null, 1, 999999999) ?? 0;
$filterSubject = validate_int_range($_GET['subject_id'] ?? null, 1, 999999999) ?? 0;
$filterPeriod  = get_str('period');
$filterOrigin  = get_str('origin', 'all');

// Build common WHERE clause for filtered feedback
$whereSql = ' WHERE 1=1';
$whereParams = [];

if ($filterDept > 0) {
    $whereSql .= ' AND sub.department_id = ?';
    $whereParams[] = $filterDept;
}
if ($filterFaculty > 0) {
    $whereSql .= ' AND fb.faculty_id = ?';
    $whereParams[] = $filterFaculty;
}
if ($filterSubject > 0) {
    $whereSql .= ' AND fb.subject_id = ?';
    $whereParams[] = $filterSubject;
}
if ($filterPeriod !== '') {
    $whereSql .= ' AND fb.feedback_period = ?';
    $whereParams[] = $filterPeriod;
}
if ($filterOrigin === 'live') {
    $whereSql .= ' AND fb.is_demo = 0';
} elseif ($filterOrigin === 'demo') {
    $whereSql .= ' AND fb.is_demo = 1';
}

// Handle CSV Export before outputting any HTML
if (get_str('export') === 'csv') {
    $csvSql = 'SELECT fb.id, fb.feedback_period, fb.average_rating, fb.comments, fb.is_demo, fb.submitted_at,
                      st.roll_number, st.full_name AS student_name,
                      dept.code AS dept_code, sub.subject_code, sub.subject_name,
                      fac.employee_id, fac.full_name AS faculty_name, fac.designation
               FROM feedback fb
               INNER JOIN students st ON st.id = fb.student_id
               INNER JOIN subjects sub ON sub.id = fb.subject_id
               INNER JOIN departments dept ON dept.id = sub.department_id
               INNER JOIN faculty fac ON fac.id = fb.faculty_id' . $whereSql . '
               ORDER BY fb.submitted_at DESC';
    $csvStmt = $pdo->prepare($csvSql);
    $csvStmt->execute($whereParams);
    $rows = $csvStmt->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="college_feedback_report_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Feedback ID', 'Period', 'Department', 'Subject Code', 'Subject Name', 'Faculty ID', 'Faculty Name', 'Designation', 'Student Roll', 'Student Name', 'Average Rating', 'Origin', 'Comments', 'Submitted At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            'FB-' . $r['id'],
            $r['feedback_period'],
            $r['dept_code'],
            $r['subject_code'],
            $r['subject_name'],
            $r['employee_id'],
            $r['faculty_name'],
            $r['designation'],
            $r['roll_number'],
            $r['student_name'],
            $r['average_rating'],
            ((int) $r['is_demo'] === 1) ? 'Demo Sample' : 'Live Submission',
            $r['comments'] ?? '',
            $r['submitted_at'],
        ]);
    }
    fclose($out);
    exit;
}

// 1. Summary KPIs
$kpiSql = 'SELECT COUNT(fb.id) AS total_responses,
                  COALESCE(ROUND(AVG(fb.average_rating), 2), 0) AS overall_avg,
                  SUM(CASE WHEN fb.comments IS NOT NULL AND TRIM(fb.comments) <> "" THEN 1 ELSE 0 END) AS comment_count,
                  SUM(CASE WHEN fb.is_demo = 1 THEN 1 ELSE 0 END) AS demo_count
           FROM feedback fb
           INNER JOIN subjects sub ON sub.id = fb.subject_id' . $whereSql;
$kpiStmt = $pdo->prepare($kpiSql);
$kpiStmt->execute($whereParams);
$kpi = $kpiStmt->fetch();

// 2. Faculty-wise Summary
$facSql = 'SELECT fac.id, fac.employee_id, fac.full_name, fac.designation, dept.code AS dept_code,
                  COUNT(fb.id) AS response_count,
                  COUNT(DISTINCT fb.subject_id) AS subject_count,
                  ROUND(AVG(fb.average_rating), 2) AS avg_rating,
                  MIN(fb.average_rating) AS min_rating,
                  MAX(fb.average_rating) AS max_rating
           FROM feedback fb
           INNER JOIN subjects sub ON sub.id = fb.subject_id
           INNER JOIN faculty fac ON fac.id = fb.faculty_id
           INNER JOIN departments dept ON dept.id = fac.department_id' . $whereSql . '
           GROUP BY fac.id, fac.employee_id, fac.full_name, fac.designation, dept.code
           ORDER BY avg_rating DESC, response_count DESC';
$facStmt = $pdo->prepare($facSql);
$facStmt->execute($whereParams);
$facultySummary = $facStmt->fetchAll();

// 3. Subject-wise Summary
$subSql = 'SELECT sub.id, sub.subject_code, sub.subject_name, sub.semester, dept.code AS dept_code,
                  fac.full_name AS faculty_name,
                  COUNT(fb.id) AS response_count,
                  ROUND(AVG(fb.average_rating), 2) AS avg_rating
           FROM feedback fb
           INNER JOIN subjects sub ON sub.id = fb.subject_id
           INNER JOIN departments dept ON dept.id = sub.department_id
           INNER JOIN faculty fac ON fac.id = fb.faculty_id' . $whereSql . '
           GROUP BY sub.id, sub.subject_code, sub.subject_name, sub.semester, dept.code, fac.full_name
           ORDER BY avg_rating DESC, sub.subject_code ASC';
$subStmt = $pdo->prepare($subSql);
$subStmt->execute($whereParams);
$subjectSummary = $subStmt->fetchAll();

// 4. Parameter-wise Breakdown
$paramSql = 'SELECT fp.title, COUNT(fr.id) AS response_count,
                    ROUND(AVG(fr.rating), 2) AS avg_rating
             FROM feedback_responses fr
             INNER JOIN feedback fb ON fb.id = fr.feedback_id
             INNER JOIN subjects sub ON sub.id = fb.subject_id
             INNER JOIN feedback_parameters fp ON fp.id = fr.parameter_id' . $whereSql . '
             GROUP BY fp.id, fp.title, fp.display_order
             ORDER BY fp.display_order ASC, fp.id ASC';
$paramStmt = $pdo->prepare($paramSql);
$paramStmt->execute($whereParams);
$paramSummary = $paramStmt->fetchAll();

// 5. Comments Digest
$commSql = 'SELECT fb.id, fb.average_rating, fb.comments, fb.feedback_period, fb.is_demo, fb.submitted_at,
                   sub.subject_code, sub.subject_name, fac.full_name AS faculty_name
            FROM feedback fb
            INNER JOIN subjects sub ON sub.id = fb.subject_id
            INNER JOIN faculty fac ON fac.id = fb.faculty_id' . $whereSql . '
            AND fb.comments IS NOT NULL AND TRIM(fb.comments) <> ""
            ORDER BY fb.submitted_at DESC';
$commStmt = $pdo->prepare($commSql);
$commStmt->execute($whereParams);
$commentsList = $commStmt->fetchAll();

$topFaculty = $facultySummary[0] ?? null;
$queryArr = [
    'dept_id'    => $filterDept ?: '',
    'faculty_id' => $filterFaculty ?: '',
    'subject_id' => $filterSubject ?: '',
    'period'     => $filterPeriod,
    'origin'     => $filterOrigin,
    'export'     => 'csv',
];
$csvUrl = url('/admin/reports.php?' . http_build_query($queryArr));

$pageTitle = 'Feedback Reports';
require __DIR__ . '/../includes/admin_layout_start.php';
?>

<!-- Official Print-Only Report Header -->
<div class="print-only-header">
  <h1 style="margin:0;font-size:20px;color:#0f2952;"><?= e(get_college_name()) ?></h1>
  <div style="font-size:14px;color:#334155;margin-top:4px;">
    <strong>Official Faculty &amp; Course Feedback Analytics Report</strong>
  </div>
  <div style="font-size:12px;color:#475569;margin-top:6px;">
    Generated On: <?= date('d M Y, h:i A') ?> &bull;
    Generated By: <?= e($admin['full_name']) ?> &bull;
    Period Filter: <?= e($filterPeriod !== '' ? $filterPeriod : 'All Periods') ?>
  </div>
</div>

<!-- Filter & Action Bar -->
<div class="card no-print">
  <div class="card-header">
    <div>
      <h2 class="card-title"><?= svg_icon('bar-chart') ?> Feedback Report Generator &amp; Analytics</h2>
      <p class="card-subtitle">Analyze faculty ratings, parameter averages, and student feedback comments.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= e($csvUrl) ?>" class="btn btn-secondary btn-sm">
        <?= svg_icon('download') ?> Export CSV
      </a>
      <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
        <?= svg_icon('printer') ?> Print Feedback Report
      </button>
    </div>
  </div>
  <div class="card-body" style="background:#f8fbff;">
    <form method="GET" action="<?= e(url('/admin/reports.php')) ?>" class="filter-bar">
      <div class="filter-item">
        <label class="form-label" for="r_dept">Department</label>
        <select name="dept_id" id="r_dept" class="form-control">
          <option value="">All Departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['id'] ?>" <?= $filterDept === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['code'] . ' - ' . $d['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item">
        <label class="form-label" for="r_faculty">Faculty</label>
        <select name="faculty_id" id="r_faculty" class="form-control">
          <option value="">All Faculty</option>
          <?php foreach ($facultyList as $f): ?>
            <option value="<?= (int) $f['id'] ?>" <?= $filterFaculty === (int) $f['id'] ? 'selected' : '' ?>><?= e($f['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item">
        <label class="form-label" for="r_subject">Subject</label>
        <select name="subject_id" id="r_subject" class="form-control">
          <option value="">All Subjects</option>
          <?php foreach ($subjectList as $s): ?>
            <option value="<?= (int) $s['id'] ?>" <?= $filterSubject === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['subject_code'] . ' - ' . $s['subject_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:190px;">
        <label class="form-label" for="r_period">Period</label>
        <select name="period" id="r_period" class="form-control">
          <option value="">All Periods</option>
          <?php foreach ($periods as $p): ?>
            <option value="<?= e($p) ?>" <?= $filterPeriod === $p ? 'selected' : '' ?>><?= e($p) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-item" style="max-width:170px;">
        <label class="form-label" for="r_origin">Origin</label>
        <select name="origin" id="r_origin" class="form-control">
          <option value="all" <?= $filterOrigin === 'all' ? 'selected' : '' ?>>All Records</option>
          <option value="live" <?= $filterOrigin === 'live' ? 'selected' : '' ?>>Live Only</option>
          <option value="demo" <?= $filterOrigin === 'demo' ? 'selected' : '' ?>>Demo Samples</option>
        </select>
      </div>

      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><?= svg_icon('filter') ?> Generate</button>
        <a href="<?= e(url('/admin/reports.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<?php if ((int) ($kpi['demo_count'] ?? 0) > 0): ?>
  <div class="alert alert-info">
    <span class="alert-icon"><?= svg_icon('info') ?></span>
    <div class="alert-body">
      Report includes <strong><?= (int) $kpi['demo_count'] ?></strong> pre-loaded <span class="badge badge-demo">Demo Sample</span> record(s). Use the Origin filter above to view <strong>Live Only</strong> student submissions separately.
    </div>
  </div>
<?php endif; ?>

<div class="stats-grid">
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Feedback Count</div>
      <div class="stat-value"><?= (int) $kpi['total_responses'] ?></div>
      <div class="stat-sub">Matching applied filters</div>
    </div>
    <div class="stat-icon"><?= svg_icon('message-square', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-green">
    <div>
      <div class="stat-label">Overall Average Rating</div>
      <div class="stat-value"><?= number_format((float) $kpi['overall_avg'], 2) ?></div>
      <div class="stat-sub">Out of 5.00 scale</div>
    </div>
    <div class="stat-icon"><?= svg_icon('star-filled', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-indigo">
    <div>
      <div class="stat-label">Top Rated Faculty</div>
      <div class="stat-value" style="font-size:1.25rem;"><?= $topFaculty ? e($topFaculty['full_name']) : '—' ?></div>
      <div class="stat-sub"><?= $topFaculty ? number_format((float) $topFaculty['avg_rating'], 2) . ' / 5.00 (' . (int) $topFaculty['response_count'] . ' reviews)' : 'No data' ?></div>
    </div>
    <div class="stat-icon"><?= svg_icon('award', 'icon-lg') ?></div>
  </div>

  <div class="stat-card stat-amber">
    <div>
      <div class="stat-label">Written Comments</div>
      <div class="stat-value"><?= (int) $kpi['comment_count'] ?></div>
      <div class="stat-sub">Qualitative observations</div>
    </div>
    <div class="stat-icon"><?= svg_icon('clipboard', 'icon-lg') ?></div>
  </div>
</div>

<!-- Parameter Breakdown -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('sliders') ?> Parameter-wise Average Score Breakdown</h3>
    </div>
  </div>
  <div class="card-body">
    <?php if (empty($paramSummary)): ?>
      <div class="empty-state"><p>No parameter ratings found for the current filters.</p></div>
    <?php else: ?>
      <div class="form-grid">
        <?php foreach ($paramSummary as $ps): ?>
          <?php $pct = ((float) $ps['avg_rating'] / 5) * 100; ?>
          <div style="padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:#f8fbff;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
              <strong style="color:var(--navy-900);"><?= e($ps['title']) ?></strong>
              <span style="font-weight:800;color:var(--blue-700);"><?= number_format((float) $ps['avg_rating'], 2) ?> / 5.00</span>
            </div>
            <div class="progress-track">
              <div class="progress-fill <?= (float) $ps['avg_rating'] >= 4.2 ? 'success' : '' ?>" style="width:<?= number_format($pct, 1) ?>%;"></div>
            </div>
            <div style="font-size:0.76rem;color:var(--text-muted);margin-top:5px;">Based on <?= (int) $ps['response_count'] ?> response(s)</div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Faculty-wise Summary -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('user-check') ?> Faculty-wise Evaluation Summary</h3>
    </div>
  </div>
  <?php if (empty($facultySummary)): ?>
    <div class="empty-state"><p>No faculty feedback matched the selected criteria.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Emp ID</th>
            <th>Faculty Name</th>
            <th>Department</th>
            <th>Subjects</th>
            <th>Responses</th>
            <th>Range (Min–Max)</th>
            <th>Average Rating</th>
            <th>Performance Grade</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($facultySummary as $row): ?>
            <?php $grade = rating_badge((float) $row['avg_rating']); ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($row['employee_id']) ?></span></td>
              <td>
                <strong><?= e($row['full_name']) ?></strong>
                <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($row['designation']) ?></div>
              </td>
              <td><?= e($row['dept_code']) ?></td>
              <td><?= (int) $row['subject_count'] ?></td>
              <td><strong><?= (int) $row['response_count'] ?></strong></td>
              <td><?= number_format((float) $row['min_rating'], 2) ?> &ndash; <?= number_format((float) $row['max_rating'], 2) ?></td>
              <td><?= render_stars((float) $row['avg_rating']) ?></td>
              <td><span class="badge <?= e($grade['class']) ?>"><?= e($grade['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Subject-wise Summary -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('book-open') ?> Subject-wise Evaluation Summary</h3>
    </div>
  </div>
  <?php if (empty($subjectSummary)): ?>
    <div class="empty-state"><p>No subject feedback matched the selected criteria.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Subject Title</th>
            <th>Dept &amp; Sem</th>
            <th>Faculty</th>
            <th>Responses</th>
            <th>Average Rating</th>
            <th>Performance</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($subjectSummary as $row): ?>
            <?php $grade = rating_badge((float) $row['avg_rating']); ?>
            <tr>
              <td><span class="badge badge-primary"><?= e($row['subject_code']) ?></span></td>
              <td><strong><?= e($row['subject_name']) ?></strong></td>
              <td><?= e($row['dept_code']) ?> &bull; Sem <?= (int) $row['semester'] ?></td>
              <td><?= e($row['faculty_name']) ?></td>
              <td><strong><?= (int) $row['response_count'] ?></strong></td>
              <td><?= render_stars((float) $row['avg_rating']) ?></td>
              <td><span class="badge <?= e($grade['class']) ?>"><?= e($grade['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Comments Digest -->
<div class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title"><?= svg_icon('message-square') ?> Student Feedback Comments (<?= count($commentsList) ?>)</h3>
    </div>
  </div>
  <div class="card-body">
    <?php if (empty($commentsList)): ?>
      <div class="empty-state"><p>No written student comments match the selected filters.</p></div>
    <?php else: ?>
      <div style="display:grid;gap:12px;">
        <?php foreach ($commentsList as $c): ?>
          <div style="padding:14px 18px;border:1px solid var(--border);border-radius:10px;background:#f8fbff;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
              <div>
                <strong><?= e($c['subject_code']) ?> &mdash; <?= e($c['subject_name']) ?></strong>
                <span style="color:var(--text-muted);font-size:0.86rem;"> &bull; <?= e($c['faculty_name']) ?></span>
                <?php if ((int) $c['is_demo'] === 1): ?>
                  <span class="badge badge-demo" style="margin-left:6px;">Demo Sample</span>
                <?php endif; ?>
              </div>
              <div style="display:flex;align-items:center;gap:10px;">
                <?= render_stars((float) $c['average_rating']) ?>
                <span style="font-size:0.78rem;color:var(--text-muted);"><?= e(format_datetime($c['submitted_at'])) ?></span>
              </div>
            </div>
            <p style="margin:0;color:var(--text-main);font-size:0.93rem;"><?= nl2br(e($c['comments'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/admin_layout_end.php'; ?>
