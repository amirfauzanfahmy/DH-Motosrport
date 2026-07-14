<?php
function user(): ?array
{
    static $cachedId = null;
    static $cachedUser = null;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) return null;
    if ($cachedId === $id && $cachedUser !== null) return $cachedUser;
    $cachedId = $id;
    $cachedUser = fetch_one('SELECT id, name, email, role, phone, status, created_at FROM users WHERE id = ?', [(int)$id]);
    if (!$cachedUser || $cachedUser['status'] !== 'Active') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $cachedUser;
}

function is_logged_in(): bool { return user() !== null; }
function is_admin(): bool { return (user()['role'] ?? '') === 'admin'; }
function is_customer(): bool { return (user()['role'] ?? '') === 'customer'; }

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? url('customer/dashboard.php');
        flash('warning', 'Log in or create a customer account to continue.');
        redirect('login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((user()['role'] ?? '') !== $role) {
        flash('warning', $role === 'admin'
            ? 'Administrator access is required for that page.'
            : 'This action is available to customer accounts only.');
        redirect(role_home_path());
    }
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $_SESSION['login_at'] = time();
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function rate_limit_login(string $identifier): bool
{
    $key = hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $record = $_SESSION['_login_attempts'][$key] ?? ['count' => 0, 'first' => time()];
    if (time() - $record['first'] > 600) $record = ['count' => 0, 'first' => time()];
    $_SESSION['_login_attempts'][$key] = $record;
    return $record['count'] < 5;
}

function record_login_failure(string $identifier): void
{
    $key = hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $record = $_SESSION['_login_attempts'][$key] ?? ['count' => 0, 'first' => time()];
    $record['count']++;
    $_SESSION['_login_attempts'][$key] = $record;
}

function clear_login_failures(string $identifier): void
{
    $key = hash('sha256', strtolower($identifier) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    unset($_SESSION['_login_attempts'][$key]);
}
