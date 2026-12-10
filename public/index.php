<?php

// Log application errors without exposing paths or database details to visitors.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../config/session.php';
startSecureSession();

require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../config/csrf.php';

// ======================================
// HANDLE LOGIN
// ======================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'login'
) {
    if (!verifyCsrfToken()) {
        $_SESSION['login_role'] = 'client';
        $_SESSION['login_error'] = 'Your session expired. Reload the page and try again.';
        header('Location: index.php?page=login');
        exit;
    }

    $loginRole = $_POST['login_role'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!in_array($loginRole, ['client', 'admin'], true)) {
        $_SESSION['login_role'] = 'client';
        $_SESSION['login_error'] = 'Please choose Client or Administrator.';
    } elseif ($email === '' || $password === '') {
        $_SESSION['login_role'] = $loginRole;
        $_SESSION['login_error'] = 'Please enter your email and password.';
    } else {
        $_SESSION['login_role'] = $loginRole;

        try {
            $auth = new AuthController();
            if ($auth->login($email, $password, $loginRole)) {
                unset($_SESSION['login_role']);
                header('Location: index.php?page=dashboard');
                exit;
            } else {
                $_SESSION['login_error'] = $auth->isLoginRateLimited($email)
                    ? 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.'
                    : 'Invalid email or password.';
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $_SESSION['login_error'] = 'A system error occurred. Please try again.';
        }
    }

    header('Location: index.php?page=login');
    exit;
}


// ======================================
// DISPLAY LOGIN IF NOT AUTHENTICATED
// ======================================

if (!isset($_SESSION['user_id'])) {
    $publicPage = $_GET['page'] ?? 'home';
    $publicViews = [
        'services' => __DIR__ . '/../src/Views/auth/services.php',
        'coverage' => __DIR__ . '/../src/Views/auth/coverage.php',
        'claims-info' => __DIR__ . '/../src/Views/auth/claims_info.php',
    ];

    if ($publicPage === 'login') {
        require_once __DIR__ . '/../src/Views/auth/login.php';
    } elseif (isset($publicViews[$publicPage])) {
        require_once $publicViews[$publicPage];
    } elseif ($publicPage === 'home') {
        require_once __DIR__ . '/../src/Views/auth/home.php';
    } else {
        require_once __DIR__ . '/../src/Views/auth/home.php';
    }
    exit;
}


// ======================================
// AUTHENTICATION
// ======================================

AuthMiddleware::requireLogin();

if (!in_array($_SESSION['role'] ?? '', ['admin', 'client'], true)) {
    $_SESSION = [];
    header('Location: index.php');
    exit;
}

if (($_GET['page'] ?? '') === 'login') {
    header('Location: index.php?page=dashboard');
    exit;
}

require_once __DIR__ . '/../src/Models/DatabaseSchema.php';
require_once __DIR__ . '/../config/database.php';
$missingSchemaRequirements = DatabaseSchema::missingRequirements((new Database())->connect());
if ($missingSchemaRequirements !== []) {
    http_response_code(503);
    require __DIR__ . '/../src/Views/errors/schema_update_required.php';
    exit;
}


// ======================================
// LOAD CONTROLLERS
// ======================================

require_once __DIR__ . '/../src/Controllers/ClientController.php';
require_once __DIR__ . '/../src/Controllers/ClaimController.php';
require_once __DIR__ . '/../src/Controllers/ReportController.php';
require_once __DIR__ . '/../src/Controllers/PolicyController.php';
require_once __DIR__ . '/../src/Controllers/InsuranceProductController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';
require_once __DIR__ . '/../src/Controllers/PaymentController.php';
require_once __DIR__ . '/../src/Controllers/NotificationController.php';
require_once __DIR__ . '/../src/Controllers/AuditController.php';

$clientController = new ClientController();
$claimController = new ClaimController();
$reportController = new ReportController();
$policyController = new PolicyController();
$productController = new InsuranceProductController();
$adminController = new AdminController();
$paymentController = new PaymentController();
$notificationController = new NotificationController();
$auditController = new AuditController();

if (
    ($_SESSION['role'] ?? '') === 'admin'
    && !array_key_exists('is_main_admin', $_SESSION)
) {
    $_SESSION['is_main_admin'] = $adminController->isMainAdmin();
}
if (in_array($_SESSION['role'] ?? '', ['admin', 'client'], true)) {
    $notificationController->refreshUnreadCount();
}


// ======================================
// ROUTING VARIABLES
// ======================================

$page = $_GET['page'] ?? 'dashboard';

// Operational modules contain customer records and are restricted to staff.
// Client accounts use the dashboard and their own account credentials only.
if (
    ($_SESSION['role'] ?? '') === 'client'
    && !in_array(
        $page,
        ['home', 'dashboard', 'services', 'coverage', 'claims-info', 'policies', 'purchase-policy', 'request-renewal', 'delete-policy', 'claims', 'create-claim', 'view-claim', 'download-claim-document', 'payments', 'make-payment', 'make-renewal-payment', 'submit-payment', 'download-payment-proof', 'download-payment-receipt', 'profile', 'change-password', 'notifications', 'notification-count'],
        true
    )
) {
    http_response_code(403);
    require __DIR__ . '/../src/Views/auth/forbidden.php';
    exit;
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);


// ======================================
// HANDLE POST REQUESTS
// ======================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('Your session expired or the request token is invalid. Reload the page and try again.');
    }

    switch ($page) {

        case 'notifications':
            AuthMiddleware::requireRole(['admin', 'client']);
            $notificationController->markRead();
            exit;

        case 'home':
            header('Location: index.php?page=dashboard');
            exit;

        case 'profile':
            AuthMiddleware::requireRole(['client']);
            $clientController->updateProfile();
            exit;

        case 'change-password':
            AuthMiddleware::requireRole(['client']);
            $clientController->changePassword();
            exit;

        case 'submit-payment':
            AuthMiddleware::requireRole(['client']);
            $paymentController->submitForClient();
            exit;

        case 'review-payment':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=payments');
                exit;
            }
            $paymentController->reviewClientPayment($id);
            exit;

        case 'payments':
            $paymentController->index();
            exit;

        case 'create-payment':
            AuthMiddleware::requireRole(['admin']);
            $paymentController->store();
            exit;

        case 'admin-create-client':
            AuthMiddleware::requireRole(['admin']);
            $adminController->storeUser();
            exit;

        case 'admin-edit-client':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=admin-clients');
                exit;
            }
            $adminController->updateUser($id);
            exit;

        case 'admin-delete-client':
            AuthMiddleware::requireRole(['admin']);
            $deleteId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$deleteId || $deleteId < 1) {
                header('Location: index.php?page=admin-clients');
                exit;
            }
            $adminController->deleteUser($deleteId);
            exit;

        case 'admin-create-manager':
            AuthMiddleware::requireRole(['admin']);
            $adminController->storeAdmin();
            exit;

        case 'admin-edit-manager':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=admin-managers');
                exit;
            }
            $adminController->updateAdmin($id);
            exit;

        case 'admin-delete-manager':
            AuthMiddleware::requireRole(['admin']);
            $managerId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$managerId || $managerId < 1) {
                header('Location: index.php?page=admin-managers');
                exit;
            }
            $adminController->deleteAdmin($managerId);
            exit;

        // CLIENT MANAGEMENT

        case 'create-client':
            $clientController->store();
            exit;

        case 'edit-client':
            if (!$id || $id < 1) {
                header('Location: index.php?page=clients');
                exit;
            }

            $clientController->update($id);
            exit;

        case 'delete-client':
            if (!$id || $id < 1) {
                header('Location: index.php?page=clients');
                exit;
            }

            $clientController->destroy($id);
            exit;


        // CLAIMS MANAGEMENT

        case 'create-claim':
            $claimController->store();
            exit;

        case 'edit-claim':
            if (!$id || $id < 1) {
                header('Location: index.php?page=claims');
                exit;
            }

            $claimController->update($id);
            exit;

        case 'process-claim':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=claims');
                exit;
            }

            $claimController->process($id);
            exit;

        case 'settle-claim':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=claims');
                exit;
            }
            $claimController->settle($id);
            exit;

        case 'delete-claim':
            if (!$id || $id < 1) {
                header('Location: index.php?page=claims');
                exit;
            }

            $claimController->destroy($id);
            exit;

        // POLICY MANAGEMENT
        case 'create-policy':
            $policyController->store();
            exit;

        case 'purchase-policy':
            $policyController->storePurchase();
            exit;

        case 'review-policy-purchase':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=policies');
                exit;
            }
            $policyController->reviewPurchase($id);
            exit;

        case 'request-renewal':
            AuthMiddleware::requireRole(['client']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=policies');
                exit;
            }
            $policyController->requestRenewal($id);
            exit;

        case 'review-renewal':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=renewals');
                exit;
            }
            $policyController->reviewRenewal($id);
            exit;

        case 'create-product':
            AuthMiddleware::requireRole(['admin']);
            $productController->save();
            exit;

        case 'edit-product':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=products');
                exit;
            }
            $productController->save($id);
            exit;

        case 'activate-product':
        case 'deactivate-product':
            AuthMiddleware::requireRole(['admin']);
            if (!$id || $id < 1) {
                header('Location: index.php?page=products');
                exit;
            }
            $productController->setStatus($id, $page === 'activate-product' ? 'active' : 'inactive');
            exit;

        case 'edit-policy':
            if (!$id || $id < 1) {
                header('Location: index.php?page=policies');
                exit;
            }
            $policyController->update($id);
            exit;

        case 'delete-policy':
            if (!$id || $id < 1) {
                header('Location: index.php?page=policies');
                exit;
            }
            $policyController->destroy($id);
            exit;


        default:
            header('Location: index.php');
            exit;
    }
}


