<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$ticketIdInput = filter_input(INPUT_GET, 'id', FILTER_UNSAFE_RAW);
$ticketId = is_string($ticketIdInput) ? filter_var($ticketIdInput, FILTER_VALIDATE_INT) : false;
if ($ticketId === false || $ticketId === null || $ticketId < 1) {
    http_response_code(404);
    exit('Ticket not found.');
}

$isTechnician = current_user()['role'] === 'technician';
try {
    $pdo = db();
    $ticketQuery = $pdo->prepare(
        'SELECT t.*, requester.name AS requester_name, requester.email AS requester_email,
                assigned.name AS technician_name, assigned.email AS technician_email
         FROM tickets t
         JOIN users requester ON requester.id = t.requester_id
         LEFT JOIN users assigned ON assigned.id = t.assigned_technician_id
         WHERE t.id = :id'
    );
    $ticketQuery->execute(['id' => $ticketId]);
    $ticket = $ticketQuery->fetch();

    if (!$ticket || (!$isTechnician && (int) $ticket['requester_id'] !== current_user()['id'])) {
        http_response_code(404);
        exit('Ticket not found.');
    }

    $commentSql = 'SELECT c.*, author.name AS author_name, author.role AS author_role
                   FROM ticket_comments c
                   JOIN users author ON author.id = c.author_id
                   WHERE c.ticket_id = :ticket_id';
    if (!$isTechnician) {
        $commentSql .= " AND c.visibility = 'public'";
    }
    $commentSql .= ' ORDER BY c.created_at ASC, c.id ASC';
    $commentQuery = $pdo->prepare($commentSql);
    $commentQuery->execute(['ticket_id' => $ticketId]);
    $comments = $commentQuery->fetchAll();

    $historySql = 'SELECT h.*, actor.name AS actor_name
                   FROM ticket_history h
                   JOIN users actor ON actor.id = h.actor_id
                   WHERE h.ticket_id = :ticket_id';
    if (!$isTechnician) {
        $historySql .= " AND NOT (h.event_type = 'comment_added' AND h.new_value LIKE 'internal:%')";
    }
    $historySql .= ' ORDER BY h.created_at DESC, h.id DESC';
    $historyQuery = $pdo->prepare($historySql);
    $historyQuery->execute(['ticket_id' => $ticketId]);
    $history = $historyQuery->fetchAll();

    $technicians = [];
    if ($isTechnician) {
        $technicians = $pdo->query(
            "SELECT id, name FROM users WHERE role = 'technician' AND is_active = 1 ORDER BY name"
        )->fetchAll();
    }
} catch (PDOException $exception) {
    render_database_error('ticket details', $exception);
}

$pageTitle = 'Ticket HD-' . str_pad((string) $ticket['id'], 6, '0', STR_PAD_LEFT);
$currentNav = $isTechnician && (int) $ticket['requester_id'] !== current_user()['id'] ? 'tickets' : 'my-tickets';
require __DIR__ . '/../includes/header.php';
$historyLabels = [
    'ticket_created' => 'Ticket submitted',
    'title_changed' => 'Title updated',
    'description_changed' => 'Description updated',
    'category_changed' => 'Category changed',
    'priority_changed' => 'Priority changed',
    'status_changed' => 'Status changed',
    'assignment_changed' => 'Assignment changed',
    'resolution_changed' => 'Resolution details updated',
];
?>
<div class="detail-back">
    <a href="<?= e(app_url('pages/tickets.php' . ($isTechnician && current_user()['id'] !== (int) $ticket['requester_id'] ? '' : '?scope=mine'))) ?>">Back to tickets</a>
</div>
<section class="detail-heading">
    <div>
        <p class="eyebrow">HD-<?= e(str_pad((string) $ticket['id'], 6, '0', STR_PAD_LEFT)) ?> <span class="separator">/</span> <?= e($ticket['category']) ?></p>
        <h2><?= e($ticket['title']) ?></h2>
        <p class="muted">Submitted <?= e(date('M j, Y \a\t g:i A', strtotime($ticket['created_at']))) ?></p>
    </div>
    <div class="detail-badges">
        <span class="priority-pill priority-<?= e(strtolower($ticket['priority'])) ?>"><?= e($ticket['priority']) ?> priority</span>
        <span class="status-pill status-<?= e(strtolower(str_replace(' ', '-', $ticket['status']))) ?>"><?= e($ticket['status']) ?></span>
    </div>
</section>

