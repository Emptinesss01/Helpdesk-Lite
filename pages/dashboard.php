<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$isTechnician = current_user()['role'] === 'technician';
$scopeSql = $isTechnician ? '' : ' WHERE requester_id = :requester_id';
$parameters = $isTechnician ? [] : ['requester_id' => current_user()['id']];

try {
    $statistics = db()->prepare(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(status = \'Open\'), 0) AS open_count,
                COALESCE(SUM(status = \'In Progress\'), 0) AS progress_count,
                COALESCE(SUM(status = \'Resolved\'), 0) AS resolved_count,
                COALESCE(SUM(priority IN (\'High\', \'Critical\')), 0) AS high_count
         FROM tickets' . $scopeSql
    );
    $statistics->execute($parameters);
    $metrics = $statistics->fetch();

    $statusQuery = db()->prepare(
        'SELECT status, COUNT(*) AS ticket_count FROM tickets' . $scopeSql . ' GROUP BY status'
    );
    $statusQuery->execute($parameters);
    $distribution = array_fill_keys(TICKET_STATUSES, 0);
    foreach ($statusQuery->fetchAll() as $row) {
        $distribution[$row['status']] = (int) $row['ticket_count'];
    }

    $recentSql = 'SELECT t.id, t.title, t.status, t.priority, t.created_at,
                         requester.name AS requester_name
                  FROM tickets t
                  JOIN users requester ON requester.id = t.requester_id';
    if (!$isTechnician) {
        $recentSql .= ' WHERE t.requester_id = :requester_id';
    }
    $recentSql .= ' ORDER BY t.created_at DESC LIMIT 6';
    $recentQuery = db()->prepare($recentSql);
    $recentQuery->execute($parameters);
    $recentTickets = $recentQuery->fetchAll();

    $activitySql = 'SELECT h.event_type, h.created_at, actor.name AS actor_name,
                           t.id AS ticket_id, t.title AS ticket_title
                    FROM ticket_history h
                    JOIN users actor ON actor.id = h.actor_id
                    JOIN tickets t ON t.id = h.ticket_id';
    if ($isTechnician) {
        $activitySql .= ' ORDER BY h.created_at DESC, h.id DESC LIMIT 8';
    } else {
        $activitySql .= " WHERE t.requester_id = :requester_id
                          AND NOT (h.event_type = 'comment_added' AND h.new_value LIKE 'internal:%')
                          ORDER BY h.created_at DESC, h.id DESC LIMIT 8";
    }
    $activityQuery = db()->prepare($activitySql);
    $activityQuery->execute($parameters);
    $recentActivity = $activityQuery->fetchAll();
} catch (PDOException $exception) {
    render_database_error('dashboard', $exception);
}

$pageTitle = 'Dashboard';
$currentNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
$activityLabels = [
    'ticket_created' => 'Ticket submitted',
    'title_changed' => 'Ticket title updated',
    'description_changed' => 'Incident details updated',
    'category_changed' => 'Category changed',
    'priority_changed' => 'Priority changed',
    'status_changed' => 'Status changed',
    'assignment_changed' => 'Technician assignment changed',
    'comment_added' => 'Ticket update added',
    'resolution_changed' => 'Resolution details updated',
];
?>
<section class="page-heading heading-row">
    <div>
        <h2><?= $isTechnician ? 'The service desk' : 'Your support requests' ?></h2>
        <p class="muted"><?= $isTechnician ? 'A current view of the team’s workload.' : 'A current view of your open and resolved requests.' ?></p>
    </div>
    <a class="button button-primary" href="<?= e(app_url('pages/create-ticket.php')) ?>">New ticket</a>
</section>

<section class="metric-grid" aria-label="Ticket statistics">
    <article class="metric-card">
        <span class="metric-label">Total tickets</span>
        <strong><?= e((int) $metrics['total']) ?></strong>
    </article>
    <article class="metric-card">
        <span class="metric-label">Open</span>
        <strong><?= e((int) $metrics['open_count']) ?></strong>
    </article>
    <article class="metric-card">
        <span class="metric-label">In progress</span>
        <strong><?= e((int) $metrics['progress_count']) ?></strong>
    </article>
    <article class="metric-card">
        <span class="metric-label">Resolved</span>
        <strong><?= e((int) $metrics['resolved_count']) ?></strong>
    </article>
    <article class="metric-card">
        <span class="metric-label">High priority</span>
        <strong><?= e((int) $metrics['high_count']) ?></strong>
    </article>
</section>

<div class="dashboard-grid">
    <section class="panel dashboard-panel">
        <div class="panel-heading"><div><h3>Recent tickets</h3><p class="muted">Latest requests in your workspace</p></div>
            <a class="panel-link" href="<?= e(app_url('pages/tickets.php' . ($isTechnician ? '' : '?scope=mine'))) ?>">View tickets</a>
        </div>
        <?php if ($recentTickets === []): ?>
            <div class="list-empty compact-empty"><h3>No tickets yet</h3><p>New support requests will show up here.</p></div>
        <?php else: ?>
            <div class="recent-ticket-list">
                <?php foreach ($recentTickets as $ticket): ?>
                    <a class="recent-ticket" href="<?= e(app_url('pages/ticket-details.php?id=' . $ticket['id'])) ?>">
                        <span class="recent-ticket-main">
                            <strong><?= e($ticket['title']) ?></strong>
                            <span>HD-<?= e(str_pad((string) $ticket['id'], 6, '0', STR_PAD_LEFT)) ?> | <?= e($ticket['requester_name']) ?> | <?= e(date('M j', strtotime($ticket['created_at']))) ?></span>
                        </span>
                        <span class="status-pill status-<?= e(strtolower(str_replace(' ', '-', $ticket['status']))) ?>"><?= e($ticket['status']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel dashboard-panel">
        <div class="panel-heading"><div><h3>Status distribution</h3><p class="muted">Tickets by current status</p></div></div>
        <div class="distribution-list">
            <?php foreach ($distribution as $statusName => $count): ?>
                <?php $width = (int) $metrics['total'] > 0 ? (int) round(($count / (int) $metrics['total']) * 100) : 0; ?>
                <div class="distribution-row">
                    <div class="distribution-label"><span><?= e($statusName) ?></span><strong><?= e($count) ?></strong></div>
                    <div class="distribution-track"><span class="distribution-fill fill-<?= e(strtolower(str_replace(' ', '-', $statusName))) ?>" style="width: <?= e($width) ?>%"></span></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel dashboard-panel activity-panel">
        <div class="panel-heading"><div><h3>Recent activity</h3><p class="muted">A running record of ticket changes</p></div></div>
        <?php if ($recentActivity === []): ?>
            <div class="list-empty compact-empty"><h3>No recent activity</h3><p>Ticket updates will appear here.</p></div>
        <?php else: ?>
            <ol class="activity-list">
                <?php foreach ($recentActivity as $activity): ?>
                    <li>
                        <span class="activity-marker" aria-hidden="true"></span>
                        <div>
                            <p><strong><?= e($activity['actor_name']) ?></strong> <?= e($activityLabels[$activity['event_type']] ?? 'updated a ticket') ?></p>
                            <a href="<?= e(app_url('pages/ticket-details.php?id=' . $activity['ticket_id'])) ?>"><?= e($activity['ticket_title']) ?></a>
                            <time><?= e(date('M j, Y g:i A', strtotime($activity['created_at']))) ?></time>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
