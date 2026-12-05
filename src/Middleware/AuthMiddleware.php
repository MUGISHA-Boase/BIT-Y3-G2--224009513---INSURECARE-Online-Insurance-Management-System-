<?php

class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?page=login');
            exit;
        }

    }

    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();

        if (!in_array($_SESSION['role'], $allowedRoles, true)) {
            http_response_code(403);

            echo "403 - Access denied.";
            exit;
        }
    }
}
