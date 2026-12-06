<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();
require_post_csrf();

$ticketId = filter_var(posted_string('ticket_id'), FILTER_VALIDATE_INT);
$body = posted_string('body');
$isTechnician = current_user()['role'] === 'technician';
$commentType = $isTechnician ? posted_string('comment_type') : 'comment';
$visibility = $isTechnician ? posted_string('visibility') : 'public';

if (
    $ticketId === false
    || $ticketId < 1
    || $body === ''
    || mb_strlen($body) > 5000
    || !in_array($commentType, ['comment', 'troubleshooting', 'resolution'], true)
    || !in_array($visibility, ['public', 'internal'], true)
) {
    set_flash('error', 'Enter a message of up to 5,000 characters.');
    redirect(app_url('pages/tickets.php?scope=mine'));
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    $ticketQuery = $pdo->prepare(
        'SELECT id, requester_id, status, resolution_details
         FROM tickets WHERE id = :id FOR UPDATE'
    );
    $ticketQuery->execute(['id' => $ticketId]);
    $ticket = $ticketQuery->fetch();

    if (!$ticket || (!$isTechnician && (int) $ticket['requester_id'] !== current_user()['id'])) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Ticket not found.');
    }
    if (!$isTechnician && $ticket['status'] === 'Closed') {
        $pdo->rollBack();
        set_flash('error', 'Closed tickets can no longer receive updates.');
        redirect(app_url('pages/ticket-details.php?id=' . $ticketId));
    }

    $comment = $pdo->prepare(
        'INSERT INTO ticket_comments (ticket_id, author_id, comment_type, visibility, body)
         VALUES (:ticket_id, :author_id, :comment_type, :visibility, :body)'
    );
    $comment->execute([
        'ticket_id' => $ticketId,
        'author_id' => current_user()['id'],
        'comment_type' => $commentType,
        'visibility' => $visibility,
        'body' => $body,
    ]);

    $history = $pdo->prepare(
        'INSERT INTO ticket_history (ticket_id, actor_id, event_type, previous_value, new_value)
         VALUES (:ticket_id, :actor_id, :event_type, NULL, :new_value)'
    );
    $history->execute([
        'ticket_id' => $ticketId,
        'actor_id' => current_user()['id'],
        'event_type' => 'comment_added',
        'new_value' => $visibility . ':' . $commentType,
    ]);

    $touchTicket = $pdo->prepare('UPDATE tickets SET updated_at = CURRENT_TIMESTAMP WHERE id = :id');
    $touchTicket->execute(['id' => $ticketId]);

    if ($commentType === 'resolution' && $visibility === 'public') {
        $resolutionUpdate = $pdo->prepare(
            'UPDATE tickets SET resolution_details = :resolution, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $resolutionUpdate->execute(['resolution' => $body, 'id' => $ticketId]);
        $resolutionHistory = $pdo->prepare(
            'INSERT INTO ticket_history (ticket_id, actor_id, event_type, previous_value, new_value)
             VALUES (:ticket_id, :actor_id, :event_type, :previous_value, :new_value)'
        );
        $resolutionHistory->execute([
            'ticket_id' => $ticketId,
            'actor_id' => current_user()['id'],
            'event_type' => 'resolution_changed',
            'previous_value' => $ticket['resolution_details'],
            'new_value' => $body,
        ]);
    }

    $pdo->commit();
    set_flash('success', 'Your update has been added.');
    redirect(app_url('pages/ticket-details.php?id=' . $ticketId));
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('HelpDesk Lite comment error: ' . $exception->getMessage());
    set_flash('error', 'We could not save your update. Please try again.');
    redirect(app_url('pages/ticket-details.php?id=' . max(0, (int) $ticketId)));
}
