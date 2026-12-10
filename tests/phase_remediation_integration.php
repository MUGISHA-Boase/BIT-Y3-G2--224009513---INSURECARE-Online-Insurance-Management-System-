<?php

/**
 * Integration coverage for schema readiness, login throttling, claim ownership
 * and settlements, policy purchase and payment flows, financial reporting,
 * audit events, and the phase-remediation migration.
 *
 * Run with: C:\xampp\php\php.exe tests\phase_remediation_integration.php
 * Optional connection settings: INSURANCE_TEST_DB_HOST, INSURANCE_TEST_DB_PORT,
 * INSURANCE_TEST_DB_USER, and INSURANCE_TEST_DB_PASSWORD.
 *
 * The test account must be allowed to create and drop databases. This script
 * creates uniquely named temporary databases and drops them in a finally block;
 * use a disposable test server/account, never production data.
 */

require_once __DIR__ . '/../src/Models/Claim.php';
require_once __DIR__ . '/../src/Models/Payment.php';
require_once __DIR__ . '/../src/Models/Policy.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/ReportController.php';
require_once __DIR__ . '/../src/Models/DatabaseSchema.php';

$host = getenv('INSURANCE_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('INSURANCE_TEST_DB_PORT') ?: '3306';
$username = getenv('INSURANCE_TEST_DB_USER') ?: 'root';
$password = getenv('INSURANCE_TEST_DB_PASSWORD') ?: '';
$adminDb = new PDO(
    "mysql:host={$host};port={$port};charset=utf8mb4",
    $username,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

function assertTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function findPaymentOverviewPolicy(array $overview, int $policyId): array|false
{
    foreach ($overview['clients'] as $client) {
        foreach ($client['policies'] as $policy) {
            if ((int) $policy['policy_id'] === $policyId) {
                return $policy;
            }
        }
    }
    return false;
}

function createSchema(PDO $connection, string $databaseName): void
{
    global $host, $port, $username, $password;
    $connection->exec('CREATE DATABASE `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $db = new PDO(
        'mysql:host=' . $host . ';port=' . $port
            . ';dbname=' . $databaseName . ';charset=utf8mb4',
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read database/schema.sql.');
    }
    $schema = preg_replace('/^\s*--.*$/m', '', $schema);
    foreach (explode(';', $schema) as $statement) {
        $statement = trim($statement);
        if ($statement === '' || preg_match('/^(CREATE DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        $db->exec($statement);
    }
}

function connectDatabase(string $host, string $port, string $databaseName, string $username, string $password): PDO
{
    return new PDO(
        "mysql:host={$host};port={$port};dbname={$databaseName};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

function attachDatabase(object $model, PDO $connection): void
{
    $property = new ReflectionProperty($model, 'db');
    $property->setAccessible(true);
    $property->setValue($model, $connection);
}

function expectInvalidArgument(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (InvalidArgumentException $exception) {
        return;
    }
    throw new RuntimeException($message);
}

$suffix = bin2hex(random_bytes(5));
$testDatabase = 'insurance_test_' . $suffix;
$migrationDatabase = 'insurance_migration_test_' . $suffix;
$databases = [$testDatabase, $migrationDatabase];
$createdDatabases = [];

try {
    foreach ($databases as $databaseName) {
        $createdDatabases[] = $databaseName;
        createSchema($adminDb, $databaseName);
    }

    $db = connectDatabase($host, $port, $testDatabase, $username, $password);
    assertTest(
        DatabaseSchema::missingRequirements($db) === [],
        'The fresh schema was reported as missing required application updates.'
    );
    $today = (string) $db->query('SELECT CURRENT_DATE()')->fetchColumn();
    $endDate = (new DateTimeImmutable($today))->modify('+1 year')->format('Y-m-d');
    $users = $db->prepare(
        "INSERT INTO users (username, email, password_hash, role)
         VALUES (:username, :email, :password_hash, :role)"
    );
    foreach ([
        ['admin', 'admin@example.test', 'admin'],
        ['client', 'client@example.test', 'client'],
        ['other-client', 'other@example.test', 'client'],
    ] as [$name, $email, $role]) {
        $users->execute([
            'username' => $name,
            'email' => $email,
            'password_hash' => 'test-only-hash',
            'role' => $role,
        ]);
    }
    $adminId = (int) $db->query("SELECT user_id FROM users WHERE username = 'admin'")->fetchColumn();
    $clientId = (int) $db->query("SELECT user_id FROM users WHERE username = 'client'")->fetchColumn();
    $otherClientId = (int) $db->query("SELECT user_id FROM users WHERE username = 'other-client'")->fetchColumn();

    $auth = (new ReflectionClass(AuthController::class))->newInstanceWithoutConstructor();
    attachDatabase($auth, $db);
    for ($attempt = 1; $attempt < 5; $attempt++) {
        assertTest(
            !$auth->login('client@example.test', 'wrong-password', 'client'),
            'Invalid credentials unexpectedly authenticated.'
        );
    }
    assertTest(
        !$auth->isLoginRateLimited('client@example.test'),
        'An account was rate-limited before the configured failed-attempt threshold.'
    );
    assertTest(
        !$auth->login('client@example.test', 'wrong-password', 'client')
            && $auth->isLoginRateLimited('client@example.test'),
        'The account/IP login limit did not activate at the configured threshold.'
    );

    $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $auth->login('unknown-' . $attempt . '@example.test', 'wrong-password', 'client');
    }
    assertTest(
        $auth->isLoginRateLimited('another-unknown@example.test'),
        'The IP-wide login limit did not activate at its configured threshold.'
    );

    $clientInsert = $db->prepare(
        'INSERT INTO clients (full_name, national_id, phone, user_id)
         VALUES (:full_name, :national_id, :phone, :user_id)'
    );
    $clientInsert->execute([
        'full_name' => 'Test Client',
        'national_id' => 'TEST-CLIENT-1',
        'phone' => '000000000',
        'user_id' => $clientId,
    ]);
    $clientRecordId = (int) $db->lastInsertId();
    $clientInsert->execute([
        'full_name' => 'Other Client',
        'national_id' => 'TEST-CLIENT-2',
        'phone' => '000000001',
        'user_id' => $otherClientId,
    ]);
    $otherClientRecordId = (int) $db->lastInsertId();

    $products = $db->prepare(
        'INSERT INTO insurance_products
            (product_name, description, coverage_limit, base_premium, duration_months)
         VALUES (:name, :description, :coverage, :premium, 12)'
    );
    $products->execute([
        'name' => 'Test Product',
        'description' => 'Disposable integration-test product.',
        'coverage' => 10000,
        'premium' => 1000,
    ]);
    $productId = (int) $db->lastInsertId();
    $policyInsert = $db->prepare(
        'INSERT INTO policies
            (client_id, product_id, policy_number, policy_type, premium, coverage_amount,
             duration_months, start_date, end_date, status, activated_at)
         VALUES
            (:client_id, :product_id, :policy_number, :policy_type, :premium, :coverage,
             12, :start_date, :end_date, :status, CURRENT_TIMESTAMP)'
    );
    $policyInsert->execute([
        'client_id' => $clientRecordId,
        'product_id' => $productId,
        'policy_number' => 'TEST-' . $suffix . '-1',
        'policy_type' => 'Test Product',
        'premium' => 1000,
        'coverage' => 10000,
        'start_date' => $today,
        'end_date' => $endDate,
        'status' => 'active',
    ]);
    $policyId = (int) $db->lastInsertId();
    $policyInsert->execute([
        'client_id' => $clientRecordId,
        'product_id' => $productId,
        'policy_number' => 'TEST-' . $suffix . '-2',
        'policy_type' => 'Test Product',
        'premium' => 2000,
        'coverage' => 20000,
        'start_date' => $today,
        'end_date' => $endDate,
        'status' => 'active',
    ]);
    $renewalPolicyId = (int) $db->lastInsertId();
    $policyInsert->execute([
        'client_id' => $otherClientRecordId,
        'product_id' => $productId,
        'policy_number' => 'TEST-' . $suffix . '-3',
        'policy_type' => 'Test Product',
        'premium' => 500,
        'coverage' => 5000,
        'start_date' => $today,
        'end_date' => $endDate,
        'status' => 'active',
    ]);
    $unpaidPolicyId = (int) $db->lastInsertId();

    $_SESSION['user_id'] = $clientId;
    $_SESSION['role'] = 'client';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

    $claim = new Claim();
    attachDatabase($claim, $db);
    $claimId = $claim->create([
        'policy_id' => $policyId,
        'claim_date' => $today,
        'amount' => '600.00',
        'description' => 'Test incident',
    ], [], $clientId, $clientId);
    assertTest($claim->getByIdForUser($claimId, $clientId) !== false, 'Claim owner cannot read their claim.');
    assertTest($claim->getByIdForUser($claimId, $otherClientId) === false, 'Another client can read a claim they do not own.');
    assertTest($claim->delete(999999) === false, 'Deleting a missing claim reported success.');
    expectInvalidArgument(function () use ($claim, $policyId, $today, $clientId): void {
        $claim->create([
            'policy_id' => $policyId,
            'claim_date' => $today,
            'amount' => '10000.01',
            'description' => 'Over coverage',
        ], [], $clientId, $clientId);
    }, 'Claim amount above coverage was accepted.');
    expectInvalidArgument(function () use ($claim, $policyId, $today, $otherClientId): void {
        $claim->create([
            'policy_id' => $policyId,
            'claim_date' => $today,
            'amount' => '100.00',
            'description' => 'Wrong owner',
        ], [], $otherClientId, $otherClientId);
    }, 'A client submitted a claim against another client policy.');

    $_SESSION['user_id'] = $adminId;
    $_SESSION['role'] = 'admin';
    assertTest(!$claim->process($claimId, 'approved', $adminId, '', 600.01), 'Approval above the requested amount was accepted.');
    assertTest($claim->process($claimId, 'approved', $adminId, '', 500.00), 'Valid claim approval failed.');
    $claim->recordSettlement($claimId, $adminId, 200.00, $today, 'Bank Transfer', 'TEST-PART-1');
    $partial = $claim->getById($claimId);
    assertTest($partial['settlement_status'] === 'partially_settled', 'Partial settlement status is incorrect.');
    assertTest((float) $partial['remaining_settlement'] === 300.0, 'Partial settlement balance is incorrect.');
    expectInvalidArgument(function () use ($claim, $claimId, $adminId, $today): void {
        $claim->recordSettlement($claimId, $adminId, 300.01, $today, 'Bank Transfer', 'TEST-OVER');
    }, 'Settlement above remaining approved balance was accepted.');
    $claim->recordSettlement($claimId, $adminId, 300.00, $today, 'Bank Transfer', 'TEST-PART-2');
    $settled = $claim->getById($claimId);
    assertTest($settled['settlement_status'] === 'settled', 'Full settlement status is incorrect.');
    assertTest($settled['closed_at'] !== null, 'Fully settled claim was not closed.');
    assertTest(!$claim->delete($claimId), 'An approved claim could be deleted.');

    $pendingClaimId = $claim->create([
        'policy_id' => $policyId,
        'claim_date' => $today,
        'amount' => '100.00',
        'description' => 'Pending claim for delete test',
    ], [], $clientId, $clientId);
    assertTest($claim->delete($pendingClaimId), 'Deleting an eligible pending claim failed.');

    $payment = new Payment();
    attachDatabase($payment, $db);
    $policy = new Policy();
    attachDatabase($policy, $db);

    $_SESSION['user_id'] = $clientId;
    $_SESSION['role'] = 'client';
    $purchasedPolicyId = $policy->purchase($clientId, $productId);
    assertTest(is_int($purchasedPolicyId) && $purchasedPolicyId > 0, 'Client policy purchase did not return its policy ID.');
    $purchasedPolicy = $db->prepare(
        'SELECT status, start_date, end_date FROM policies WHERE policy_id = :policy_id'
    );
    $purchasedPolicy->execute(['policy_id' => $purchasedPolicyId]);
    $purchasedPolicy = $purchasedPolicy->fetch(PDO::FETCH_ASSOC);
    assertTest(
        $purchasedPolicy['status'] === 'payment_pending'
            && $purchasedPolicy['start_date'] === null
            && $purchasedPolicy['end_date'] === null,
        'A new purchase did not wait for payment verification before coverage.'
    );
    $purchasePaymentContext = $payment->getClientPaymentContext($purchasedPolicyId, $clientId);
    assertTest(
        $purchasePaymentContext !== false && $purchasePaymentContext['can_submit'],
        'A newly purchased policy is not ready for direct payment submission.'
    );
    assertTest(
        $purchasePaymentContext !== false && $purchasePaymentContext['policy']['can_delete'],
        'A new purchase without payment history was not marked as removable.'
    );
    $clientPolicyRows = $policy->getForUser($clientId);
    $purchasedPolicyRow = false;
    foreach ($clientPolicyRows as $clientPolicyRow) {
        if ((int) $clientPolicyRow['policy_id'] === $purchasedPolicyId) {
            $purchasedPolicyRow = $clientPolicyRow;
            break;
        }
    }
    assertTest(
        $purchasedPolicyRow !== false && $purchasedPolicyRow['can_delete'],
        'The client policy list did not expose the safe removal state.'
    );
    $wrongOwnerDelete = $policy->deleteForClient($purchasedPolicyId, $otherClientId);
    assertTest(
        !$wrongOwnerDelete
            && $policy->getById($purchasedPolicyId) !== false,
        'A client deleted a policy owned by another account.'
    );
    assertTest(
        $payment->getClientPaymentContext($purchasedPolicyId, $otherClientId) === false,
        'Another client can access the new policy payment flow.'
    );
    $accidentalPolicyId = $policy->purchase($clientId, $productId);
    assertTest(
        is_int($accidentalPolicyId)
            && $policy->deleteForClient($accidentalPolicyId, $clientId)
            && $policy->getById($accidentalPolicyId) === false,
        'A client could not remove their own unused policy purchase.'
    );
    $otherClientOverview = $payment->getPaymentOverview($otherClientId);
    assertTest(
        count($otherClientOverview['clients']) === 1
            && count($otherClientOverview['clients'][0]['policies']) === 1
            && (int) $otherClientOverview['clients'][0]['policies'][0]['policy_id'] === $unpaidPolicyId,
        "Client payment overview included another client's policy data."
    );
    $proof = [
        'stored_name' => bin2hex(random_bytes(16)) . '.png',
        'original_name' => 'payment-proof.png',
        'mime_type' => 'image/png',
    ];
    $submittedPaymentId = $payment->submitClientInstallment(
        $clientId,
        $purchasedPolicyId,
        1,
        'Bank Transfer',
        'Disposable integration test payment.',
        'TEST-DIRECT-PURCHASE',
        $proof
    );
    $submittedStatus = $db->prepare('SELECT status FROM payments WHERE payment_id = :payment_id');
    $submittedStatus->execute(['payment_id' => $submittedPaymentId]);
    assertTest($submittedStatus->fetchColumn() === 'pending', 'Submitted proof did not enter admin review.');
    $pendingOverview = $payment->getPaymentOverview($clientId);
    $pendingPolicySummary = findPaymentOverviewPolicy($pendingOverview, $purchasedPolicyId);
    assertTest(
        $pendingPolicySummary !== false
            && (float) $pendingPolicySummary['paid_amount'] === 0.0
            && (float) $pendingPolicySummary['outstanding_amount'] === 1000.0
            && $pendingPolicySummary['installments_paid'] === 0
            && $pendingPolicySummary['installments_due'] === 1
            && $pendingPolicySummary['next_installment']['status'] === 'pending',
        'Payment overview did not separate unverified amounts from paid installments.'
    );
    $blockedPolicyDeletion = false;
    try {
        $policy->deleteForClient($purchasedPolicyId, $clientId);
    } catch (DomainException $exception) {
        $blockedPolicyDeletion = true;
    }
    assertTest($blockedPolicyDeletion, 'A policy with submitted payment proof could be deleted.');
    $adminPaymentNotice = $db->prepare(
        "SELECT COUNT(*) FROM notifications
         WHERE recipient_user_id = :admin_id AND event_type = 'payment_submitted'"
    );
    $adminPaymentNotice->execute(['admin_id' => $adminId]);
    assertTest((int) $adminPaymentNotice->fetchColumn() > 0, 'Admin was not notified of submitted payment proof.');
    assertTest($payment->review($submittedPaymentId, $adminId, 'paid'), 'Admin payment verification failed.');
    $activatedPolicy = $db->prepare(
        'SELECT status, start_date, end_date FROM policies WHERE policy_id = :policy_id'
    );
    $activatedPolicy->execute(['policy_id' => $purchasedPolicyId]);
    $activatedPolicy = $activatedPolicy->fetch(PDO::FETCH_ASSOC);
    $expectedActivationEnd = (new DateTimeImmutable($today))
        ->modify('+12 months')->modify('-1 day')->format('Y-m-d');
    assertTest(
        $activatedPolicy['status'] === 'active'
            && $activatedPolicy['start_date'] === $today
            && $activatedPolicy['end_date'] === $expectedActivationEnd,
        'Coverage dates were not set from first-payment verification.'
    );
    $verifiedOverview = $payment->getPaymentOverview($clientId);
    $verifiedPolicySummary = findPaymentOverviewPolicy($verifiedOverview, $purchasedPolicyId);
    assertTest(
        $verifiedPolicySummary !== false
            && (float) $verifiedPolicySummary['paid_amount'] === 1000.0
            && (float) $verifiedPolicySummary['outstanding_amount'] === 0.0
            && $verifiedPolicySummary['installments_paid'] === 1
            && $verifiedPolicySummary['installments_due'] === 0,
        'Verified payment totals or per-policy installment totals are incorrect.'
    );
    $adminOverview = $payment->getPaymentOverview();
    $adminPolicySummary = findPaymentOverviewPolicy($adminOverview, $purchasedPolicyId);
    assertTest(
        $adminPolicySummary !== false
            && (float) $adminPolicySummary['paid_amount'] === 1000.0
            && (float) $adminOverview['total_paid'] >= 1000.0,
        'Admin payment overview did not include policy and portfolio totals.'
    );

    $_SESSION['user_id'] = $adminId;
    $_SESSION['role'] = 'admin';
    $paymentData = [
        'policy_id' => $policyId,
        'amount' => '300.00',
        'payment_date' => $today,
        'method' => 'Cash',
        'status' => 'paid',
        'reference' => 'TEST-MANUAL',
    ];
    assertTest($payment->create($paymentData), 'Valid manual payment failed.');
    $manualPaymentOverview = $payment->getPaymentOverview($clientId);
    $manuallyPaidPolicy = findPaymentOverviewPolicy($manualPaymentOverview, $policyId);
    assertTest(
        $manuallyPaidPolicy !== false
            && (float) $manuallyPaidPolicy['paid_amount'] === 300.0
            && (float) $manuallyPaidPolicy['outstanding_amount'] === 700.0,
        'Payment overview did not include direct payments without an installment plan.'
    );
    $paymentData['amount'] = '700.01';
    expectInvalidArgument(function () use ($payment, $paymentData): void {
        $payment->create($paymentData);
    }, 'Manual payment above remaining premium balance was accepted.');
    $paymentContext = $payment->getClientPaymentContext($policyId, $clientId);
    assertTest((float) $paymentContext['policy']['outstanding_amount'] === 700.0, 'Client payment balance is incorrect.');

    $db->prepare(
        'INSERT INTO payments (policy_id, amount, payment_date, method, status, reference)
         VALUES (:policy_id, 2000, :payment_date, :method, :status, :reference)'
    )->execute([
        'policy_id' => $renewalPolicyId,
        'payment_date' => $today,
        'method' => 'Cash',
        'status' => 'paid',
        'reference' => 'TEST-OLD-TERM',
    ]);
    $renewalInsert = $db->prepare(
        'INSERT INTO policy_renewals
            (policy_id, requested_by, product_id, product_name, renewal_premium, coverage_amount,
             duration_months, previous_start_date, previous_end_date, status)
         VALUES (:policy_id, :requested_by, :product_id, :product_name, 2000, 20000,
                 12, :start_date, :end_date, :status)'
    );
    $renewalInsert->execute([
        'policy_id' => $renewalPolicyId,
        'requested_by' => $clientId,
        'product_id' => $productId,
        'product_name' => 'Test Product',
        'start_date' => $today,
        'end_date' => $endDate,
        'status' => 'active',
    ]);
    $renewalId = (int) $db->lastInsertId();
    $planInsert = $db->prepare(
        'INSERT INTO payment_plans (policy_id, renewal_id, total_amount, installment_count, start_date)
         VALUES (:policy_id, :renewal_id, 2000, 1, :start_date)'
    );
    $planInsert->execute([
        'policy_id' => $renewalPolicyId,
        'renewal_id' => $renewalId,
        'start_date' => $today,
    ]);
    $planId = (int) $db->lastInsertId();
    $db->prepare(
        "INSERT INTO payments
            (policy_id, amount, payment_date, method, status, plan_id, installment_number, installments_total)
         VALUES (:policy_id, 500, :payment_date, 'Cash', 'paid', :plan_id, 1, 1)"
    )->execute([
        'policy_id' => $renewalPolicyId,
        'payment_date' => $today,
        'plan_id' => $planId,
    ]);
    $db->prepare('UPDATE policies SET current_renewal_id = :renewal_id WHERE policy_id = :policy_id')
        ->execute(['renewal_id' => $renewalId, 'policy_id' => $renewalPolicyId]);
    $outstanding = ReportController::getOutstandingPremiums($db);
    assertTest($outstanding === 2700.0, 'Outstanding premium report did not isolate the current renewal balance.');
    assertTest((int) $db->query('SELECT COUNT(*) FROM payments WHERE policy_id = ' . $unpaidPolicyId)->fetchColumn() === 0, 'Unexpected test payment rows exist.');

    $auditCount = (int) $db->query("SELECT COUNT(*) FROM audit_logs WHERE actor_user_id IS NOT NULL")->fetchColumn();
    assertTest($auditCount >= 7, 'Expected mutation audit entries were not recorded.');
    $auditActions = $db->query('SELECT action FROM audit_logs')->fetchAll(PDO::FETCH_COLUMN);
    assertTest(in_array('claim.settlement_recorded', $auditActions, true), 'Settlement audit event is missing.');
    assertTest(in_array('payment.manually_recorded', $auditActions, true), 'Manual payment audit event is missing.');

    $migrationDb = connectDatabase($host, $port, $migrationDatabase, $username, $password);
    $migrationDb->exec(
        'ALTER TABLE clients ADD COLUMN email VARCHAR(120) NULL, ADD UNIQUE KEY email (email)'
    );
    $migrationDb->exec('DROP TABLE audit_logs');
    $migrationDb->exec('DROP TABLE claim_settlements');
    $missingBeforeMigration = DatabaseSchema::missingRequirements($migrationDb);
    assertTest(
        in_array('audit_logs.audit_id', $missingBeforeMigration, true)
            && in_array('claim_settlements.settlement_id', $missingBeforeMigration, true),
        'The database readiness check did not identify missing remediation tables.'
    );
    $migration = file_get_contents(__DIR__ . '/../migrations/migrate_20261203_phase_remediation.sql');
    if ($migration === false) {
        throw new RuntimeException('Unable to read phase-remediation migration.');
    }
    $migration = preg_replace('/^\s*--.*$/m', '', $migration);
    foreach (explode(';', $migration) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $migrationDb->exec($statement);
        }
    }
    $legacyEmailColumn = $migrationDb->query(
        "SHOW COLUMNS FROM clients LIKE 'email'"
    )->fetchColumn();
    assertTest($legacyEmailColumn === false, 'Migration did not remove the duplicated client email column.');
    assertTest(
        (int) $migrationDb->query("SELECT COUNT(*) FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name IN ('audit_logs', 'claim_settlements')")->fetchColumn() === 2,
        'Migration did not create its supporting tables.'
    );
    assertTest(
        DatabaseSchema::missingRequirements($migrationDb) === [],
        'The database readiness check still reports missing requirements after migration.'
    );

    fwrite(STDOUT, "Phase-remediation integration checks passed.\n");
} finally {
    foreach ($createdDatabases as $databaseName) {
        $adminDb->exec('DROP DATABASE IF EXISTS `' . $databaseName . '`');
    }
}