// ======================================
// HANDLE GET REQUESTS
// ======================================

switch ($page) {

    case 'notification-count':
        $notificationController->countUnreadJson();
        exit;

    case 'api-search':
        AuthMiddleware::requireRole(['admin']);
        $search = $_GET['search'] ?? '';
        $type = $_GET['type'] ?? 'clients';
        if (
            !is_string($search)
            || strlen($search) > 100
            || !is_string($type)
            || !in_array($type, ['clients', 'policies', 'claims', 'accounts'], true)
        ) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Invalid search request.']);
            exit;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            $keyword = trim($search);
            $ids = match ($type) {
                'clients' => $clientController->searchIds($keyword),
                'policies' => $policyController->searchIds($keyword),
                'claims' => $claimController->searchIds($keyword),
                'accounts' => $adminController->searchUserIds($keyword),
                default => throw new LogicException('Validated search type was not recognized.'),
            };
            echo json_encode(
                ['ids' => $ids],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Unable to search records right now.']);
        }
        exit;

    case 'notifications':
        AuthMiddleware::requireRole(['admin', 'client']);
        $notificationController->index();
        exit;

    case 'audit-logs':
        AuthMiddleware::requireRole(['admin']);
        $auditController->index();
        exit;

    case 'profile':
        AuthMiddleware::requireRole(['client']);
        $clientController->profile();
        exit;

    case 'payments':
        AuthMiddleware::requireRole(['admin', 'client']);
        $paymentController->index();
        exit;

    case 'make-payment':
        AuthMiddleware::requireRole(['client']);
        if (!$id || $id < 1) {
            header('Location: index.php?page=payments');
            exit;
        }
        $paymentController->createForClient($id);
        exit;

    case 'make-renewal-payment':
        AuthMiddleware::requireRole(['client']);
        if (!$id || $id < 1) {
            header('Location: index.php?page=policies');
            exit;
        }
        $paymentController->createForRenewal($id);
        exit;

    case 'download-payment-proof':
        AuthMiddleware::requireRole(['admin', 'client']);
        if (!$id || $id < 1) {
            http_response_code(404);
            exit('Payment proof not found.');
        }
        $paymentController->downloadProof($id);
        exit;

    case 'download-payment-receipt':
        AuthMiddleware::requireRole(['admin', 'client']);
        if (!$id || $id < 1) {
            http_response_code(404);
            exit('Receipt not found.');
        }
        $paymentController->downloadReceipt($id);
        exit;

    case 'payment-report':
        AuthMiddleware::requireRole(['admin']);
        $paymentController->downloadReport();
        exit;

    case 'create-payment':
        AuthMiddleware::requireRole(['admin']);
        $paymentController->create();
        exit;

    case 'home':
        header('Location: index.php?page=dashboard');
        exit;

    case 'services':
        require __DIR__ . '/../src/Views/auth/services.php';
        exit;

    case 'coverage':
        require __DIR__ . '/../src/Views/auth/coverage.php';
        exit;

    case 'claims-info':
        require __DIR__ . '/../src/Views/auth/claims_info.php';
        exit;

    case 'admin-managers':
        AuthMiddleware::requireRole(['admin']);
        $adminController->admins();
        exit;

    case 'products':
        AuthMiddleware::requireRole(['admin']);
        $productController->index();
        exit;

    case 'create-product':
        AuthMiddleware::requireRole(['admin']);
        $productController->form();
        exit;

    case 'edit-product':
        AuthMiddleware::requireRole(['admin']);
        if (!$id || $id < 1) {
            header('Location: index.php?page=products');
            exit;
        }
        $productController->form($id);
        exit;

    case 'admin-create-manager':
        AuthMiddleware::requireRole(['admin']);
        $adminController->createAdmin();
        exit;

    case 'admin-edit-manager':
        AuthMiddleware::requireRole(['admin']);
        if (!$id || $id < 1) {
            header('Location: index.php?page=admin-managers');
            exit;
        }
        $adminController->editAdmin($id);
        exit;

    case 'admin-clients':
        AuthMiddleware::requireRole(['admin']);
        $adminController->users();
        exit;

    case 'admin-create-client':
        AuthMiddleware::requireRole(['admin']);
        $adminController->createUser();
        exit;

    case 'admin-edit-client':
        AuthMiddleware::requireRole(['admin']);
        if (!$id || $id < 1) {
            header('Location: index.php?page=admin-clients');
            exit;
        }
        $adminController->editUser($id);
        exit;

    // CLIENT MANAGEMENT

    case 'clients':
        $clientController->index();
        exit;

    case 'create-client':
        $clientController->create();
        exit;

    case 'view-client':
        if (!$id || $id < 1) {
            header('Location: index.php?page=clients');
            exit;
        }

        $clientController->show($id);
        exit;

    case 'edit-client':
        if (!$id || $id < 1) {
            header('Location: index.php?page=clients');
            exit;
        }

        $clientController->edit($id);
        exit;


    // CLAIMS MANAGEMENT

    case 'claims':
        $claimController->index();
        exit;

    case 'create-claim':
        $claimController->create();
        exit;

    case 'view-claim':
        if (!$id || $id < 1) {
            header('Location: index.php?page=claims');
            exit;
        }

        $claimController->show($id);
        exit;

    case 'download-claim-document':
        AuthMiddleware::requireRole(['admin', 'client']);
        if (!$id || $id < 1) {
            http_response_code(404);
            exit('Document not found.');
        }
        $claimController->downloadDocument($id);
        exit;

    case 'edit-claim':
        if (!$id || $id < 1) {
            header('Location: index.php?page=claims');
            exit;
        }

        $claimController->edit($id);
        exit;

    // POLICY MANAGEMENT
    case 'policies':
        $policyController->index();
        exit;

    case 'renewals':
        AuthMiddleware::requireRole(['admin']);
        $policyController->renewals();
        exit;

    case 'create-policy':
        $policyController->create();
        exit;

    case 'purchase-policy':
        AuthMiddleware::requireRole(['client']);
        $policyController->purchase();
        exit;

    case 'view-policy':
        if (!$id || $id < 1) {
            header('Location: index.php?page=policies');
            exit;
        }
        $policyController->show($id);
        exit;

    case 'edit-policy':
        if (!$id || $id < 1) {
            header('Location: index.php?page=policies');
            exit;
        }
        $policyController->edit($id);
        exit;


    // REPORTS & STATISTICS

    case 'report-clients':
        $reportController->show('clients');
        exit;

    case 'report-policies':
        $reportController->show('policies');
        exit;

    case 'report-claims':
        $reportController->show('claims');
        exit;

    case 'report-financials':
        $reportController->show('financials');
        exit;

    case 'reports':
        $reportController->index();
        exit;


    // DASHBOARD

    case 'dashboard':
    default:
        break;
}


