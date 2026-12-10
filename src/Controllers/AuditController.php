<?php

require_once __DIR__ . '/../Models/AuditLog.php';

class AuditController
{
    public function index(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $entries = (new AuditLog())->recent();
        require __DIR__ . '/../Views/audit/index.php';
    }
}
