
<?php

require_once __DIR__ . '/../config/session.php';
startSecureSession();
require_once __DIR__ . '/../config/csrf.php';

require_once __DIR__ . '/../src/Controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use the logout form to end your session.');
}

if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Your session expired or the request token is invalid. Reload the page and try again.');
}

AuthController::logout();

header('Location: index.php?page=home');
exit;
