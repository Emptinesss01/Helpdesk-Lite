<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('technician');

$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$roleFilter = $_GET['role'] ?? '';
$stateFilter = $_GET['state'] ?? '';
$roleFilter = is_string($roleFilter) && in_array($roleFilter, ['technician', 'employee'], true) ? $roleFilter : '';
$stateFilter = is_string($stateFilter) && in_array($stateFilter, ['active', 'inactive'], true) ? $stateFilter : '';

$conditions = [];
$parameters = [];
if ($search !== '') {
    $conditions[] = '(name LIKE :name_search OR email LIKE :email_search)';
    $parameters['name_search'] = '%' . $search . '%';
    $parameters['email_search'] = '%' . $search . '%';
}
if ($roleFilter !== '') {
    $conditions[] = 'role = :role';
    $parameters['role'] = $roleFilter;
}
if ($stateFilter !== '') {
    $conditions[] = 'is_active = :is_active';
    $parameters['is_active'] = $stateFilter === 'active' ? 1 : 0;
}

$userSql = 'SELECT id, name, email, role, is_active, created_at FROM users';
if ($conditions !== []) {
    $userSql .= ' WHERE ' . implode(' AND ', $conditions);
}
$userSql .= ' ORDER BY name';

try {
    $userQuery = db()->prepare($userSql);
    $userQuery->execute($parameters);
    $users = $userQuery->fetchAll();
} catch (PDOException $exception) {
    render_database_error('user management', $exception);
}

$pageTitle = 'Users';
$currentNav = 'users';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading heading-row">
    <div>
        <p class="eyebrow">ACCOUNT DIRECTORY</p>
        <h2>Manage users</h2>
        <p class="muted">Create accounts, update access, and deactivate users who no longer need access.</p>
    </div>
</section>

<section class="panel user-create-panel">
    <div class="panel-heading"><div><h3>Add a user</h3><p class="muted">New accounts can sign in as soon as they are created.</p></div></div>
    <form method="post" action="<?= e(app_url('actions/create-user.php')) ?>" class="user-create-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="new-name">Full name</label><input id="new-name" name="name" type="text" maxlength="120" required></div>
        <div class="field"><label for="new-email">Work email</label><input id="new-email" name="email" type="email" maxlength="190" required></div>
        <div class="field"><label for="new-role">Role</label>
            <select id="new-role" name="role" required>
                <option value="employee">Employee</option>
                <option value="technician">IT technician</option>
            </select>
        </div>
        <div class="field"><label for="new-password">Initial password</label><input id="new-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></div>
        <button class="button button-primary user-create-submit" type="submit">Create account</button>
        <p class="field-hint user-password-hint">Use at least 12 characters and no more than 72 bytes. Passwords are stored as secure hashes.</p>
    </form>
</section>

<section class="panel users-panel">
    <form method="get" action="<?= e(app_url('pages/users.php')) ?>" class="filter-bar">
        <div class="search-field"><label class="sr-only" for="user-search">Search users</label><input id="user-search" name="q" type="search" value="<?= e($search) ?>" placeholder="Search name or email"></div>
        <label class="sr-only" for="user-role-filter">Role</label>
        <select id="user-role-filter" name="role">
            <option value="">All roles</option>
            <option value="employee" <?= $roleFilter === 'employee' ? 'selected' : '' ?>>Employee</option>
            <option value="technician" <?= $roleFilter === 'technician' ? 'selected' : '' ?>>IT technician</option>
        </select>
        <label class="sr-only" for="user-state-filter">Account status</label>
        <select id="user-state-filter" name="state">
            <option value="">All account states</option>
            <option value="active" <?= $stateFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $stateFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <button class="button button-quiet" type="submit">Filter</button>
    </form>
    <div class="users-panel-heading"><h3><?= e(count($users)) ?> <?= count($users) === 1 ? 'user' : 'users' ?></h3></div>
    <?php if ($users === []): ?>
        <div class="list-empty"><h3>No matching users</h3><p>Try changing the filters or create a new account.</p></div>
    <?php else: ?>
        <div class="user-card-grid">
            <?php foreach ($users as $account): ?>
                <?php $isCurrentUser = (int) $account['id'] === current_user()['id']; ?>
                <article class="user-card">
                    <div class="user-card-heading">
                        <div class="user-card-avatar" aria-hidden="true"><?= e(strtoupper(substr($account['name'], 0, 1))) ?></div>
                        <div class="user-card-identity"><strong><?= e($account['name']) ?></strong><span><?= e($account['email']) ?></span></div>
                        <span class="account-state <?= (bool) $account['is_active'] ? 'account-active' : 'account-inactive' ?>"><?= (bool) $account['is_active'] ? 'Active' : 'Inactive' ?></span>
                    </div>
                    <form method="post" action="<?= e(app_url('actions/update-user.php')) ?>" class="user-edit-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="user_id" value="<?= e($account['id']) ?>">
                        <label for="user-name-<?= e($account['id']) ?>">Full name</label>
                        <input id="user-name-<?= e($account['id']) ?>" name="name" type="text" maxlength="120" required value="<?= e($account['name']) ?>">
                        <label for="user-email-<?= e($account['id']) ?>">Work email</label>
                        <input id="user-email-<?= e($account['id']) ?>" name="email" type="email" maxlength="190" required value="<?= e($account['email']) ?>">
                        <div class="user-edit-row">
                            <div><label for="user-role-<?= e($account['id']) ?>">Role</label>
                                <?php if ($isCurrentUser): ?>
                                    <input type="hidden" name="role" value="technician">
                                    <select id="user-role-<?= e($account['id']) ?>" disabled><option selected>IT technician</option></select>
                                <?php else: ?>
                                    <select id="user-role-<?= e($account['id']) ?>" name="role">
                                        <option value="employee" <?= $account['role'] === 'employee' ? 'selected' : '' ?>>Employee</option>
                                        <option value="technician" <?= $account['role'] === 'technician' ? 'selected' : '' ?>>IT technician</option>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <div><label for="user-state-<?= e($account['id']) ?>">Access</label>
                                <?php if ($isCurrentUser): ?>
                                    <input type="hidden" name="is_active" value="1">
                                    <select id="user-state-<?= e($account['id']) ?>" disabled><option selected>Active</option></select>
                                <?php else: ?>
                                    <select id="user-state-<?= e($account['id']) ?>" name="is_active">
                                        <option value="1" <?= (bool) $account['is_active'] ? 'selected' : '' ?>>Active</option>
                                        <option value="0" <?= !(bool) $account['is_active'] ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                <?php endif; ?>
                            </div>
                        </div>
                        <label for="user-password-<?= e($account['id']) ?>">Reset password <span class="optional">(leave blank to keep current)</span></label>
                        <input id="user-password-<?= e($account['id']) ?>" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password">
                        <button class="button button-quiet user-save-button" type="submit">Save user</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
