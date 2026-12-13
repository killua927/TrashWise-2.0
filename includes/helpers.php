<?php
require_once __DIR__ . '/../config/config.php';

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function asset(string $path): string
{
    return BASE_URL . '/assets/' . ltrim($path, '/');
}

function url(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * CSRF token
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit(json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']));
    }
}

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function generateReference(string $prefix = 'TW'): string
{
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function formatDate(?string $dt, string $fmt = 'M d, Y g:i A'): string
{
    if (!$dt) return '—';
    return date($fmt, strtotime($dt));
}

function timeAgo(?string $dt): string
{
    if (!$dt) return '—';
    $diff = time() - strtotime($dt);
    if ($diff < 60)      return 'just now';
    if ($diff < 3600)    return floor($diff/60) . 'm ago';
    if ($diff < 86400)   return floor($diff/3600) . 'h ago';
    if ($diff < 604800)  return floor($diff/86400) . 'd ago';
    return date('M d, Y', strtotime($dt));
}

function statusLabel(string $status): string
{
    return REPORT_STATUSES[$status] ?? REQUEST_STATUSES[$status] ?? ucwords(str_replace('_', ' ', $status));
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'submitted','pending_review','under_review' => 'badge-pending',
        'verified','accepted','assigned'            => 'badge-info',
        'in_progress'                               => 'badge-progress',
        'completed','resolved'                      => 'badge-success',
        'needs_clarification','needs_information'   => 'badge-warning',
        'duplicate','invalid','rejected','cancelled','outside_coverage' => 'badge-danger',
        default                                     => 'badge-neutral',
    };
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $m = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $m;
}

function clientIp(): string
{
    return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}
