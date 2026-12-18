<?php
declare(strict_types=1);

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';

/**
 * Start the PHP session once per request with cookie settings compatible with SPA CORS calls.
 */
function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Return the current admin session if present and still active in DB, otherwise null.
 */
function current_admin(bool $refreshFromDb = true): ?array
{
    auth_start_session();
    $sessionAdmin = $_SESSION['admin'] ?? null;
    if (!is_array($sessionAdmin) || !isset($sessionAdmin['id'])) {
        return null;
    }

    if (!$refreshFromDb) {
        return $sessionAdmin;
    }

    $statement = db()->prepare(
        'SELECT id, login_id FROM admins WHERE id = :id AND actived_flag = 1 LIMIT 1'
    );
    $statement->execute(['id' => (int) $sessionAdmin['id']]);
    $row = $statement->fetch();
    if ($row === false) {
        unset($_SESSION['admin']);
        return null;
    }

    $_SESSION['admin']['id'] = (int) $row['id'];
    $_SESSION['admin']['login_id'] = $row['login_id'];
    $_SESSION['admin']['role'] = 'admin';

    return $_SESSION['admin'];
}

/**
 * Return the current user session after re-checking users.status = 1 in DB on every request.
 */
function current_user(): ?array
{
    auth_start_session();
    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser) || !isset($sessionUser['id'])) {
        return null;
    }

    // Re-read status on every request: if status != 1, destroy the user session immediately.
    $statement = db()->prepare(
        'SELECT id, email, name, avatar, status FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => (int) $sessionUser['id']]);
    $row = $statement->fetch();
    if ($row === false || (int) $row['status'] !== 1) {
        unset($_SESSION['user']);
        return null;
    }

    $_SESSION['user']['id'] = (int) $row['id'];
    $_SESSION['user']['email'] = $row['email'];
    $_SESSION['user']['name'] = $row['name'];
    $_SESSION['user']['avatar'] = $row['avatar'] ?? '';
    $_SESSION['user']['role'] = 'user';

    return $_SESSION['user'];
}

/**
 * Require an authenticated admin session ($_SESSION['admin']).
 */
function require_admin(): array
{
    $admin = current_admin();
    if ($admin !== null) {
        return $admin;
    }

    if (current_user() !== null) {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng quản trị.');
    }

    throw new ApiException(401, 'Vui lòng đăng nhập với tài khoản quản trị.');
}

/**
 * Require an authenticated active user session ($_SESSION['user']).
 */
function require_user(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    if (current_admin(false) !== null) {
        throw new ApiException(403, 'Chức năng này chỉ dành cho tài khoản giáo vụ.');
    }

    throw new ApiException(401, 'Vui lòng đăng nhập để tiếp tục.');
}

/**
 * Return the authenticated user ID or abort with HTTP 401/403.
 */
function auth_user_id(): int
{
    return (int) require_user()['id'];
}

/**
 * Return the authenticated admin ID or abort with HTTP 401/403.
 */
function auth_admin_id(): int
{
    return (int) require_admin()['id'];
}
