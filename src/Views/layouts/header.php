<?php
$activePage = $_GET['page'] ?? 'dashboard';
$activePage = str_starts_with($activePage, 'create-')
    ? substr($activePage, 7)
    : $activePage;
$activePage = str_starts_with($activePage, 'view-')
    ? substr($activePage, 5)
    : $activePage;
$activePage = str_starts_with($activePage, 'edit-')
    ? substr($activePage, 5)
    : $activePage;
$activePage = match ($activePage) {
    'client' => 'clients',
    'policy' => 'policies',
    'claim' => 'claims',
    'report' => 'reports',
    'admin-client', 'admin-create-client', 'admin-edit-client' => 'admin-clients',
    'admin-manager', 'admin-create-manager', 'admin-edit-manager' => 'admin-managers',
    default => $activePage,
};
$activePage = str_starts_with($activePage, 'report-')
    ? 'reports'
    : $activePage;

$headerFullName = htmlspecialchars($_SESSION['full_name'] ?? 'User', ENT_QUOTES, 'UTF-8');
$headerRole = htmlspecialchars(ucfirst($_SESSION['role'] ?? ''), ENT_QUOTES, 'UTF-8');
$isMainAdmin = ($_SESSION['role'] ?? '') === 'admin'
    && ($_SESSION['is_main_admin'] ?? false) === true;
$portalNotificationCount = (int) ($_SESSION['portal_unread_notifications'] ?? 0);

$navItems = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => 'index.php'],
];

if (($_SESSION['role'] ?? '') === 'admin') {
    $navItems[] = ['key' => 'clients', 'label' => 'Client Records', 'url' => 'index.php?page=clients'];
    $navItems[] = [
        'key' => 'insurance',
        'label' => 'Insurance',
        'items' => [
            ['key' => 'products', 'label' => 'Insurance Products', 'url' => 'index.php?page=products'],
            ['key' => 'policies', 'label' => 'Policies', 'url' => 'index.php?page=policies'],
            ['key' => 'renewals', 'label' => 'Renewals', 'url' => 'index.php?page=renewals'],
            ['key' => 'claims', 'label' => 'Claims', 'url' => 'index.php?page=claims'],
            ['key' => 'payments', 'label' => 'Payments', 'url' => 'index.php?page=payments'],
        ],
    ];
    $navItems[] = ['key' => 'reports', 'label' => 'Reports', 'url' => 'index.php?page=reports'];
    $navItems[] = ['key' => 'audit-logs', 'label' => 'Audit Log', 'url' => 'index.php?page=audit-logs'];
    $navItems[] = [
        'key' => 'administration',
        'label' => 'Administration',
        'items' => [
            ['key' => 'admin-clients', 'label' => 'Portal Accounts', 'url' => 'index.php?page=admin-clients'],
        ],
    ];
    if ($isMainAdmin) {
        $navItems[count($navItems) - 1]['items'][] = [
            'key' => 'admin-managers',
            'label' => 'Admin Team',
            'url' => 'index.php?page=admin-managers'
        ];
    }
} else {
    $navItems[] = ['key' => 'policies', 'label' => 'My Policies', 'url' => 'index.php?page=policies'];
    $navItems[] = ['key' => 'claims', 'label' => 'My Claims', 'url' => 'index.php?page=claims'];
    $navItems[] = ['key' => 'payments', 'label' => 'Payments', 'url' => 'index.php?page=payments'];
}
?>

<header class="dashboard-topbar">
    <a href="index.php" class="dashboard-brand" aria-label="INSURECARE dashboard">
        INSURECARE
    </a>

    <nav class="dashboard-nav" aria-label="Primary navigation">
        <?php foreach ($navItems as $item): ?>
            <?php if (!empty($item['items'])): ?>
                <?php
                $groupIsActive = false;
                foreach ($item['items'] as $child) {
                    if ($activePage === $child['key']) {
                        $groupIsActive = true;
                        break;
                    }
                }
                ?>
                <details class="dashboard-nav-group">
                    <summary class="dashboard-nav-trigger<?= $groupIsActive ? ' active' : '' ?>">
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                        <span class="dashboard-nav-caret" aria-hidden="true"></span>
                    </summary>
                    <div class="dashboard-nav-menu">
                        <?php foreach ($item['items'] as $child): ?>
                            <?php $isActive = $activePage === $child['key']; ?>
                            <a
                                href="<?= htmlspecialchars($child['url'], ENT_QUOTES, 'UTF-8') ?>"
                                class="dashboard-nav-menu-link<?= $isActive ? ' active' : '' ?>"
                                <?= $isActive ? 'aria-current="page"' : '' ?>
                            >
                                <?= htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php else: ?>
                <?php $isActive = $activePage === $item['key']; ?>
                <a
                    href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                    class="dashboard-nav-link<?= $isActive ? ' active' : '' ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="dashboard-user">
        <?php if (($_SESSION['role'] ?? '') === 'client'): ?>
        <a href="index.php?page=profile" class="dashboard-user-info" title="Open my profile">
            <strong><?= $headerFullName ?></strong>
            <?php if ($headerRole !== ''): ?>
                <span><?= $headerRole ?></span>
            <?php endif; ?>
        </a>
        <?php else: ?>
        <div class="dashboard-user-info">
            <strong><?= $headerFullName ?></strong>
            <?php if ($headerRole !== ''): ?>
                <span><?= $headerRole ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <form action="logout.php" method="POST" class="dashboard-logout-form">
            <?= csrfField() ?>
            <button type="submit" class="dashboard-logout">Logout</button>
        </form>
        <a
            href="index.php?page=notifications"
            class="dashboard-notifications-link<?= $activePage === 'notifications' ? ' active' : '' ?>"
            aria-label="Notifications<?= $portalNotificationCount > 0 ? ', ' . $portalNotificationCount . ' unread' : '' ?>"
            title="Notifications"
            data-tooltip="<?= $portalNotificationCount > 0 ? 'Notifications (' . $portalNotificationCount . ' unread)' : 'Notifications' ?>"
        >
            <svg
                viewBox="0 0 24 24"
                width="24"
                height="24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path>
            </svg>
            <span
                class="dashboard-notifications-count"
                id="portalNotificationsCount"
                <?= $portalNotificationCount > 0 ? '' : 'hidden' ?>
            >
                <?= $portalNotificationCount > 99 ? '99+' : $portalNotificationCount ?>
            </span>
        </a>
    </div>
</header>

<dialog class="page-modal" id="pageModal" aria-labelledby="pageModalTitle">
    <div class="page-modal-shell">
        <div class="page-modal-header">
            <h2 id="pageModalTitle">Details</h2>
            <button
                type="button"
                class="page-modal-close"
                aria-label="Close dialog"
                title="Close dialog"
                data-tooltip="Close dialog"
            >&times;</button>
        </div>
        <div class="page-modal-body" id="pageModalBody" aria-live="polite"></div>
    </div>
</dialog>
<script src="assets/js/page-modal.js?v=2" defer></script>
<script src="assets/js/notifications.js?v=1" defer></script>
<script src="assets/js/responsive-tables.js?v=1" defer></script>
