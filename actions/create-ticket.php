<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();
require_post_csrf();

$title = posted_string('title');
$description = posted_string('description');
$category = posted_string('category');
$priority = posted_string('priority');
$requesterId = current_user()['id'];

if (current_user()['role'] === 'technician') {
    $requesterInput = posted_string('requester_id');
    $validatedRequester = filter_var($requesterInput, FILTER_VALIDATE_INT);
    if ($validatedRequester === false || $validatedRequester < 1) {
        set_flash('error', 'Select an active requester for this ticket.');
        redirect(app_url('pages/create-ticket.php'));
    }
    $requesterId = $validatedRequester;
}

if (
    $title === ''
    || mb_strlen($title) > 180
    || $description === ''
    || mb_strlen($description) > 10000
    || !in_array($category, TICKET_CATEGORIES, true)
    || !in_array($priority, TICKET_PRIORITIES, true)
) {
    set_flash('error', 'Check the title, description, category, and priority, then try again.');
    redirect(app_url('pages/create-ticket.php'));
}

try {
    $pdo = db();
    if (current_user()['role'] === 'technician') {
        $requesterCheck = $pdo->prepare('SELECT id FROM users WHERE id = :id AND is_active = 1');
        $requesterCheck->execute(['id' => $requesterId]);
        if ($requesterCheck->fetchColumn() === false) {
            set_flash('error', 'Select an active requester for this ticket.');
            redirect(app_url('pages/create-ticket.php'));
        }
    }
    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'INSERT INTO tickets (title, description, requester_id, category, priority, status)
         VALUES (:title, :description, :requester_id, :category, :priority, :status)'
    );
    $statement->execute([
        'title' => $title,
        'description' => $description,
        'requester_id' => $requesterId,
        'category' => $category,
        'priority' => $priority,
        'status' => 'Open',
    ]);
    $ticketId = (int) $pdo->lastInsertId();

    $history = $pdo->prepare(
        'INSERT INTO ticket_history (ticket_id, actor_id, event_type, previous_value, new_value)
         VALUES (:ticket_id, :actor_id, :event_type, NULL, :new_value)'
    );
    $history->execute([
        'ticket_id' => $ticketId,
        'actor_id' => current_user()['id'],
        'event_type' => 'ticket_created',
        'new_value' => 'Open',
    ]);

    $pdo->commit();
    set_flash('success', 'Ticket submitted successfully.');
    redirect(app_url('pages/ticket-details.php?id=' . $ticketId));
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('HelpDesk Lite ticket creation error: ' . $exception->getMessage());
    set_flash('error', 'We could not submit your ticket. Please try again.');
    redirect(app_url('pages/create-ticket.php'));
}
