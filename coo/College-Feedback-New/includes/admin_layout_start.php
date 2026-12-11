<?php
declare(strict_types=1);
/**
 * Shared Admin Sidebar Layout Start
 * Expects $pageTitle (string) and $admin (array) to be defined before inclusion.
 */
$pageTitle = $pageTitle ?? 'Admin Dashboard';
$activePage = current_page();
$activePeriod = get_active_feedback_period();
$collegeName = get_college_name();

$navSections = [
    'Overview' => [
        ['href' => '/admin/dashboard.php', 'file' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'dashboard'],
    ],
    'Academic Management' => [
        ['href' => '/admin/departments.php', 'file' => 'departments.php', 'label' => 'Departments', 'icon' => 'building'],
        ['href' => '/admin/students.php',    'file' => 'students.php',    'label' => 'Students',    'icon' => 'users'],
        ['href' => '/admin/faculty.php',     'file' => 'faculty.php',     'label' => 'Faculty',     'icon' => 'user-check'],
        ['href' => '/admin/subjects.php',    'file' => 'subjects.php',    'label' => 'Subjects',    'icon' => 'book-open'],
    ],
    'Feedback & Analytics' => [
        ['href' => '/admin/parameters.php',    'file' => 'parameters.php',    'label' => 'Feedback Parameters', 'icon' => 'sliders'],
        ['href' => '/admin/feedback_list.php', 'file' => 'feedback_list.php', 'label' => 'Submitted Feedback',  'icon' => 'message-square'],
        ['href' => '/admin/reports.php',       'file' => 'reports.php',       'label' => 'Feedback Reports',    'icon' => 'bar-chart'],
    ],
    'Account' => [
        ['href' => '/admin/change_password.php', 'file' => 'change_password.php', 'label' => 'Change Password', 'icon' => 'lock'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | Admin - <?= e($collegeName) ?></title>
  <link rel="stylesheet" href="<?= e(url('/assets/css/style.css')) ?>">
</head>
<body>
<div class="admin-shell">
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <aside class="admin-sidebar" id="adminSidebar" aria-label="Admin Navigation">
    <div class="sidebar-brand">
      <div class="sidebar-logo">
        <?= svg_icon('graduation-cap', 'icon-lg') ?>
      </div>
      <div>
        <div class="sidebar-title"><?= e($collegeName) ?></div>
        <div class="sidebar-subtitle">Admin Control Center</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <?php foreach ($navSections as $sectionTitle => $items): ?>
        <div class="nav-section-label"><?= e($sectionTitle) ?></div>
        <?php foreach ($items as $item): ?>
          <a href="<?= e(url($item['href'])) ?>" class="sidebar-link <?= $activePage === $item['file'] ? 'active' : '' ?>">
            <?= svg_icon($item['icon']) ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= e(url('/admin/logout.php')) ?>" class="sidebar-link" style="color:#fecaca;">
        <?= svg_icon('log-out') ?>
        <span>Logout</span>
      </a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Menu">
          <?= svg_icon('menu') ?>
        </button>
        <h1 class="page-heading"><?= e($pageTitle) ?></h1>
      </div>

      <div class="topbar-right">
        <span class="badge badge-primary" title="Current Configured Feedback Period">
          <?= svg_icon('calendar') ?>
          <span><?= e($activePeriod) ?></span>
        </span>
        <div class="user-pill">
          <div class="user-avatar"><?= e(strtoupper(substr($admin['full_name'] ?? 'A', 0, 1))) ?></div>
          <div class="user-meta">
            <div class="user-meta-name"><?= e($admin['full_name'] ?? 'Administrator') ?></div>
            <div class="user-meta-role"><?= e($admin['role'] ?? 'Admin') ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="content-area">
      <?= render_flash() ?>
