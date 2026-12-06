<aside class="sidebar">
    <a class="brand" href="<?= e(app_url('index.php')) ?>">
        <span class="brand-mark" aria-hidden="true">H</span>
        <span>HelpDesk <strong>Lite</strong><small>Support desk</small></span>
    </a>
    <div class="sidebar-section-label">WORKSPACE</div>
    <nav aria-label="Main navigation">
        <a class="nav-link <?= ($currentNav ?? '') === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(app_url('index.php')) ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                <rect x="3" y="14" width="7" height="7" rx="1"></rect>
            </svg>
            Dashboard
        </a>
        <?php if ($user['role'] === 'technician'): ?>
            <a class="nav-link <?= ($currentNav ?? '') === 'tickets' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/tickets.php')) ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h16v16H4z"></path><path d="M8 9h8M8 13h8M8 17h4"></path>
                </svg>
                All tickets
            </a>
        <?php endif; ?>
        <a class="nav-link <?= ($currentNav ?? '') === 'my-tickets' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/tickets.php?scope=mine')) ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>
            </svg>
            My tickets
        </a>
        <a class="nav-link <?= ($currentNav ?? '') === 'create-ticket' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/create-ticket.php')) ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"></path>
            </svg>
            Create ticket
        </a>
        <?php if ($user['role'] === 'technician'): ?>
            <div class="sidebar-section-label sidebar-section-spaced">ADMINISTRATION</div>
            <a class="nav-link <?= ($currentNav ?? '') === 'users' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/users.php')) ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="10" cy="7" r="4"></circle><path d="M20 8v6M23 11h-6"></path>
                </svg>
                Users
            </a>
            <a class="nav-link <?= ($currentNav ?? '') === 'reports' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/reports.php')) ?>">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"></path><path d="M18 17V9M13 17V5M8 17v-3"></path>
                </svg>
                Reports
            </a>
        <?php endif; ?>
        <div class="sidebar-section-label sidebar-section-spaced">ACCOUNT</div>
        <a class="nav-link <?= ($currentNav ?? '') === 'settings' ? 'is-active' : '' ?>" href="<?= e(app_url('pages/settings.php')) ?>">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="21" y1="4" x2="14" y2="4"></line><line x1="10" y1="4" x2="3" y2="4"></line>
                <line x1="21" y1="12" x2="12" y2="12"></line><line x1="8" y1="12" x2="3" y2="12"></line>
                <line x1="21" y1="20" x2="16" y2="20"></line><line x1="12" y1="20" x2="3" y2="20"></line>
                <circle cx="12" cy="4" r="2"></circle><circle cx="10" cy="12" r="2"></circle><circle cx="14" cy="20" r="2"></circle>
            </svg>
            Settings
        </a>
    </nav>
    <div class="sidebar-note">
        <span class="status-dot" aria-hidden="true"></span>
        <div><strong>Service desk</strong><span>Ready to support</span></div>
    </div>
</aside>
