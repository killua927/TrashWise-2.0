<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/helpers.php';

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function currentRole(): ?string
{
    return $_SESSION['role'] ?? null;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Require an authenticated user; optionally restrict to specific roles.
 */
function requireAuth(array $allowedRoles = []): void
{
    if (!isLoggedIn()) {
        redirect('/pages/login.php?error=login_required');
    }
    if (!empty($allowedRoles) && !in_array(currentRole(), $allowedRoles, true)) {
        http_response_code(403);
        include __DIR__ . '/../pages/errors/403.php';
        exit;
    }
}

function requireRole(string $role): void
{
    requireAuth([$role]);
}

function loginUser(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['user_id'];
    $_SESSION['role']          = $user['role_key'];
    $_SESSION['user']          = [
        'user_id'    => (int)$user['user_id'],
        'first_name' => $user['first_name'],
        'last_name'  => $user['last_name'],
        'email'      => $user['email'],
        'purok_id'   => $user['purok_id'] ?? null,
        'purok_name' => $user['purok_name'] ?? null,
        'photo'      => $user['profile_photo'] ?? null,
    ];
    $_SESSION['last_activity'] = time();
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}