<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_role('technician');
require_post_csrf();

$ticketId = filter_var(posted_string('ticket_id'), FILTER_VALIDATE_INT);
$title = posted_string('title');
$description = posted_string('description');
$category = posted_string('category');
$priority = posted_string('priority');
$status = posted_string('status');
$resolution = posted_string('resolution_details');
$assigneeInput = posted_string('assigned_technician_id');
$assigneeId = null;

if ($ticketId === false || $ticketId < 1) {
    set_flash('error', 'The ticket could not be identified.');
    redirect(app_url('pages/tickets.php'));
}

if ($assigneeInput !== '') {
    $validatedAssignee = filter_var($assigneeInput, FILTER_VALIDATE_INT);
    if ($validatedAssignee === false || $validatedAssignee < 1) {
        set_flash('error', 'Choose a valid active technician.');
        redirect(app_url('pages/ticket-details.php?id=' . max(0, (int) $ticketId)));
    }
    $assigneeId = $validatedAssignee;
}

if (
    $title === ''
    || mb_strlen($title) > 180
    || $description === ''
    || mb_strlen($description) > 10000
    || !in_array($category, TICKET_CATEGORIES, true)
    || !in_array($priority, TICKET_PRIORITIES, true)
    || !in_array($status, TICKET_STATUSES, true)
    || mb_strlen($resolution) > 5000
) {
    set_flash('error', 'Check the ticket fields and try again.');
    redirect(app_url('pages/tickets.php'));
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    $ticketQuery = $pdo->prepare(
        'SELECT id, title, description, category, priority, status, assigned_technician_id, resolution_details
         FROM tickets WHERE id = :id FOR UPDATE'
    );
    $ticketQuery->execute(['id' => $ticketId]);
    $ticket = $ticketQuery->fetch();
    if (!$ticket) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Ticket not found.');
    }

    $assigneeName = null;
    if ($assigneeId !== null) {
        $userQuery = $pdo->prepare(
            "SELECT name FROM users WHERE id = :id AND role = 'technician' AND is_active = 1"
        );
        $userQuery->execute(['id' => $assigneeId]);
        $assigneeName = $userQuery->fetchColumn();
        if ($assigneeName === false) {
            $pdo->rollBack();
            set_flash('error', 'Choose a valid active technician.');
            redirect(app_url('pages/ticket-details.php?id=' . $ticketId));
        }
    }

    $changes = [];
    foreach ([
        'title' => $title,
        'description' => $description,
        'category' => $category,
        'priority' => $priority,
        'status' => $status,
        'assigned_technician_id' => $assigneeId,
        'resolution_details' => $resolution === '' ? null : $resolution,
    ] as $field => $newValue) {
        $oldValue = $ticket[$field];
        if ((string) ($oldValue ?? '') !== (string) ($newValue ?? '')) {
            $changes[$field] = ['old' => $oldValue, 'new' => $newValue];
        }
    }

    if ($changes !== []) {
        $setParts = [];
        $updateParameters = ['id' => $ticketId];
        foreach ($changes as $field => $change) {
            $setParts[] = $field . ' = :' . $field;
            $updateParameters[$field] = $change['new'];
        }
        $setParts[] = 'updated_at = CURRENT_TIMESTAMP';

        if (isset($changes['status'])) {
            if (in_array($status, ['Resolved', 'Closed'], true)) {
                $setParts[] = 'resolved_at = COALESCE(resolved_at, CURRENT_TIMESTAMP)';
            } elseif (in_array($ticket['status'], ['Resolved', 'Closed'], true)) {
                $setParts[] = 'resolved_at = NULL';
            }
        }

        $update = $pdo->prepare('UPDATE tickets SET ' . implode(', ', $setParts) . ' WHERE id = :id');
        $update->execute($updateParameters);

        $fieldLabels = [
            'title' => 'title_changed',
            'description' => 'description_changed',
            'category' => 'category_changed',
            'priority' => 'priority_changed',
            'status' => 'status_changed',
            'assigned_technician_id' => 'assignment_changed',
            'resolution_details' => 'resolution_changed',
        ];
        $history = $pdo->prepare(
            'INSERT INTO ticket_history (ticket_id, actor_id, event_type, previous_value, new_value)
             VALUES (:ticket_id, :actor_id, :event_type, :previous_value, :new_value)'
        );
        foreach ($changes as $field => $change) {
            $previousValue = $change['old'];
            $newValue = $change['new'];
            if ($field === 'assigned_technician_id') {
                if ($previousValue !== null) {
                    $previousUser = $pdo->prepare('SELECT name FROM users WHERE id = :id');
                    $previousUser->execute(['id' => $previousValue]);
                    $previousValue = $previousUser->fetchColumn() ?: 'Unknown technician';
                } else {
                    $previousValue = 'Unassigned';
                }
                $newValue = $assigneeName ?? 'Unassigned';
            }
            $history->execute([
                'ticket_id' => $ticketId,
                'actor_id' => current_user()['id'],
                'event_type' => $fieldLabels[$field],
                'previous_value' => $previousValue,
                'new_value' => $newValue,
            ]);
        }
    }

    $pdo->commit();
    set_flash('success', $changes === [] ? 'No ticket changes were needed.' : 'Ticket updated successfully.');
    redirect(app_url('pages/ticket-details.php?id=' . $ticketId));
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('HelpDesk Lite ticket update error: ' . $exception->getMessage());
    set_flash('error', 'We could not update this ticket. Please try again.');
    redirect(app_url('pages/tickets.php'));
}
