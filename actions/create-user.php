<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('technician');
require_post_csrf();

$name = posted_string('name');
$email = strtolower(posted_string('email'));
$password = posted_raw_string('password');
$role = posted_string('role');

if (
    $name === ''
    || mb_strlen($name) > 120
    || mb_strlen($email) > 190
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || trim($password) === ''
    || mb_strlen($password) < 12
    || strlen($password) > 72
    || !in_array($role, ['technician', 'employee'], true)
) {
    set_flash('error', 'Check the name, email, and role. Passwords must be 12 or more characters and no more than 72 bytes.');
    redirect(app_url('pages/users.php'));
}

try {
    $statement = db()->prepare(
        'INSERT INTO users (name, email, password_hash, role)
         VALUES (:name, :email, :password_hash, :role)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
    ]);
    set_flash('success', 'User account created.');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        set_flash('error', 'An account with that email address already exists.');
    } else {
        error_log('HelpDesk Lite user creation error: ' . $exception->getMessage());
        set_flash('error', 'We could not create the account. Please try again.');
    }
}

redirect(app_url('pages/users.php'));
