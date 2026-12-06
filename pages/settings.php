<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$pageTitle = 'Settings';
$currentNav = 'settings';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">PERSONAL ACCOUNT</p>
        <h2>Account settings</h2>
        <p class="muted">Update your profile information or change your password.</p>
    </div>
</section>
<section class="panel form-panel settings-panel">
    <div class="panel-heading"><div><h3>Profile details</h3><p class="muted">Your role is managed by an IT technician.</p></div></div>
    <form method="post" action="<?= e(app_url('actions/update-profile.php')) ?>" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="profile-name">Full name</label><input id="profile-name" name="name" type="text" maxlength="120" required value="<?= e(current_user()['name']) ?>"></div>
        <div class="field"><label for="profile-email">Work email</label><input id="profile-email" name="email" type="email" maxlength="190" required value="<?= e(current_user()['email']) ?>"></div>
        <div class="field field-full"><label for="profile-password">New password <span class="optional">(leave blank to keep current)</span></label>
            <input id="profile-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password">
            <span class="field-hint">Use at least 12 characters (maximum 72 bytes). Passwords are stored as secure hashes.</span>
        </div>
        <div class="settings-meta field-full"><span>Account role</span><strong><?= e(ucfirst(current_user()['role'])) ?></strong></div>
        <div class="form-actions field-full"><button class="button button-primary" type="submit">Save settings</button></div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
