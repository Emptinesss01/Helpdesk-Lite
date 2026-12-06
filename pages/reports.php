<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('technician');

try {
    $pdo = db();
    $totalTickets = (int) $pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn();

    $statusCounts = array_fill_keys(TICKET_STATUSES, 0);
    foreach ($pdo->query('SELECT status, COUNT(*) AS ticket_count FROM tickets GROUP BY status')->fetchAll() as $row) {
        $statusCounts[$row['status']] = (int) $row['ticket_count'];
    }

    $categoryCounts = array_fill_keys(TICKET_CATEGORIES, 0);
    foreach ($pdo->query('SELECT category, COUNT(*) AS ticket_count FROM tickets GROUP BY category')->fetchAll() as $row) {
        $categoryCounts[$row['category']] = (int) $row['ticket_count'];
    }

    $priorityCounts = array_fill_keys(TICKET_PRIORITIES, 0);
    foreach ($pdo->query('SELECT priority, COUNT(*) AS ticket_count FROM tickets GROUP BY priority')->fetchAll() as $row) {
        $priorityCounts[$row['priority']] = (int) $row['ticket_count'];
    }

    $resolution = $pdo->query(
        "SELECT COUNT(*) AS resolved_count,
                COALESCE(AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)), 0) AS average_minutes
         FROM tickets
         WHERE resolved_at IS NOT NULL AND status IN ('Resolved', 'Closed')"
    )->fetch();
} catch (PDOException $exception) {
    render_database_error('reports', $exception);
}

$averageMinutes = (int) round((float) $resolution['average_minutes']);
$averageDuration = intdiv($averageMinutes, 60) . 'h ' . ($averageMinutes % 60) . 'm';
$resolvedCount = (int) $resolution['resolved_count'];
$pageTitle = 'Reports';
$currentNav = 'reports';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading heading-row">
    <div>
        <p class="eyebrow">SERVICE DESK ANALYTICS</p>
        <h2>Ticket reports</h2>
        <p class="muted">A live view of workload, priorities, and resolution performance.</p>
    </div>
    <span class="report-total"><?= e($totalTickets) ?> total tickets</span>
</section>

<section class="report-summary-grid">
    <article class="report-summary">
        <span class="summary-label">Tickets resolved</span>
        <strong><?= e($resolvedCount) ?></strong>
        <span class="summary-detail">Resolved or closed tickets</span>
    </article>
    <article class="report-summary">
        <span class="summary-label">Average resolution time</span>
        <strong><?= e($averageDuration) ?></strong>
        <span class="summary-detail">Across tickets with a resolution date</span>
    </article>
    <article class="report-summary">
        <span class="summary-label">Resolution coverage</span>
        <strong><?= e($totalTickets > 0 ? (int) round(($resolvedCount / $totalTickets) * 100) : 0) ?>%</strong>
        <span class="summary-detail">Share of all tickets resolved or closed</span>
    </article>
</section>

<div class="reports-grid">
    <?php
    $charts = [
        ['title' => 'Tickets by status', 'counts' => $statusCounts, 'class' => 'status-chart'],
        ['title' => 'Tickets by category', 'counts' => $categoryCounts, 'class' => 'category-chart'],
        ['title' => 'Tickets by priority', 'counts' => $priorityCounts, 'class' => 'priority-chart'],
    ];
    foreach ($charts as $chart):
        $maximum = max($chart['counts'] ?: [0]);
    ?>
        <section class="panel report-panel">
            <div class="panel-heading"><div><h3><?= e($chart['title']) ?></h3><p class="muted">Distribution across all tickets</p></div></div>
            <div class="report-chart <?= e($chart['class']) ?>">
                <?php foreach ($chart['counts'] as $label => $count): ?>
                    <?php $width = $maximum > 0 ? (int) round(($count / $maximum) * 100) : 0; ?>
                    <div class="chart-row">
                        <div class="chart-label"><span><?= e($label) ?></span><strong><?= e($count) ?></strong></div>
                        <div class="distribution-track"><span class="distribution-fill" style="width: <?= e($width) ?>%"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
