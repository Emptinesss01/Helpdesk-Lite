<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login();

$requesters = [];
if (current_user()['role'] === 'technician') {
    try {
        $requesters = db()->query(
            'SELECT id, name, email FROM users WHERE is_active = 1 ORDER BY name'
        )->fetchAll();
    } catch (PDOException $exception) {
        render_database_error('ticket creation form', $exception);
    }
}

$pageTitle = 'Create a ticket';
$currentNav = 'create-ticket';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">SUPPORT REQUEST</p>
        <h2>Tell us what's going on</h2>
        <p class="muted">Share enough detail for the support team to investigate.</p>
    </div>
</section>
<section class="panel form-panel">
    <form method="post" action="<?= e(app_url('actions/create-ticket.php')) ?>" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if (current_user()['role'] === 'technician'): ?>
            <div class="field field-full">
                <label for="requester">Requester</label>
                <select id="requester" name="requester_id" required>
                    <option value="">Select a requester</option>
                    <?php foreach ($requesters as $requester): ?>
                        <option value="<?= e($requester['id']) ?>"><?= e($requester['name']) ?> (<?= e($requester['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="field field-full">
            <label for="title">Short summary</label>
            <input id="title" name="title" type="text" maxlength="180" required placeholder="Example: Laptop won't connect to Wi-Fi">
        </div>
        <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category" required>
                <?php foreach (TICKET_CATEGORIES as $category): ?>
                    <option value="<?= e($category) ?>"><?= e($category) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="priority">Priority</label>
            <select id="priority" name="priority" required>
                <?php foreach (TICKET_PRIORITIES as $priority): ?>
                    <option value="<?= e($priority) ?>" <?= $priority === 'Medium' ? 'selected' : '' ?>><?= e($priority) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="field-hint">The support team may adjust priority after review.</span>
        </div>
        <div class="field field-full">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="7" maxlength="10000" required placeholder="What were you trying to do? What happened? Include any error messages and steps already tried."></textarea>
        </div>
        <div class="form-actions field-full">
            <a class="button button-quiet" href="<?= e(app_url('pages/tickets.php?scope=mine')) ?>">Cancel</a>
            <button class="button button-primary" type="submit">Submit ticket</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