<div class="detail-grid">
    <div class="detail-main">
        <section class="panel detail-panel">
            <div class="panel-heading"><h3>Incident description</h3></div>
            <div class="preserve-lines"><?= nl2br(e($ticket['description'])) ?></div>
        </section>

        <?php if ($ticket['resolution_details'] !== null && $ticket['resolution_details'] !== ''): ?>
            <section class="panel resolution-panel">
                <div class="panel-heading"><h3>Resolution details</h3></div>
                <div class="preserve-lines"><?= nl2br(e($ticket['resolution_details'])) ?></div>
            </section>
        <?php endif; ?>

        <section class="panel detail-panel">
            <div class="panel-heading">
                <div><h3>Conversation &amp; troubleshooting</h3><p class="muted">Updates from the requester and support team</p></div>
            </div>
            <?php if ($comments === []): ?>
                <p class="muted empty-copy">No updates have been added to this ticket yet.</p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <article class="comment-item <?= $comment['visibility'] === 'internal' ? 'comment-internal' : '' ?>">
                            <div class="comment-avatar" aria-hidden="true"><?= e(strtoupper(substr($comment['author_name'], 0, 1))) ?></div>
                            <div class="comment-content">
                                <div class="comment-meta">
                                    <strong><?= e($comment['author_name']) ?></strong>
                                    <span><?= e(ucfirst($comment['author_role'])) ?> | <?= e(ucfirst($comment['comment_type'])) ?></span>
                                    <?php if ($comment['visibility'] === 'internal'): ?><span class="internal-tag">Internal</span><?php endif; ?>
                                    <time><?= e(date('M j, Y g:i A', strtotime($comment['created_at']))) ?></time>
                                </div>
                                <div class="preserve-lines"><?= nl2br(e($comment['body'])) ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($ticket['status'] !== 'Closed' || $isTechnician): ?>
                <form method="post" action="<?= e(app_url('actions/add-comment.php')) ?>" class="comment-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                    <label for="comment-body"><?= $isTechnician ? 'Add an update or troubleshooting note' : 'Add information to your ticket' ?></label>
                    <textarea id="comment-body" name="body" rows="4" maxlength="5000" required placeholder="Write an update..."></textarea>
                    <?php if ($isTechnician): ?>
                        <div class="comment-options">
                            <select name="comment_type" aria-label="Update type">
                                <option value="comment">Requester update</option>
                                <option value="troubleshooting">Troubleshooting note</option>
                                <option value="resolution">Resolution note</option>
                            </select>
                            <select name="visibility" aria-label="Update visibility">
                                <option value="public">Visible to requester</option>
                                <option value="internal">Internal only</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-actions"><button class="button button-primary" type="submit">Post update</button></div>
                </form>
            <?php endif; ?>
        </section>

        <section class="panel detail-panel">
            <div class="panel-heading"><h3>Ticket history</h3></div>
            <?php if ($history === []): ?>
                <p class="muted empty-copy">No history is available.</p>
            <?php else: ?>
                <ol class="history-list">
                    <?php foreach ($history as $event): ?>
                        <li>
                            <span class="history-marker" aria-hidden="true"></span>
                            <div class="history-event">
                                <strong><?= e($historyLabels[$event['event_type']] ?? 'Ticket updated') ?></strong>
                                <span><?= e($event['actor_name']) ?> | <?= e(date('M j, Y g:i A', strtotime($event['created_at']))) ?></span>
                                <?php if ($event['event_type'] === 'comment_added'): ?>
                                    <p><?= str_starts_with((string) $event['new_value'], 'internal:') ? 'Added an internal troubleshooting note' : 'Added a public update' ?></p>
                                <?php elseif ($event['event_type'] === 'ticket_created'): ?>
                                    <p>Initial status: <?= e($event['new_value']) ?></p>
                                <?php elseif ($event['previous_value'] !== null || $event['new_value'] !== null): ?>
                                    <p><?= e($event['previous_value'] ?? '-') ?> <span aria-hidden="true">-&gt;</span> <?= e($event['new_value'] ?? '-') ?></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <aside class="detail-aside">
        <section class="panel detail-panel">
            <div class="panel-heading"><h3>Request details</h3></div>
            <dl class="detail-list">
                <div><dt>Requester</dt><dd><?= e($ticket['requester_name']) ?><span><?= e($ticket['requester_email']) ?></span></dd></div>
                <div><dt>Assigned technician</dt><dd><?= e($ticket['technician_name'] ?? 'Unassigned') ?><?php if ($ticket['technician_email'] !== null): ?><span><?= e($ticket['technician_email']) ?></span><?php endif; ?></dd></div>
                <div><dt>Last updated</dt><dd><?= e(date('M j, Y g:i A', strtotime($ticket['updated_at']))) ?></dd></div>
            </dl>
        </section>

        <?php if ($isTechnician): ?>
            <section class="panel detail-panel">
                <div class="panel-heading"><h3>Manage ticket</h3></div>
                <form method="post" action="<?= e(app_url('actions/update-ticket.php')) ?>" class="manage-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="ticket_id" value="<?= e($ticket['id']) ?>">
                    <label for="edit-title">Title</label>
                    <input id="edit-title" name="title" type="text" maxlength="180" required value="<?= e($ticket['title']) ?>">
                    <label for="edit-description">Description</label>
                    <textarea id="edit-description" name="description" rows="5" maxlength="10000" required><?= e($ticket['description']) ?></textarea>
                    <label for="edit-category">Category</label>
                    <select id="edit-category" name="category">
                        <?php foreach (TICKET_CATEGORIES as $option): ?>
                            <option value="<?= e($option) ?>" <?= $ticket['category'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="edit-priority">Priority</label>
                    <select id="edit-priority" name="priority">
                        <?php foreach (TICKET_PRIORITIES as $option): ?>
                            <option value="<?= e($option) ?>" <?= $ticket['priority'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="edit-status">Status</label>
                    <select id="edit-status" name="status">
                        <?php foreach (TICKET_STATUSES as $option): ?>
                            <option value="<?= e($option) ?>" <?= $ticket['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="edit-assignee">Assigned technician</label>
                    <select id="edit-assignee" name="assigned_technician_id">
                        <option value="">Unassigned</option>
                        <?php foreach ($technicians as $technician): ?>
                            <option value="<?= e($technician['id']) ?>" <?= (int) $ticket['assigned_technician_id'] === (int) $technician['id'] ? 'selected' : '' ?>><?= e($technician['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="edit-resolution">Resolution details <span class="optional">(optional)</span></label>
                    <textarea id="edit-resolution" name="resolution_details" rows="4" maxlength="5000"><?= e($ticket['resolution_details']) ?></textarea>
                    <button class="button button-primary button-wide" type="submit">Save changes</button>
                </form>
            </section>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
