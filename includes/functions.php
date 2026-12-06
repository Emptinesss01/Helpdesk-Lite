<?php
declare(strict_types=1);

const TICKET_CATEGORIES = [
    'Hardware',
    'Software',
    'Network',
    'Printer and Peripheral',
    'Account and Access',
    'Other',
];

const TICKET_PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];
const TICKET_STATUSES = ['Open', 'In Progress', 'Pending', 'Resolved', 'Closed'];

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $baseDirectory = preg_replace('~/(pages|actions)$~', '', $scriptDirectory) ?? '';

    if ($baseDirectory === '/' || $baseDirectory === '.') {
        $baseDirectory = '';
    }

    return $baseDirectory . '/' . ltrim($path, '/');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_token_is_valid(mixed $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }

    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Invalid request token.');
    }
}

function posted_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function posted_raw_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function render_database_error(string $context, PDOException $exception): never
{
    error_log('HelpDesk Lite ' . $context . ' database error: ' . $exception->getMessage());
    http_response_code(503);
    $pageTitle = 'Service temporarily unavailable';
    require __DIR__ . '/header.php';
    ?>
    <section class="panel list-empty">
        <h2>We could not load this page</h2>
        <p>The service desk database is temporarily unavailable. Please try again later.</p>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}
