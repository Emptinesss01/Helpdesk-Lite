<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (getenv('HELPDESK_ALLOW_TEST_DB') !== '1') {
    fwrite(STDERR, "Set HELPDESK_ALLOW_TEST_DB=1 to run tests against the configured local database.\n");
    exit(2);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

function test_seed_password_hash(): void
{
    $seedSql = file_get_contents(__DIR__ . '/../database/database.sql');
    test_assert(is_string($seedSql), 'Could not read the database seed file.');
    preg_match_all('~\$2y\$\d{2}\$[./A-Za-z0-9]{53}~', $seedSql, $matches);
    test_equal(2, count($matches[0]), 'Expected password hashes for both demo accounts in database.sql.');

    foreach ($matches[0] as $hash) {
        test_assert(password_verify('password', $hash), 'A demo account seed hash does not verify for password.');
    }

    echo "PASS: database seed hashes verify for the documented demo password\n";
}

function test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function test_equal(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function insert_test_user(PDO $pdo, string $name, string $role): int
{
    $suffix = bin2hex(random_bytes(8));
    $statement = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role)
         VALUES (:name, :email, :password_hash, :role)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $suffix . '@example.test',
        'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
        'role' => $role,
    ]);

    return (int) $pdo->lastInsertId();
}

try {
    test_seed_password_hash();

    $pdo = db();
    $pdo->beginTransaction();

    $demoAccounts = $pdo->query(
        "SELECT email, password_hash FROM users
         WHERE email IN ('technician@helpdesklite.local', 'employee@helpdesklite.local')"
    )->fetchAll();
    test_equal(2, count($demoAccounts), 'Expected both demo accounts in the configured database.');
    foreach ($demoAccounts as $account) {
        test_assert(
            password_verify('password', $account['password_hash']),
            'The demo password hash does not verify for ' . $account['email'] . '.'
        );
    }
    echo "PASS: demo account password hashes\n";

    $requesterId = insert_test_user($pdo, 'Workflow requester', 'employee');
    $otherRequesterId = insert_test_user($pdo, 'Other requester', 'employee');
    $technicianId = insert_test_user($pdo, 'Workflow technician', 'technician');

    $ticketInsert = $pdo->prepare(
        'INSERT INTO tickets (title, description, requester_id, category, priority, status)
         VALUES (:title, :description, :requester_id, :category, :priority, :status)'
    );
    $ticketInsert->execute([
        'title' => 'Automated workflow test',
        'description' => 'Temporary ticket created inside a transaction.',
        'requester_id' => $requesterId,
        'category' => 'Hardware',
        'priority' => 'High',
        'status' => 'Open',
    ]);
    $ticketId = (int) $pdo->lastInsertId();

    $history = $pdo->prepare(
        'INSERT INTO ticket_history (ticket_id, actor_id, event_type, previous_value, new_value)
         VALUES (:ticket_id, :actor_id, :event_type, :previous_value, :new_value)'
    );
    $history->execute([
        'ticket_id' => $ticketId,
        'actor_id' => $requesterId,
        'event_type' => 'ticket_created',
        'previous_value' => null,
        'new_value' => 'Open',
    ]);

    $ticketUpdate = $pdo->prepare(
        "UPDATE tickets SET assigned_technician_id = :technician_id,
                            status = 'In Progress',
                            updated_at = CURRENT_TIMESTAMP
         WHERE id = :ticket_id"
    );
    $ticketUpdate->execute(['technician_id' => $technicianId, 'ticket_id' => $ticketId]);
    $history->execute([
        'ticket_id' => $ticketId,
        'actor_id' => $technicianId,
        'event_type' => 'status_changed',
        'previous_value' => 'Open',
        'new_value' => 'In Progress',
    ]);

    $ticketQuery = $pdo->prepare(
        'SELECT requester_id, assigned_technician_id, category, status
         FROM tickets WHERE id = :ticket_id'
    );
    $ticketQuery->execute(['ticket_id' => $ticketId]);
    $ticket = $ticketQuery->fetch();
    test_assert($ticket !== false, 'The created ticket could not be read back.');
    test_equal($requesterId, (int) $ticket['requester_id'], 'The ticket requester was not preserved.');
    test_equal($technicianId, (int) $ticket['assigned_technician_id'], 'Technician assignment failed.');
    test_equal('Hardware', $ticket['category'], 'Ticket category was not preserved.');
    test_equal('In Progress', $ticket['status'], 'Ticket status update failed.');

    $ownership = $pdo->prepare(
        'SELECT id FROM tickets WHERE id = :ticket_id AND requester_id = :requester_id'
    );
    $ownership->execute(['ticket_id' => $ticketId, 'requester_id' => $otherRequesterId]);
    test_equal(false, $ownership->fetchColumn(), 'Another requester unexpectedly passed the ownership filter.');
    echo "PASS: ticket creation, technician assignment, status change, and requester ownership\n";

    $commentInsert = $pdo->prepare(
        'INSERT INTO ticket_comments (ticket_id, author_id, comment_type, visibility, body)
         VALUES (:ticket_id, :author_id, :comment_type, :visibility, :body)'
    );
    foreach ([
        ['public', 'comment', 'Requester-visible update'],
        ['internal', 'troubleshooting', 'Technician-only troubleshooting note'],
    ] as [$visibility, $commentType, $body]) {
        $commentInsert->execute([
            'ticket_id' => $ticketId,
            'author_id' => $technicianId,
            'comment_type' => $commentType,
            'visibility' => $visibility,
            'body' => $body,
        ]);
    }

    $publicComments = $pdo->prepare(
        "SELECT body FROM ticket_comments
         WHERE ticket_id = :ticket_id AND visibility = 'public'
         ORDER BY id"
    );
    $publicComments->execute(['ticket_id' => $ticketId]);
    $visibleBodies = $publicComments->fetchAll(PDO::FETCH_COLUMN);
    test_equal(['Requester-visible update'], $visibleBodies, 'Requester-visible comment filtering failed.');
    echo "PASS: internal notes are excluded from requester-visible comments\n";

    $resolve = $pdo->prepare(
        "UPDATE tickets SET status = 'Resolved',
                            resolution_details = :resolution,
                            resolved_at = CURRENT_TIMESTAMP
         WHERE id = :ticket_id"
    );
    $resolve->execute([
        'resolution' => 'Hardware connection restored.',
        'ticket_id' => $ticketId,
    ]);
    $resolvedQuery = $pdo->prepare(
        'SELECT status, resolution_details, resolved_at FROM tickets WHERE id = :ticket_id'
    );
    $resolvedQuery->execute(['ticket_id' => $ticketId]);
    $resolvedTicket = $resolvedQuery->fetch();
    test_assert($resolvedTicket !== false, 'Resolved ticket could not be read.');
    test_equal('Resolved', $resolvedTicket['status'], 'Ticket resolution status was not saved.');
    test_equal('Hardware connection restored.', $resolvedTicket['resolution_details'], 'Resolution details were not saved.');
    test_assert($resolvedTicket['resolved_at'] !== null, 'Resolution timestamp was not recorded.');

    $historyQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM ticket_history WHERE ticket_id = :ticket_id AND actor_id = :actor_id'
    );
    $historyQuery->execute(['ticket_id' => $ticketId, 'actor_id' => $technicianId]);
    test_equal(1, (int) $historyQuery->fetchColumn(), 'Technician activity was not recorded in ticket history.');
    echo "PASS: resolution details, timestamp, and actor-attributed history\n";

    $pdo->rollBack();
    echo "All database workflow tests passed. Test records were rolled back.\n";
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'FAIL: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
