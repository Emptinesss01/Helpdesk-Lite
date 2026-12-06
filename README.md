# HelpDesk Lite

HelpDesk Lite is a PHP and MySQL IT support ticket management application for small organizations. It is designed to run locally with XAMPP and uses PDO, native PHP sessions, and a responsive HTML/CSS interface.

## Requirements

- XAMPP with PHP 8.1 or later, the `pdo_mysql` and `mbstring` extensions, and MySQL/MariaDB
- A modern browser

## Local installation

1. Copy the project folder into `C:\xampp\htdocs\Helpdesk-Lite`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/database.sql` to create the `helpdesk_lite` database and its tables.
5. Open `http://localhost/Helpdesk-Lite/`.

The default connection uses `127.0.0.1`, database `helpdesk_lite`, MySQL user `root`, and an empty password. To override these values, set `HELPDESK_DB_HOST`, `HELPDESK_DB_NAME`, `HELPDESK_DB_USER`, and `HELPDESK_DB_PASSWORD` in the PHP/Apache environment.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| IT technician | `technician@helpdesklite.local` | `password` |
| Employee | `employee@helpdesklite.local` | `password` |

These are local demonstration accounts only. Change or remove them before making the application accessible outside your development machine.

## Current implementation

The application currently provides:

- Login/logout with password verification, strict sessions, session ID regeneration, CSRF validation, and role-checking helpers.
- Ticket submission by employees and technicians. Technicians can submit on behalf of an active user.
- Technician-wide and requester-owned ticket lists with search, category/priority/status filters, and sorting.
- Ticket details, requester ownership checks, technician assignment, status/priority/category and incident edits, resolution details, and timestamped history.
- Public requester updates and technician troubleshooting notes, including internal-only notes that requesters cannot view.
- Live, database-backed dashboard metrics, recent tickets, status distribution, and recent activity. Employee dashboards are limited to their own tickets.
- Technician-only reports for tickets by status/category/priority, resolved/closed ticket totals, and average resolution time.
- Technician-only account creation and management, including role changes, password resets, activation/deactivation, and protection against removing the last active technician.
- Personal account settings for updating a name, email, or password.
- Active-account checks on protected requests so deactivated accounts lose access on their next request.

Ticket mutations use database transactions and prepared statements. Database errors are logged server-side and shown as non-sensitive user messages.
New and reset passwords require at least 12 characters and are limited to 72 bytes to avoid bcrypt input truncation.

## Database overview

- `users`: account details, password hashes, role, and activation state.
- `tickets`: requester, incident details, category, priority, status, assignee, and lifecycle timestamps.
- `ticket_comments`: public replies and internal troubleshooting/resolution notes, attributed to an author.
- `ticket_history`: timestamped, actor-attributed before/after changes.

Foreign keys preserve ticket/user relationships, and indexes support common ticket lookups. The demo users' passwords are stored as PHP-compatible password hashes.

## Manual end-to-end test checklist

1. Sign in as `employee@helpdesklite.local` and submit a Hardware ticket with a title and description.
2. Open **My tickets**, open the new ticket, and confirm its details and Open status.
3. Sign out, then sign in as `technician@helpdesklite.local`.
4. Open **All tickets**, select the submitted ticket, assign it to Alex Morgan, and change its status to **In Progress**.
5. Add a troubleshooting note. Test both **Internal only** and **Visible to requester** visibility.
6. Set the status to **Resolved**, enter resolution details, and save.
7. Sign out and sign in as the employee. Confirm the status, public response, resolution details, and history are visible, while the internal note is not.
8. As a technician, create a second ticket on behalf of a different active user. As the employee, open that ticket ID; it should return not found. A direct POST to the technician update action should be denied.
9. Try invalid form values, a missing/invalid CSRF token, and an incorrect login password; requests should be rejected with a user-facing error.
10. Stop MySQL and load a ticket list or details page; the page should show a generic service-unavailable message and write diagnostic details to the PHP error log.
11. As a technician, open **Reports** and confirm the charts and resolution metrics reflect the tickets created above.
12. Create a test employee from **Users**, sign in using that account, then deactivate it. On its next request, that account should be returned to sign-in. Confirm a technician cannot deactivate the last active technician.
13. Open **Settings** as an employee and update the profile or password; confirm the new password works and the old one no longer does after a password change.

## Automated database workflow tests

Start MySQL in XAMPP and make sure the application schema and demo accounts exist. These integration tests use a database transaction and roll back all temporary test users, tickets, comments, and history rows.

From **Command Prompt** in the project folder, run:

```cmd
set HELPDESK_ALLOW_TEST_DB=1
C:\xampp\php\php.exe tests\run.php
```

By default, the test runner uses the same connection settings as the application. Only run it against a local development/test database.
The suite verifies the demo seed hashes and database persistence/visibility rules; it does not replace the manual browser authentication and role-access checks above.

## Validation results in this workspace

| Check | Result |
| --- | --- |
| VS Code diagnostics | Passed; no errors reported in the previous validation pass |
| Static schema/workflow and authorization checks | Passed |
| Whitespace checks | Passed |
| PHP syntax checks | Passed for all PHP files with the XAMPP PHP CLI |
| Automated database workflow tests | Passed; demo hashes, ticket lifecycle, ownership filtering, internal-note visibility, resolution, and history were checked; temporary records were rolled back |
| Browser verification and screenshots | Not run in this pass; use the manual XAMPP checklist above |
