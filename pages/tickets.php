<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$isTechnician = current_user()['role'] === 'technician';
$scope = $isTechnician && ($_GET['scope'] ?? '') !== 'mine' ? 'all' : 'mine';
$currentNav = $scope === 'all' ? 'tickets' : 'my-tickets';
$pageTitle = $scope === 'all' ? 'All tickets' : 'My tickets';

$category = $_GET['category'] ?? '';
$priority = $_GET['priority'] ?? '';
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$category = is_string($category) && in_array($category, TICKET_CATEGORIES, true) ? $category : '';
$priority = is_string($priority) && in_array($priority, TICKET_PRIORITIES, true) ? $priority : '';
$status = is_string($status) && in_array($status, TICKET_STATUSES, true) ? $status : '';
$sortOptions = [
    'newest' => 't.created_at DESC',
    'oldest' => 't.created_at ASC',
    'priority' => "FIELD(t.priority, 'Critical', 'High', 'Medium', 'Low'), t.created_at DESC",
];
$orderBy = $sortOptions[is_string($sort) ? $sort : ''] ?? $sortOptions['newest'];

$conditions = [];
$parameters = [];
if ($scope === 'mine') {
    $conditions[] = 't.requester_id = :requester_id';
    $parameters['requester_id'] = current_user()['id'];
}
if ($category !== '') {
    $conditions[] = 't.category = :category';
    $parameters['category'] = $category;
}
if ($priority !== '') {
    $conditions[] = 't.priority = :priority';
    $parameters['priority'] = $priority;
}
if ($status !== '') {
    $conditions[] = 't.status = :status';
    $parameters['status'] = $status;
}
if ($search !== '') {
    $conditions[] = '(t.title LIKE :search_title OR t.description LIKE :search_description OR requester.name LIKE :search_requester)';
    $parameters['search_title'] = '%' . $search . '%';
    $parameters['search_description'] = '%' . $search . '%';
    $parameters['search_requester'] = '%' . $search . '%';
}

$sql = 'SELECT t.id, t.title, t.category, t.priority, t.status, t.created_at,
               requester.name AS requester_name, assigned.name AS technician_name
        FROM tickets t
        JOIN users requester ON requester.id = t.requester_id
        LEFT JOIN users assigned ON assigned.id = t.assigned_technician_id';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY ' . $orderBy;
try {
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    $tickets = $statement->fetchAll();
} catch (PDOException $exception) {
    render_database_error('ticket list', $exception);
}

require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading heading-row">
    <div>
        <p class="eyebrow"><?= $scope === 'all' ? 'SERVICE DESK QUEUE' : 'REQUEST TRACKER' ?></p>
        <h2><?= $scope === 'all' ? 'Every ticket, in one place' : 'Your support requests' ?></h2>
        <p class="muted"><?= count($tickets) ?> <?= count($tickets) === 1 ? 'ticket' : 'tickets' ?> found</p>
    </div>
    <a class="button button-primary" href="<?= e(app_url('pages/create-ticket.php')) ?>">Create ticket</a>
</section>

<section class="panel">
    <form method="get" action="<?= e(app_url('pages/tickets.php')) ?>" class="filter-bar">
        <?php if ($scope === 'mine'): ?><input type="hidden" name="scope" value="mine"><?php endif; ?>
        <div class="search-field">
            <label class="sr-only" for="q">Search tickets</label>
            <input id="q" name="q" type="search" value="<?= e($search) ?>" placeholder="Search title, description, requester">
        </div>
        <label class="sr-only" for="filter-category">Category</label>
        <select id="filter-category" name="category">
            <option value="">All categories</option>
            <?php foreach (TICKET_CATEGORIES as $option): ?>
                <option value="<?= e($option) ?>" <?= $category === $option ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="filter-priority">Priority</label>
        <select id="filter-priority" name="priority">
            <option value="">All priorities</option>
            <?php foreach (TICKET_PRIORITIES as $option): ?>
                <option value="<?= e($option) ?>" <?= $priority === $option ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="filter-status">Status</label>
        <select id="filter-status" name="status">
            <option value="">All statuses</option>
            <?php foreach (TICKET_STATUSES as $option): ?>
                <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="sr-only" for="sort">Sort by date</label>
        <select id="sort" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
            <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option>
        </select>
        <button class="button button-quiet" type="submit">Filter</button>
    </form>

    <?php if ($tickets === []): ?>
        <div class="list-empty">
            <h3>No matching tickets</h3>
            <p>Try changing your filters or create a new support request.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <?php if ($scope === 'all'): ?><th>Requester</th><?php endif; ?>
                        <th>Category</th><th>Priority</th><th>Status</th>
                        <?php if ($scope === 'all'): ?><th>Assigned to</th><?php endif; ?>
                        <th>Submitted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td>
                                <a class="ticket-title" href="<?= e(app_url('pages/ticket-details.php?id=' . $ticket['id'])) ?>">
                                    <span class="ticket-number">HD-<?= e(str_pad((string) $ticket['id'], 6, '0', STR_PAD_LEFT)) ?></span>
                                    <?= e($ticket['title']) ?>
                                </a>
                            </td>
                            <?php if ($scope === 'all'): ?><td><?= e($ticket['requester_name']) ?></td><?php endif; ?>
                            <td><?= e($ticket['category']) ?></td>
                            <td><span class="priority-pill priority-<?= e(strtolower($ticket['priority'])) ?>"><?= e($ticket['priority']) ?></span></td>
                            <td><span class="status-pill status-<?= e(strtolower(str_replace(' ', '-', $ticket['status']))) ?>"><?= e($ticket['status']) ?></span></td>
                            <?php if ($scope === 'all'): ?><td><?= e($ticket['technician_name'] ?? 'Unassigned') ?></td><?php endif; ?>
                            <td class="date-cell"><?= e(date('M j, Y', strtotime($ticket['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
