<?php
declare(strict_types=1);

/**
 * Session Guards, Login/Logout Handlers & CSRF Protection
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected  = (string) ($_SESSION['csrf_token'] ?? '');

    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        set_flash('error', 'Security verification failed or session expired. Please submit the form again.');
        $fallback = str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/')
            ? '/admin/dashboard.php'
            : (str_contains($_SERVER['REQUEST_URI'] ?? '', '/student/') ? '/student/dashboard.php' : '/index.php');
        redirect($fallback);
    }
}

/* --------------------------------------------------------------------------
 * Admin Session Management
 * -------------------------------------------------------------------------- */

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_user'] = [
        'id'        => (int) $admin['id'],
        'full_name' => $admin['full_name'],
        'username'  => $admin['username'],
        'email'     => $admin['email'],
        'role'      => $admin['role'],
    ];
}

function current_admin(): ?array
{
    return $_SESSION['admin_user'] ?? null;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin || empty($admin['id'])) {
        set_flash('warning', 'Please sign in with your administrator credentials to continue.');
        redirect('/admin/login.php');
    }

    // Re-verify against database so removed accounts cannot persist
    $stmt = get_db()->prepare('SELECT id, full_name, username, email, role FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $admin['id']]);
    $fresh = $stmt->fetch();

    if (!$fresh) {
        unset($_SESSION['admin_user']);
        set_flash('error', 'Your administrator account is no longer active.');
        redirect('/admin/login.php');
    }

    $_SESSION['admin_user'] = [
        'id'        => (int) $fresh['id'],
        'full_name' => $fresh['full_name'],
        'username'  => $fresh['username'],
        'email'     => $fresh['email'],
        'role'      => $fresh['role'],
    ];

    return $_SESSION['admin_user'];
}

function logout_admin(): void
{
    unset($_SESSION['admin_user']);
    session_regenerate_id(true);
}

/* --------------------------------------------------------------------------
 * Student Session Management
 * -------------------------------------------------------------------------- */

function login_student(array $student): void
{
    session_regenerate_id(true);
    $_SESSION['student_user'] = [
        'id'              => (int) $student['id'],
        'roll_number'     => $student['roll_number'],
        'full_name'       => $student['full_name'],
        'email'           => $student['email'],
        'department_id'   => (int) $student['department_id'],
        'department_code' => $student['department_code'] ?? '',
        'department_name' => $student['department_name'] ?? '',
        'semester'        => (int) $student['semester'],
        'academic_year'   => $student['academic_year'],
    ];
}

function current_student(): ?array
{
    return $_SESSION['student_user'] ?? null;
}

function require_student(): array
{
    $student = current_student();
    if (!$student || empty($student['id'])) {
        set_flash('warning', 'Please log in with your student account to access the portal.');
        redirect('/student/login.php');
    }

    $stmt = get_db()->prepare(
        'SELECT s.id, s.roll_number, s.full_name, s.email, s.department_id, s.semester, s.academic_year, s.status,
                d.code AS department_code, d.name AS department_name
         FROM students s
         INNER JOIN departments d ON d.id = s.department_id
         WHERE s.id = ? LIMIT 1'
    );
    $stmt->execute([(int) $student['id']]);
    $fresh = $stmt->fetch();

    if (!$fresh || $fresh['status'] !== 'active') {
        unset($_SESSION['student_user']);
        set_flash('error', 'Your student account is inactive or unavailable. Contact the administrator.');
        redirect('/student/login.php');
    }

    $_SESSION['student_user'] = [
        'id'              => (int) $fresh['id'],
        'roll_number'     => $fresh['roll_number'],
        'full_name'       => $fresh['full_name'],
        'email'           => $fresh['email'],
        'department_id'   => (int) $fresh['department_id'],
        'department_code' => $fresh['department_code'],
        'department_name' => $fresh['department_name'],
        'semester'        => (int) $fresh['semester'],
        'academic_year'   => $fresh['academic_year'],
    ];

    return $_SESSION['student_user'];
}

function logout_student(): void
{
    unset($_SESSION['student_user']);
    session_regenerate_id(true);
}
