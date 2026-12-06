<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (current_user() === null) {
        redirect(app_url('login.php'));
    }

    try {
        $statement = db()->prepare(
            'SELECT id, name, email, role, is_active FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => current_user()['id']]);
        $account = $statement->fetch();
    } catch (PDOException $exception) {
        render_database_error('account authorization', $exception);
    }

    if (!$account || !(bool) $account['is_active']) {
        unset($_SESSION['user']);
        set_flash('error', 'Your account is inactive. Contact an IT administrator.');
        redirect(app_url('login.php'));
    }

    $_SESSION['user'] = [
        'id' => (int) $account['id'],
        'name' => $account['name'],
        'email' => $account['email'],
        'role' => $account['role'],
    ];
}

function require_role(string ...$roles): void
{
    require_login();

    if (!in_array(current_user()['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}
