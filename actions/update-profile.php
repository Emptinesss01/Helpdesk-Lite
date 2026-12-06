<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();
require_post_csrf();

$name = posted_string('name');
$email = strtolower(posted_string('email'));
$password = posted_raw_string('password');

if (
    $name === ''
    || mb_strlen($name) > 120
    || mb_strlen($email) > 190
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || ($password !== '' && (trim($password) === '' || mb_strlen($password) < 12 || strlen($password) > 72))
) {
    set_flash('error', 'Check your name and email. A new password must be at least 12 characters and no more than 72 bytes.');
    redirect(app_url('pages/settings.php'));
}

$sql = 'UPDATE users SET name = :name, email = :email';
$parameters = [
    'name' => $name,
    'email' => $email,
    'id' => current_user()['id'],
];
if ($password !== '') {
    $sql .= ', password_hash = :password_hash';
    $parameters['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
}
$sql .= ' WHERE id = :id';

try {
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    set_flash('success', 'Your account settings have been updated.');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        set_flash('error', 'An account with that email address already exists.');
    } else {
        error_log('HelpDesk Lite profile update error: ' . $exception->getMessage());
        set_flash('error', 'We could not update your account settings. Please try again.');
    }
}

redirect(app_url('pages/settings.php'));
