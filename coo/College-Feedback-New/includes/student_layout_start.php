<?php
declare(strict_types=1);
/**
 * Shared Student Portal Layout Start
 * Expects $pageTitle (string) and $student (array) to be defined before inclusion.
 */
$pageTitle = $pageTitle ?? 'Student Dashboard';
$activePage = current_page();
$activePeriod = get_active_feedback_period();
$collegeName = get_college_name();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | Student Portal - <?= e($collegeName) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<div class="student-shell">
  <header class="student-navbar">
    <div class="container student-nav-inner">
      <a href="<?= e(url('/student/dashboard.php')) ?>" class="student-brand">
        <div class="sidebar-logo">
          <?= svg_icon('graduation-cap', 'icon-lg') ?>
        </div>
        <div>
          <div class="sidebar-title"><?= e($collegeName) ?></div>
          <div class="sidebar-subtitle">Student Feedback Portal</div>
        </div>
      </a>

      <nav class="student-nav-links" aria-label="Student Navigation">
        <a href="<?= e(url('/student/dashboard.php')) ?>" class="student-nav-link <?= $activePage === 'dashboard.php' ? 'active' : '' ?>">
          <?= svg_icon('dashboard') ?>
          <span>Dashboard</span>
        </a>
        <a href="<?= e(url('/student/select_feedback.php')) ?>" class="student-nav-link <?= in_array($activePage, ['select_feedback.php', 'feedback_form.php'], true) ? 'active' : '' ?>">
          <?= svg_icon('clipboard') ?>
          <span>Give Feedback</span>
        </a>
        <span class="badge" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.25);">
          <?= svg_icon('calendar') ?>
          <?= e($activePeriod) ?>
        </span>
        <span class="badge" style="background:#ffffff;color:#0f2952;">
          <?= e($student['roll_number']) ?> · <?= e($student['department_code']) ?> Sem <?= (int) $student['semester'] ?>
        </span>
        <a href="<?= e(url('/student/logout.php')) ?>" class="student-nav-link" style="background:rgba(220,38,38,.2);color:#fee2e2;">
          <?= svg_icon('log-out') ?>
          <span>Logout</span>
        </a>
      </nav>
    </div>
  </header>

  <main class="student-main">
    <div class="container">
      <?= render_flash() ?>
