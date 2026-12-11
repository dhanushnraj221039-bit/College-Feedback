<?php
declare(strict_types=1);

/**
 * Shared Utility, Formatting, Validation & Settings Helpers
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if ($path === '' || $path === '/') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_str(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function get_str(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function validate_int_range(mixed $value, int $min, int $max): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    $filtered = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $filtered === false ? null : (int) $filtered;
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }
    $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';
    $icon = match ($type) {
        'success' => 'check-circle',
        'error'   => 'alert-circle',
        'warning' => 'alert-triangle',
        default   => 'info',
    };

    return '<div class="alert alert-' . e($type) . '" role="alert" data-auto-dismiss>'
        . '<span class="alert-icon">' . svg_icon($icon) . '</span>'
        . '<div class="alert-body">' . e($flash['message']) . '</div>'
        . '<button type="button" class="alert-close" aria-label="Dismiss">&times;</button>'
        . '</div>';
}

/**
 * Fetches all system settings once per request.
 */
function get_all_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $cache = [];
    try {
        $pdo = get_db();
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM system_settings');
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Fallback silently to defaults if settings table is unavailable
    }

    return $cache;
}

function get_setting(string $key, string $default = ''): string
{
    $settings = get_all_settings();
    return $settings[$key] ?? $default;
}

function get_active_feedback_period(): string
{
    return get_setting('active_feedback_period', DEFAULT_FEEDBACK_PERIOD);
}

function get_college_name(): string
{
    return get_setting('college_name', DEFAULT_COLLEGE_NAME);
}

function get_college_tagline(): string
{
    return get_setting('college_tagline', DEFAULT_COLLEGE_TAGLINE);
}

function rating_badge(float $rating): array
{
    if ($rating >= 4.5) {
        return ['label' => 'Excellent', 'class' => 'badge-success'];
    }
    if ($rating >= 3.75) {
        return ['label' => 'Very Good', 'class' => 'badge-info'];
    }
    if ($rating >= 3.0) {
        return ['label' => 'Good', 'class' => 'badge-primary'];
    }
    if ($rating >= 2.0) {
        return ['label' => 'Fair', 'class' => 'badge-warning'];
    }
    return ['label' => 'Needs Attention', 'class' => 'badge-danger'];
}

function render_stars(float $rating, int $max = 5): string
{
    $fullStars = (int) round($rating);
    $html = '<span class="star-display" title="' . number_format($rating, 2) . ' / ' . $max . '">';
    for ($i = 1; $i <= $max; $i++) {
        $filled = $i <= $fullStars ? 'filled' : 'empty';
        $html .= '<span class="star-item ' . $filled . '">' . svg_icon('star-filled') . '</span>';
    }
    $html .= '<span class="star-score">' . number_format($rating, 2) . '</span></span>';
    return $html;
}

function format_datetime(string $timestamp): string
{
    $dt = strtotime($timestamp);
    return $dt ? date('d M Y, h:i A', $dt) : $timestamp;
}

function current_page(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}
