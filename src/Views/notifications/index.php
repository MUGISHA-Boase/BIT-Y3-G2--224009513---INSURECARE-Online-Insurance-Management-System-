<?php
$success = $_SESSION['notification_success'] ?? '';
$error = $_SESSION['notification_error'] ?? '';
unset($_SESSION['notification_success'], $_SESSION['notification_error']);

function notificationPageEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | InsureCare</title>
    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/notifications.css?v=ui-20261204">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="notifications-container">
    <header class="notifications-header">
        <div>
            <h1>Notifications</h1>
            <p><?= $isAdmin
                ? 'Updates from client registrations, profiles, policy requests, and claims.'
                : 'Updates about your policies and claims.' ?></p>
        </div>
        <?php if ($unreadCount > 0): ?>
            <form method="POST" action="index.php?page=notifications">
                <?= csrfField() ?>
                <input type="hidden" name="mark_all" value="1">
                <button type="submit" class="notification-action">Mark all as read</button>
            </form>
        <?php endif; ?>
    </header>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success" role="status"><?= notificationPageEscape($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= notificationPageEscape($error) ?></div>
    <?php endif; ?>

    <section class="notification-list" aria-label="Recent notifications">
        <?php if (!$notifications): ?>
            <div class="notification-empty">
                <h2>You're all caught up</h2>
                <p><?= $isAdmin
                    ? 'Client updates and new claims will appear here.'
                    : 'Claim decisions and policy updates will appear here.' ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <?php $isUnread = $notification['read_at'] === null; ?>
                <article class="notification-card<?= $isUnread ? ' unread' : '' ?>">
                    <div class="notification-copy">
                        <div class="notification-title-row">
                            <h2><?= notificationPageEscape($notification['title']) ?></h2>
                            <?php if ($isUnread): ?><span class="notification-unread-label">New</span><?php endif; ?>
                        </div>
                        <p><?= notificationPageEscape($notification['message']) ?></p>
                        <time datetime="<?= notificationPageEscape($notification['created_at']) ?>">
                            <?= notificationPageEscape(date('M j, Y H:i', strtotime($notification['created_at']))) ?>
                        </time>
                    </div>
                    <div class="notification-actions">
                        <a href="<?= notificationPageEscape($notification['link']) ?>">Open</a>
                        <?php if ($isUnread): ?>
                            <form method="POST" action="index.php?page=notifications">
                                <?= csrfField() ?>
                                <input type="hidden" name="notification_id" value="<?= (int) $notification['notification_id'] ?>">
                                <button type="submit" class="notification-action">Mark read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
