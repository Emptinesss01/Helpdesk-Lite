<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('technician');
require_post_csrf();

$userId = filter_var(posted_string('user_id'), FILTER_VALIDATE_INT);
$name = posted_string('name');
$email = strtolower(posted_string('email'));
$role = posted_string('role');
$activeInput = posted_string('is_active');
$password = posted_raw_string('password');

if (
    $userId === false
    || $userId < 1
    || $name === ''
    || mb_strlen($name) > 120
    || mb_strlen($email) > 190
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($role, ['technician', 'employee'], true)
    || !in_array($activeInput, ['0', '1'], true)
    || ($password !== '' && (trim($password) === '' || mb_strlen($password) < 12 || strlen($password) > 72))
) {
    set_flash('error', 'Check the user details. A reset password must be at least 12 characters and no more than 72 bytes.');
    redirect(app_url('pages/users.php'));
}

$isActive = $activeInput === '1' ? 1 : 0;
if (
    (int) $userId === current_user()['id']
    && ($role !== 'technician' || $isActive !== 1)
) {
    set_flash('error', 'You cannot remove your own technician access.');
    redirect(app_url('pages/users.php'));
}

try {
    $pdo = db();
    $pdo->beginTransaction();
    $userQuery = $pdo->prepare(
        'SELECT id, role, is_active FROM users WHERE id = :id FOR UPDATE'
    );
    $userQuery->execute(['id' => $userId]);
    $existingUser = $userQuery->fetch();
    if (!$existingUser) {
        $pdo->rollBack();
        set_flash('error', 'That user account no longer exists.');
        redirect(app_url('pages/users.php'));
    }

    $removingTechnicianAccess = $existingUser['role'] === 'technician'
        && (bool) $existingUser['is_active']
        && ($role !== 'technician' || $isActive !== 1);
    if ($removingTechnicianAccess) {
        $activeTechnicians = $pdo->query(
            "SELECT id FROM users WHERE role = 'technician' AND is_active = 1 FOR UPDATE"
        )->fetchAll();
        if (count($activeTechnicians) <= 1) {
            $pdo->rollBack();
            set_flash('error', 'At least one active IT technician account must remain.');
            redirect(app_url('pages/users.php'));
        }
    }

    $sql = 'UPDATE users
            SET name = :name, email = :email, role = :role, is_active = :is_active';
    $parameters = [
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'is_active' => $isActive,
        'id' => $userId,
    ];
    if ($password !== '') {
        $sql .= ', password_hash = :password_hash';
        $parameters['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }
    $sql .= ' WHERE id = :id';
    $update = $pdo->prepare($sql);
    $update->execute($parameters);
    $pdo->commit();
    set_flash('success', 'User account updated.');
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($exception->getCode() === '23000') {
        set_flash('error', 'An account with that email address already exists.');
    } else {
        error_log('HelpDesk Lite user update error: ' . $exception->getMessage());
        set_flash('error', 'We could not update that account. Please try again.');
    }
}

redirect(app_url('pages/users.php'));
