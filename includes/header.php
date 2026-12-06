<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$user = current_user();
$flashMessage = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?> | HelpDesk Lite</title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
</head>
<body>
<?php if ($user !== null): ?>
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="main-column">
            <header class="topbar">
                <div class="user-menu">
                    <div class="user-details">
                        <strong><?= e($user['name']) ?></strong>
                        <span><?= e(ucfirst($user['role'])) ?></span>
                    </div>
                    <form method="post" action="<?= e(app_url('logout.php')) ?>" data-loading-label="Signing out...">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="button button-quiet" type="submit">Sign out</button>
                    </form>
                </div>
            </header>
            <main class="page-content">
                <?php if ($flashMessage !== null): ?>
                    <div class="alert <?= $flashMessage['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
                        <?= e($flashMessage['message'] ?? '') ?>
                    </div>
                <?php endif; ?>
<?php else: ?>
    <main class="auth-page">
<?php endif; ?>
