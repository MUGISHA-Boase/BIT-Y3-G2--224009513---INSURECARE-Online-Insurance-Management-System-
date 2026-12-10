<?php

require_once __DIR__ . '/../Models/Notification.php';

class NotificationController
{
    private Notification $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new Notification();
    }

    public function refreshUnreadCount(): void
    {
        if (!in_array($_SESSION['role'] ?? '', ['admin', 'client'], true)) {
            return;
        }

        $_SESSION['portal_unread_notifications'] = $this->notificationModel->countUnread(
            (int) ($_SESSION['user_id'] ?? 0)
        );
    }

    public function index(): void
    {
        AuthMiddleware::requireRole(['admin', 'client']);
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $notifications = $this->notificationModel->getForUser($userId);
        $unreadCount = $this->notificationModel->countUnread($userId);
        require __DIR__ . '/../Views/notifications/index.php';
    }

    public function countUnreadJson(): void
    {
        AuthMiddleware::requireRole(['admin', 'client']);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'unread_count' => $this->notificationModel->countUnread(
                (int) ($_SESSION['user_id'] ?? 0)
            )
        ]);
        exit;
    }

    public function markRead(): void
    {
        AuthMiddleware::requireRole(['admin', 'client']);
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (!verifyCsrfToken()) {
            $_SESSION['notification_error'] = 'Your session expired. Please try again.';
            header('Location: index.php?page=notifications');
            exit;
        }

        if (isset($_POST['mark_all'])) {
            $markedCount = $this->notificationModel->markAllRead($userId);
            $_SESSION['notification_success'] = $markedCount > 0
                ? 'All notifications marked as read.'
                : 'There are no unread notifications.';
        } else {
            $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
            if (!$notificationId || $notificationId < 1) {
                $_SESSION['notification_error'] = 'Select a valid notification.';
                header('Location: index.php?page=notifications');
                exit;
            }

            if ($this->notificationModel->markRead($notificationId, $userId)) {
                $_SESSION['notification_success'] = 'Notification marked as read.';
            } else {
                $_SESSION['notification_error'] = 'Notification not found or already read.';
            }
        }

        header('Location: index.php?page=notifications');
        exit;
    }
}
