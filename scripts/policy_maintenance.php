<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/src/Models/Policy.php';

try {
    $result = (new Policy())->runMaintenance();
    echo sprintf(
        "Renewals applied: %d\nPolicies expired: %d\nExpiration notices sent: %d\n",
        $result['renewals_applied'],
        $result['policies_expired'],
        $result['notices_sent']
    );
} catch (Throwable $e) {
    error_log('Policy maintenance failed: ' . $e->getMessage());
    fwrite(STDERR, "Policy maintenance failed. Check the PHP error log.\n");
    exit(1);
}
