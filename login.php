<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (current_user() !== null) {
    redirect(app_url('index.php'));
}

$error = '';
$email = '';
$notice = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 72) {
        $error = 'Enter a valid email address and password.';
    } else {
        try {
            $statement = db()->prepare(
                'SELECT id, name, email, password_hash, role
                 FROM users
                 WHERE email = :email AND is_active = 1
                 LIMIT 1'
            );
            $statement->execute(['email' => $email]);
            $account = $statement->fetch();
        } catch (PDOException $exception) {
            error_log('HelpDesk Lite login database error: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Please try again later.';
            $account = false;
        }

        if ($account && password_verify($password, $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $account['id'],
                'name' => $account['name'],
                'email' => $account['email'],
                'role' => $account['role'],
            ];
            unset($_SESSION['csrf_token']);
            redirect(app_url('index.php'));
        }

        if (http_response_code() !== 503) {
            $error = 'The email or password you entered is incorrect.';
        }
    }
}

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="login-card">
    <a class="brand login-brand" href="<?= e(app_url('login.php')) ?>">
        <span class="brand-mark" aria-hidden="true">H</span>
        <span>HelpDesk <strong>Lite</strong></span>
    </a>
    <p class="eyebrow">WELCOME BACK</p>
    <h1>Sign in to your workspace</h1>
    <p class="muted">Access your support desk and keep work moving.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php elseif ($notice !== null): ?>
        <div class="alert alert-error" role="alert"><?= e($notice['message'] ?? '') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('login.php')) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="email">Work email</label>
        <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required autofocus>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" maxlength="72" autocomplete="current-password" required>
        <button class="button button-primary button-wide" type="submit">Sign in</button>
    </form>
    <p class="login-footnote">Need an account? Contact your IT administrator.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