// ======================================
// DASHBOARD DATA
// ======================================

$fullName = htmlspecialchars(
    $_SESSION['full_name'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$email = htmlspecialchars(
    $_SESSION['email'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

$role = $_SESSION['role'] ?? '';
$clientPolicies = [];
$clientClaims = [];
$adminDashboardStats = [];
$adminRecentActivity = [];
$adminPendingTasks = [];
if ($role === 'client') {
    require_once __DIR__ . '/../config/database.php';
    $db = (new Database())->connect();
    $stmt = $db->prepare(
        'SELECT p.policy_id, p.policy_type, p.premium, p.start_date, p.end_date, p.status
         FROM policies p INNER JOIN clients c ON c.client_id = p.client_id
         WHERE c.user_id = :user_id ORDER BY p.policy_id ASC'
    );
    $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $clientPolicies = $stmt->fetchAll();
    $stmt = $db->prepare(
        'SELECT cl.claim_date, cl.amount, cl.description, cl.status, p.policy_type
         FROM claims cl INNER JOIN policies p ON p.policy_id = cl.policy_id
         INNER JOIN clients c ON c.client_id = p.client_id
         WHERE c.user_id = :user_id ORDER BY cl.claim_id DESC'
    );
    $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $clientClaims = $stmt->fetchAll();
} elseif ($role === 'admin') {
    $adminDashboardStats = $reportController->dashboardStatistics();
    require_once __DIR__ . '/../src/Models/AuditLog.php';
    $adminRecentActivity = (new AuditLog())->recent(8);
    $adminPendingTasks = array_values(array_filter([
        [
            'label' => 'Purchase requests',
            'description' => 'Review new policy requests.',
            'count' => $adminDashboardStats['pending_policies'],
            'url' => 'index.php?page=policies',
        ],
        [
            'label' => 'Payments to verify',
            'description' => 'Review submitted payment proofs.',
            'count' => $adminDashboardStats['pending_payments'],
            'url' => 'index.php?page=payments',
        ],
        [
            'label' => 'Claims to review',
            'description' => 'Review open insurance claims.',
            'count' => $adminDashboardStats['open_claims'],
            'url' => 'index.php?page=claims',
        ],
        [
            'label' => 'Renewals to review',
            'description' => 'Review pending policy renewals.',
            'count' => $adminDashboardStats['pending_renewals'],
            'url' => 'index.php?page=renewals',
        ],
    ], static fn(array $task): bool => $task['count'] > 0));
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | INSURECARE</title>

    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/policies.css?v=ui-20261204">
</head>

<body class="dashboard-page<?= $role === 'client' ? ' client-dashboard-page' : '' ?>">

    <?php require __DIR__ . '/../src/Views/layouts/header.php'; ?>

    <main class="dashboard-container">

        <!-- WELCOME SECTION -->
        <section class="dashboard-welcome">

            <h2>Welcome back, <?= $fullName ?>!</h2>

            <p>
                <?php if ($role === 'admin'): ?>
                    Monitor clients, policies, claims, payments, and reports from one central dashboard.
                <?php else: ?>
                    Review your policies, track claims, and manage your client account.
                <?php endif; ?>
            </p>

            <span class="dashboard-role">
                <?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?> Account
            </span>

        </section>


        <?php if ($role === 'admin'): ?>
        <section class="dashboard-section" aria-labelledby="dashboardStatsHeading">
            <div class="dashboard-section-heading">
                <h3 id="dashboardStatsHeading">Operational Snapshot</h3>
                <p>Current queues and policies requiring attention.</p>
            </div>
            <div class="dashboard-grid dashboard-summary-grid">
                <?php foreach ([
                    ['Clients', $adminDashboardStats['clients']],
                    ['Active Policies', $adminDashboardStats['active_policies']],
                    ['Awaiting Client Payment', $adminDashboardStats['payment_pending_policies']],
                    ['Expiring in 30 Days', $adminDashboardStats['expiring_policies']],
                ] as [$label, $count]): ?>
                    <article class="dashboard-card dashboard-stat-card">
                        <h4><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></h4>
                        <p class="dashboard-stat-value"><?= number_format((int) $count) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php else: ?>
        <?php
            $activePoliciesCount = count(array_filter(
                $clientPolicies,
                static fn (array $p): bool => strtolower((string) ($p['status'] ?? '')) === 'active'
            ));
            $totalClientPremium = array_sum(array_map(
                static fn (array $p): float => (float) ($p['premium'] ?? 0),
                $clientPolicies
            ));
            $pendingClaimsCount = count(array_filter(
                $clientClaims,
                static fn (array $c): bool => strtolower((string) ($c['status'] ?? '')) === 'pending'
            ));
        ?>
        <section class="dashboard-section" aria-label="Client overview metrics">
            <div class="dashboard-grid dashboard-summary-grid">
                <article class="dashboard-card dashboard-stat-card">
                    <h4>Active Policies</h4>
                    <p class="dashboard-stat-value"><?= number_format($activePoliciesCount) ?></p>
                </article>
                <article class="dashboard-card dashboard-stat-card">
                    <h4>Total Premium Value</h4>
                    <p class="dashboard-stat-value"><?= number_format($totalClientPremium, 0) ?></p>
                </article>
                <article class="dashboard-card dashboard-stat-card">
                    <h4>Submitted Claims</h4>
                    <p class="dashboard-stat-value"><?= number_format(count($clientClaims)) ?></p>
                </article>
                <article class="dashboard-card dashboard-stat-card">
                    <h4>Pending Review</h4>
                    <p class="dashboard-stat-value"><?= number_format($pendingClaimsCount) ?></p>
                </article>
            </div>
        </section>

        <section class="dashboard-section">
            <div class="dashboard-section-heading">
                <h3>Your client account</h3>
                <p>Review policies and claims linked to your account.</p>
            </div>
            <div class="dashboard-grid">
                <article class="dashboard-card">
                    <div class="dashboard-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                    </div>
                    <h4>My Policies</h4>
                    <p><?= count($clientPolicies) ?> <?= count($clientPolicies) === 1 ? 'policy' : 'policies' ?> linked to your account.</p>
                    <a href="index.php?page=policies" class="dashboard-card-link">View Policies →</a>
                </article>

                <article class="dashboard-card">
                    <div class="dashboard-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                    </div>
                    <h4>My Claims</h4>
                    <p><?= count($clientClaims) ?> <?= count($clientClaims) === 1 ? 'claim' : 'claims' ?> submitted.</p>
                    <a href="index.php?page=claims" class="dashboard-card-link">Track Claims →</a>
                </article>

                <article class="dashboard-card">
                    <div class="dashboard-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                            <line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                    </div>
                    <h4>Payments</h4>
                    <p>Review premium and insurance payment records.</p>
                    <a href="index.php?page=payments" class="dashboard-card-link">View Payments →</a>
                </article>

                <article class="dashboard-card">
                    <div class="dashboard-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="16"/>
                            <line x1="8" y1="12" x2="16" y2="12"/>
                        </svg>
                    </div>
                    <h4>Purchase Coverage</h4>
                    <p>Choose an insurance plan and add it to your account.</p>
                    <a href="index.php?page=purchase-policy" class="dashboard-card-link">Buy a Policy →</a>
                </article>

                <article class="dashboard-card">
                    <div class="dashboard-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </div>
                    <h4>My Profile</h4>
                    <p>Manage your personal and contact information.</p>
                    <a href="index.php?page=profile" class="dashboard-card-link">Edit Profile →</a>
                </article>
            </div>
        </section>
        <?php endif; ?>


        <?php if ($role === 'admin'): ?>
        <section class="dashboard-section dashboard-focus-grid" aria-label="Pending work and recent activity">
            <section class="dashboard-panel" aria-labelledby="dashboardTasksHeading">
                <div class="dashboard-section-heading">
                    <h3 id="dashboardTasksHeading">Pending Work</h3>
                    <p>Items that may need your review.</p>
                </div>
                <?php if ($adminPendingTasks): ?>
                    <ul class="dashboard-task-list">
                        <?php foreach ($adminPendingTasks as $task): ?>
                            <li>
                                <a class="dashboard-task-link" href="<?= htmlspecialchars($task['url'], ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="dashboard-task-copy">
                                        <strong><?= htmlspecialchars($task['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small><?= htmlspecialchars($task['description'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </span>
                                    <span class="dashboard-task-count"><?= number_format((int) $task['count']) ?></span>
                                    <span class="dashboard-task-arrow" aria-hidden="true">→</span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="dashboard-panel-empty">No items are waiting for review.</p>
                <?php endif; ?>
            </section>

            <section class="dashboard-panel" aria-labelledby="dashboardActivityHeading">
                <div class="dashboard-section-heading">
                    <h3 id="dashboardActivityHeading">Recent Activity</h3>
                    <p>The latest changes recorded in the system.</p>
                </div>
                <?php if ($adminRecentActivity): ?>
                    <ul class="dashboard-activity-list">
                        <?php foreach ($adminRecentActivity as $activity): ?>
                            <?php
                            $activityAction = ucwords(str_replace(
                                ['.', '_'],
                                ' ',
                                (string) $activity['action']
                            ));
                            $activityEntity = ucwords(str_replace(
                                ['_', '-'],
                                ' ',
                                (string) $activity['entity_type']
                            ));
                            $actorName = trim((string) ($activity['actor_name'] ?? '')) !== ''
                                ? (string) $activity['actor_name']
                                : ucfirst((string) $activity['actor_role']);
                            $createdAt = (string) $activity['created_at'];
                            $activityTimestamp = strtotime($createdAt);
                            ?>
                            <li class="dashboard-activity-item">
                                <span class="dashboard-activity-marker" aria-hidden="true"></span>
                                <div class="dashboard-activity-copy">
                                    <strong><?= htmlspecialchars($activityAction, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <p>
                                        <?= htmlspecialchars($activityEntity, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($activity['entity_id'] !== null): ?>
                                            <?= htmlspecialchars((string) $activity['entity_id'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                        · <?= htmlspecialchars($actorName, ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                                <time datetime="<?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= $activityTimestamp === false
                                        ? htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8')
                                        : date('M j, Y · g:i A', $activityTimestamp) ?>
                                </time>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="dashboard-panel-empty">No activity has been recorded yet.</p>
                <?php endif; ?>
            </section>
        </section>

        <section class="dashboard-section" aria-labelledby="dashboardQuickActionsHeading">
            <div class="dashboard-section-heading">
                <h3 id="dashboardQuickActionsHeading">Quick Actions</h3>
                <p>Start common tasks without searching through the menus.</p>
            </div>
            <div class="dashboard-quick-actions">
                <a class="dashboard-quick-action" href="index.php?page=create-client">
                    <span class="dashboard-quick-action-icon" aria-hidden="true">+</span>
                    <span>Add Client</span>
                </a>
                <a class="dashboard-quick-action" href="index.php?page=create-policy">
                    <span class="dashboard-quick-action-icon" aria-hidden="true">+</span>
                    <span>Create Policy</span>
                </a>
                <a class="dashboard-quick-action" href="index.php?page=create-claim">
                    <span class="dashboard-quick-action-icon" aria-hidden="true">+</span>
                    <span>Register Claim</span>
                </a>
            </div>
        </section>
        <?php endif; ?>


        <!-- FOOTER -->
        <footer class="dashboard-footer">
            <?php require __DIR__ . '/../src/Views/layouts/support_links.php'; ?>
            <p class="dashboard-footer-copyright">
                &copy; <?= date('Y') ?> INSURECARE Insurance Management System. All rights reserved.
            </p>
        </footer>

    </main>

</body>
</html>
