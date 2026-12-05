<?php

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/InsuranceProduct.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AuditLog.php';

class Policy
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
    }

    public function getAll(): array
    {
        return $this->db->query(
            "SELECT p.*, c.full_name,
                    (p.status IN ('pending', 'payment_pending')
                     AND NOT EXISTS (SELECT 1 FROM payments pay WHERE pay.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM payment_plans pp WHERE pp.policy_id = p.policy_id)) AS can_edit
             FROM policies p
             INNER JOIN clients c ON c.client_id = p.client_id
             ORDER BY p.policy_id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProducts(): array
    {
        return array_map([$this, 'formatProduct'], (new InsuranceProduct())->active());
    }

    public function getProductsForAdmin(): array
    {
        return array_map([$this, 'formatProduct'], (new InsuranceProduct())->active());
    }

    public function getProduct(string $policyType): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM insurance_products WHERE product_name = :product_name AND status = 'active' LIMIT 1"
        );
        $stmt->execute(['product_name' => $policyType]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        return $product ? $this->formatProduct($product) : false;
    }

    public function getProductById(int $productId): array|false
    {
        $product = (new InsuranceProduct())->find($productId);
        return $product ? $this->formatProduct($product) : false;
    }

    public function getActiveProductById(int $productId): array|false
    {
        $product = $this->getProductById($productId);
        return $product && $product['status'] === 'active' ? $product : false;
    }

    private function formatProduct(array $product): array
    {
        $product['policy_type'] = $product['product_name'];
        $product['premium'] = (float) $product['base_premium'];
        return $product;
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.full_name,
                    (p.status IN ('pending', 'payment_pending')
                     AND NOT EXISTS (SELECT 1 FROM payments pay WHERE pay.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM payment_plans pp WHERE pp.policy_id = p.policy_id)) AS can_edit
             FROM policies p
             INNER JOIN clients c ON c.client_id = p.client_id
             WHERE p.policy_id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $productStmt = $this->db->prepare(
                "SELECT product_id, product_name, base_premium, coverage_limit, duration_months
                 FROM insurance_products WHERE product_id = :product_id AND status = 'active' FOR UPDATE"
            );
            $productStmt->execute(['product_id' => $data['product_id']]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new InvalidArgumentException('Choose an active insurance product.');
            }

            $stmt = $this->db->prepare(
                "INSERT INTO policies
                    (client_id, product_id, policy_number, policy_type, premium, coverage_amount,
                     duration_months, start_date, end_date, status, approved_by, approved_at)
                 VALUES (:client_id, :product_id, :temporary_number, :policy_type, :premium, :coverage_amount,
                         :duration_months, NULL, NULL, 'payment_pending', :approved_by, NOW())"
            );
            $stmt->execute([
                'client_id' => $data['client_id'], 'product_id' => $product['product_id'],
                'temporary_number' => 'TMP-' . bin2hex(random_bytes(12)),
                'policy_type' => $product['product_name'],
                'premium' => $product['base_premium'],
                'coverage_amount' => $product['coverage_limit'],
                'duration_months' => $product['duration_months'],
                'approved_by' => $data['admin_user_id'],
            ]);
            $policyId = (int) $this->db->lastInsertId();
            $this->setPolicyNumber(
                $policyId,
                (string) $this->db->query('SELECT CURRENT_DATE()')->fetchColumn()
            );
            $stmt = $this->db->prepare('SELECT user_id FROM clients WHERE client_id = :client_id');
            $stmt->execute(['client_id' => $data['client_id']]);
            $userId = $stmt->fetchColumn();
            if ($userId !== false && $userId !== null) {
                Notification::createForUser(
                    $this->db, (int) $userId, 'policy_status', 'Policy awaiting payment',
                    $product['product_name'] . ' was added to your account. Coverage begins after the first installment is verified.',
                    'index.php?page=policies'
                );
            }
            AuditLog::record($this->db, 'policy.admin_created', 'policy', $policyId, [
                'client_id' => (int) $data['client_id'],
                'product_id' => (int) $product['product_id'],
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $currentStmt = $this->db->prepare(
                'SELECT status FROM policies WHERE policy_id = :id FOR UPDATE'
            );
            $currentStmt->execute(['id' => $id]);
            $currentStatus = $currentStmt->fetchColumn();
            if ($currentStatus === false || !in_array($currentStatus, ['pending', 'payment_pending'], true)) {
                $this->db->rollBack();
                return false;
            }
            $historyStmt = $this->db->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM payments WHERE policy_id = :payment_policy_id) +
                    (SELECT COUNT(*) FROM payment_plans WHERE policy_id = :plan_policy_id)'
            );
            $historyStmt->execute([
                'payment_policy_id' => $id,
                'plan_policy_id' => $id,
            ]);
            if ((int) $historyStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return false;
            }
            $productStmt = $this->db->prepare(
                "SELECT product_id, product_name, base_premium, coverage_limit, duration_months
                 FROM insurance_products WHERE product_id = :product_id AND status = 'active' FOR UPDATE"
            );
            $productStmt->execute(['product_id' => $data['product_id']]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new InvalidArgumentException('Choose an active insurance product.');
            }
            $stmt = $this->db->prepare(
                "UPDATE policies SET client_id = :client_id, product_id = :product_id,
                 policy_type = :policy_type, coverage_amount = :coverage_amount,
                 premium = :premium, duration_months = :duration_months
                 WHERE policy_id = :id AND status = :status"
            );
            $stmt->execute([
                'client_id' => $data['client_id'], 'product_id' => $product['product_id'],
                'policy_type' => $product['product_name'],
                'coverage_amount' => $product['coverage_limit'],
                'premium' => $product['base_premium'],
                'duration_months' => $product['duration_months'],
                'id' => $id,
                'status' => $currentStatus,
            ]);
            $notify = $this->db->prepare(
                'SELECT c.user_id FROM policies p
                 INNER JOIN clients c ON c.client_id = p.client_id WHERE p.policy_id = :id'
            );
            $notify->execute(['id' => $id]);
            $userId = $notify->fetchColumn();
            if ($userId !== false) {
                Notification::createForUser(
                    $this->db,
                    (int) $userId,
                    'policy_status',
                    'Policy request updated',
                    $product['product_name'] . ' policy ' . $id
                        . ' now uses the current catalogue premium and coverage. Coverage still requires a verified first installment.',
                    'index.php?page=policies'
                );
            }
            AuditLog::record($this->db, 'policy.updated', 'policy', $id, [
                'client_id' => (int) $data['client_id'],
                'product_id' => (int) $product['product_id'],
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        return $this->deletePolicy($id, null);
    }

    public function deleteForClient(int $id, int $userId): bool
    {
        return $this->deletePolicy($id, $userId);
    }

    private function deletePolicy(int $id, ?int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            if ($userId === null) {
                $lock = $this->db->prepare(
                    'SELECT policy_id, status, approved_by FROM policies WHERE policy_id = :id FOR UPDATE'
                );
                $lock->execute(['id' => $id]);
            } else {
                $lock = $this->db->prepare(
                    'SELECT p.policy_id, p.status, p.approved_by
                     FROM policies p
                     INNER JOIN clients c ON c.client_id = p.client_id
                     WHERE p.policy_id = :id AND c.user_id = :user_id
                     FOR UPDATE'
                );
                $lock->execute(['id' => $id, 'user_id' => $userId]);
            }
            $policy = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$policy) {
                $this->db->rollBack();
                return false;
            }
            if ($userId !== null
                && (!in_array($policy['status'], ['pending', 'payment_pending'], true)
                    || $policy['approved_by'] !== null)) {
                throw new DomainException(
                    'Only an unapproved policy purchase can be removed.'
                );
            }

            $related = $this->db->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM claims WHERE policy_id = :claim_policy_id) +
                    (SELECT COUNT(*) FROM payments WHERE policy_id = :payment_policy_id) +
                    (SELECT COUNT(*) FROM payment_plans WHERE policy_id = :plan_policy_id) +
                    (SELECT COUNT(*) FROM policy_renewals WHERE policy_id = :renewal_policy_id)'
            );
            $related->execute([
                'claim_policy_id' => $id,
                'payment_policy_id' => $id,
                'plan_policy_id' => $id,
                'renewal_policy_id' => $id,
            ]);
            if ((int) $related->fetchColumn() > 0) {
                throw new DomainException(
                    'This policy has claims, payments, or renewal history and cannot be deleted; preserve it for historical records.'
                );
            }
            AuditLog::record($this->db, 'policy.deleted', 'policy', $id);
            $stmt = $this->db->prepare('DELETE FROM policies WHERE policy_id = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('The policy could not be deleted.');
            }
            $this->db->commit();
            return $stmt->rowCount() === 1;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function search(string $keyword): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.full_name,
                    (p.status IN ('pending', 'payment_pending')
                     AND NOT EXISTS (SELECT 1 FROM payments pay WHERE pay.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM payment_plans pp WHERE pp.policy_id = p.policy_id)) AS can_edit
             FROM policies p
             INNER JOIN clients c ON c.client_id = p.client_id
             WHERE p.policy_number LIKE :keyword
                OR p.policy_type LIKE :keyword
                OR p.status LIKE :keyword
                OR c.full_name LIKE :keyword
             ORDER BY p.policy_id ASC"
        );
        $stmt->execute(['keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getClients(): array
    {
        return $this->db->query(
            "SELECT c.client_id, c.full_name FROM clients c
             INNER JOIN users u ON u.user_id = c.user_id
             WHERE u.role = 'client' ORDER BY c.full_name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clientExists(int $clientId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM clients c INNER JOIN users u ON u.user_id = c.user_id
             WHERE c.client_id = :client_id AND u.role = 'client'"
        );
        $stmt->execute(['client_id' => $clientId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*,
                    (p.status IN ('pending', 'payment_pending') AND p.approved_by IS NULL
                     AND NOT EXISTS (SELECT 1 FROM payments pay WHERE pay.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM payment_plans pp WHERE pp.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM claims cl WHERE cl.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM policy_renewals r WHERE r.policy_id = p.policy_id)) AS can_delete,
                    (p.status = 'active' AND p.end_date >= CURRENT_DATE()
                     AND p.end_date <= DATE_ADD(CURRENT_DATE(), INTERVAL 60 DAY)
                     AND EXISTS (
                         SELECT 1 FROM insurance_products ip
                         WHERE ip.product_id = p.product_id AND ip.status = 'active'
                     )
                     AND NOT EXISTS (
                         SELECT 1 FROM policy_renewals r
                         WHERE r.policy_id = p.policy_id
                           AND (r.status IN ('pending', 'payment_pending')
                                OR (r.status = 'active' AND r.applied_at IS NULL))
                     )) AS can_request_renewal
             FROM policies p INNER JOIN clients c ON c.client_id = p.client_id
             WHERE c.user_id = :user_id ORDER BY p.policy_id ASC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function purchase(int $userId, int $productId): int|false
    {
        $this->db->beginTransaction();
        try {
            $productStmt = $this->db->prepare(
                "SELECT product_id, product_name, base_premium, coverage_limit, duration_months
                 FROM insurance_products WHERE product_id = :product_id AND status = 'active' FOR UPDATE"
            );
            $productStmt->execute(['product_id' => $productId]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                $this->db->rollBack();
                return false;
            }
            $clientStmt = $this->db->prepare('SELECT client_id FROM clients WHERE user_id = :user_id LIMIT 1');
            $clientStmt->execute(['user_id' => $userId]);
            $client = $clientStmt->fetch(PDO::FETCH_ASSOC);
            if (!$client) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "INSERT INTO policies
                    (client_id, product_id, policy_number, policy_type, premium, coverage_amount,
                     duration_months, start_date, end_date, status)
                 VALUES (:client_id, :product_id, :temporary_number, :policy_type, :premium, :coverage_amount,
                         :duration_months, NULL, NULL, 'payment_pending')"
            );
            $stmt->execute([
                'client_id' => (int) $client['client_id'], 'product_id' => (int) $product['product_id'],
                'temporary_number' => 'TMP-' . bin2hex(random_bytes(12)),
                'policy_type' => $product['product_name'],
                'premium' => $product['base_premium'],
                'coverage_amount' => $product['coverage_limit'],
                'duration_months' => $product['duration_months'],
            ]);
            $policyId = (int) $this->db->lastInsertId();
            $this->setPolicyNumber(
                $policyId,
                (string) $this->db->query('SELECT CURRENT_DATE()')->fetchColumn()
            );
            AuditLog::record($this->db, 'policy.purchase_started', 'policy', $policyId, [
                'product_id' => (int) $product['product_id'],
            ]);
            $this->db->commit();
            return $policyId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function reviewPurchase(int $policyId, int $reviewerId, string $decision): bool
    {
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT p.policy_type, p.product_id, p.duration_months, c.user_id FROM policies p
                 INNER JOIN clients c ON c.client_id = p.client_id
                 WHERE p.policy_id = :policy_id AND p.status = :pending FOR UPDATE'
            );
            $stmt->execute(['policy_id' => $policyId, 'pending' => 'pending']);
            $request = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->db->rollBack();
                return false;
            }
            if ($decision === 'approve' && empty($request['product_id'])) {
                $this->db->rollBack();
                return false;
            }
            $status = $decision === 'approve' ? 'payment_pending' : 'cancelled';
            $update = $this->db->prepare(
                'UPDATE policies SET status = :status, approved_by = :reviewer_id, approved_at = NOW(),
                 start_date = NULL, end_date = NULL
                 WHERE policy_id = :policy_id AND status = :pending'
            );
            $update->execute([
                'status' => $status,
                'reviewer_id' => $reviewerId,
                'policy_id' => $policyId,
                'pending' => 'pending',
            ]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            Notification::createForUser(
                $this->db, (int) $request['user_id'], 'policy_status',
                $decision === 'approve' ? 'Policy request approved' : 'Policy request declined',
                $decision === 'approve'
                    ? $request['policy_type'] . ' policy ' . $policyId . ' was approved. Coverage begins after the first installment is verified.'
                    : $request['policy_type'] . ' policy ' . $policyId . ' was declined.',
                'index.php?page=policies'
            );
            AuditLog::record($this->db, 'policy.purchase_' . $decision, 'policy', $policyId, [
                'reviewed_by' => $reviewerId,
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getRenewalsForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, p.policy_number, p.policy_type,
                    CASE
                        WHEN r.status = 'payment_pending' THEN 1
                        WHEN r.status = 'active' AND pp.plan_id IS NOT NULL
                             AND COALESCE(paid.installments_paid, 0) < pp.installment_count THEN 1
                        ELSE 0
                    END AS can_pay
             FROM policy_renewals r
             INNER JOIN policies p ON p.policy_id = r.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN payment_plans pp ON pp.renewal_id = r.renewal_id
             LEFT JOIN (
                 SELECT plan_id, COUNT(*) AS installments_paid
                 FROM payments WHERE status = 'paid' GROUP BY plan_id
             ) paid ON paid.plan_id = pp.plan_id
             WHERE c.user_id = :user_id
             ORDER BY r.requested_at DESC, r.renewal_id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRenewalsForAdmin(): array
    {
        return $this->db->query(
            "SELECT r.*, p.policy_number, p.policy_type, c.full_name,
                    CASE
                        WHEN r.status = 'payment_pending' THEN 1
                        WHEN r.status = 'active' AND pp.plan_id IS NOT NULL
                             AND COALESCE(paid.installments_paid, 0) < pp.installment_count THEN 1
                        ELSE 0
                    END AS can_pay
             FROM policy_renewals r
             INNER JOIN policies p ON p.policy_id = r.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN payment_plans pp ON pp.renewal_id = r.renewal_id
             LEFT JOIN (
                 SELECT plan_id, COUNT(*) AS installments_paid
                 FROM payments WHERE status = 'paid' GROUP BY plan_id
             ) paid ON paid.plan_id = pp.plan_id
             ORDER BY r.requested_at DESC, r.renewal_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function requestRenewal(int $userId, int $policyId): bool
    {
        $this->db->beginTransaction();
        try {
            $policyStmt = $this->db->prepare(
                "SELECT p.policy_id, p.policy_type, p.start_date, p.end_date,
                        c.full_name, ip.product_id, ip.product_name, ip.base_premium,
                        ip.coverage_limit, ip.duration_months
                 FROM policies p
                 INNER JOIN clients c ON c.client_id = p.client_id
                 INNER JOIN insurance_products ip ON ip.product_id = p.product_id
                 WHERE p.policy_id = :policy_id AND c.user_id = :user_id
                   AND p.status = 'active'
                   AND ip.status = 'active'
                   AND p.end_date BETWEEN CURRENT_DATE() AND DATE_ADD(CURRENT_DATE(), INTERVAL 60 DAY)
                 FOR UPDATE"
            );
            $policyStmt->execute(['policy_id' => $policyId, 'user_id' => $userId]);
            $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$policy) {
                $this->db->rollBack();
                return false;
            }

            $existingStmt = $this->db->prepare(
                "SELECT renewal_id FROM policy_renewals
                 WHERE policy_id = :policy_id
                   AND (status IN ('pending', 'payment_pending')
                        OR (status = 'active' AND applied_at IS NULL))
                 LIMIT 1 FOR UPDATE"
            );
            $existingStmt->execute(['policy_id' => $policyId]);
            if ($existingStmt->fetchColumn() !== false) {
                $this->db->rollBack();
                return false;
            }

            $insert = $this->db->prepare(
                "INSERT INTO policy_renewals
                    (policy_id, requested_by, product_id, product_name, renewal_premium,
                     coverage_amount, duration_months, previous_start_date, previous_end_date, status)
                 VALUES
                    (:policy_id, :requested_by, :product_id, :product_name, :renewal_premium,
                     :coverage_amount, :duration_months, :previous_start_date, :previous_end_date, 'pending')"
            );
            $insert->execute([
                'policy_id' => $policyId,
                'requested_by' => $userId,
                'product_id' => $policy['product_id'],
                'product_name' => $policy['product_name'],
                'renewal_premium' => $policy['base_premium'],
                'coverage_amount' => $policy['coverage_limit'],
                'duration_months' => $policy['duration_months'],
                'previous_start_date' => $policy['start_date'],
                'previous_end_date' => $policy['end_date'],
            ]);
            $renewalId = (int) $this->db->lastInsertId();
            Notification::createForAdmins(
                $this->db,
                'policy_renewal',
                'Policy renewal request',
                $policy['full_name'] . ' requested renewal for ' . $policy['policy_type'] . ' (' . $policyId . ').',
                'index.php?page=renewals'
            );
            AuditLog::record($this->db, 'policy.renewal_requested', 'renewal', $renewalId, [
                'policy_id' => $policyId,
                'product_id' => (int) $policy['product_id'],
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function reviewRenewal(int $renewalId, int $reviewerId, string $decision, string $reason = ''): bool
    {
        if (!in_array($decision, ['approve', 'reject'], true)
            || ($decision === 'reject' && trim($reason) === '')) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT r.status, r.product_name, r.renewal_premium, p.policy_id, c.user_id
                 FROM policy_renewals r
                 INNER JOIN policies p ON p.policy_id = r.policy_id
                 INNER JOIN clients c ON c.client_id = p.client_id
                 WHERE r.renewal_id = :renewal_id AND r.status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute(['renewal_id' => $renewalId]);
            $renewal = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$renewal) {
                $this->db->rollBack();
                return false;
            }

            $status = $decision === 'approve' ? 'payment_pending' : 'rejected';
            $update = $this->db->prepare(
                'UPDATE policy_renewals
                 SET status = :status, reviewed_by = :reviewed_by, reviewed_at = NOW(),
                     rejection_reason = :rejection_reason
                 WHERE renewal_id = :renewal_id AND status = :pending'
            );
            $update->execute([
                'status' => $status,
                'reviewed_by' => $reviewerId,
                'rejection_reason' => $decision === 'reject' ? trim($reason) : null,
                'renewal_id' => $renewalId,
                'pending' => 'pending',
            ]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            $message = $decision === 'approve'
                ? $renewal['product_name'] . ' renewal was approved at RWF '
                    . number_format((float) $renewal['renewal_premium'], 2)
                    . '. Submit the first installment to activate the renewed term.'
                : $renewal['product_name'] . ' renewal was rejected: ' . trim($reason);
            Notification::createForUser(
                $this->db,
                (int) $renewal['user_id'],
                'policy_renewal',
                $decision === 'approve' ? 'Policy renewal approved' : 'Policy renewal rejected',
                $message,
                'index.php?page=policies'
            );
            AuditLog::record($this->db, 'policy.renewal_' . $decision, 'renewal', $renewalId, [
                'reviewed_by' => $reviewerId,
            ]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function runMaintenance(): array
    {
        $this->db->beginTransaction();
        try {
            $readyStmt = $this->db->prepare(
                "SELECT r.renewal_id, r.policy_id, r.requested_by, r.product_name,
                        r.renewal_premium, r.coverage_amount, r.duration_months,
                        r.new_start_date, r.new_end_date
                 FROM policy_renewals r
                 WHERE r.status = 'active' AND r.applied_at IS NULL
                   AND r.new_start_date <= CURRENT_DATE()
                 ORDER BY r.new_start_date, r.renewal_id
                 FOR UPDATE"
            );
            $readyStmt->execute();
            $applied = 0;
            foreach ($readyStmt->fetchAll(PDO::FETCH_ASSOC) as $renewal) {
                $updatePolicy = $this->db->prepare(
                    "UPDATE policies
                     SET policy_type = :product_name, premium = :premium,
                         coverage_amount = :coverage_amount, duration_months = :duration_months,
                         start_date = :start_date, end_date = :end_date,
                         status = 'active', current_renewal_id = :renewal_id
                     WHERE policy_id = :policy_id"
                );
                $updatePolicy->execute([
                    'product_name' => $renewal['product_name'],
                    'premium' => $renewal['renewal_premium'],
                    'coverage_amount' => $renewal['coverage_amount'],
                    'duration_months' => $renewal['duration_months'],
                    'start_date' => $renewal['new_start_date'],
                    'end_date' => $renewal['new_end_date'],
                    'renewal_id' => $renewal['renewal_id'],
                    'policy_id' => $renewal['policy_id'],
                ]);
                $markApplied = $this->db->prepare(
                    'UPDATE policy_renewals SET applied_at = NOW()
                     WHERE renewal_id = :renewal_id AND applied_at IS NULL'
                );
                $markApplied->execute(['renewal_id' => $renewal['renewal_id']]);
                if ($markApplied->rowCount() === 1) {
                    $applied++;
                    AuditLog::record($this->db, 'policy.renewal_applied', 'policy', (int) $renewal['policy_id'], [
                        'renewal_id' => (int) $renewal['renewal_id'],
                    ]);
                    Notification::createForUser(
                        $this->db,
                        (int) $renewal['requested_by'],
                        'policy_renewal',
                        'Renewed policy coverage is now effective',
                        $renewal['product_name'] . ' coverage is effective from '
                            . $renewal['new_start_date'] . ' through ' . $renewal['new_end_date'] . '.',
                        'index.php?page=policies'
                    );
                }
            }

            $expiredStmt = $this->db->query(
                "SELECT policy_id FROM policies
                 WHERE status = 'active' AND end_date < CURRENT_DATE()
                 FOR UPDATE"
            );
            $expiredPolicies = $expiredStmt->fetchAll(PDO::FETCH_COLUMN);
            $expire = $this->db->prepare(
                "UPDATE policies SET status = 'expired'
                 WHERE policy_id = :policy_id AND status = 'active'"
            );
            foreach ($expiredPolicies as $expiredPolicyId) {
                $expire->execute(['policy_id' => (int) $expiredPolicyId]);
                if ($expire->rowCount() === 1) {
                    AuditLog::record($this->db, 'policy.expired', 'policy', (int) $expiredPolicyId);
                }
            }
            $expired = count($expiredPolicies);

            $noticeStmt = $this->db->prepare(
                "SELECT p.policy_id, p.policy_type, p.end_date, c.user_id,
                        DATEDIFF(p.end_date, CURRENT_DATE()) AS days_before
                 FROM policies p
                 INNER JOIN clients c ON c.client_id = p.client_id
                 WHERE p.status = 'active'
                   AND DATEDIFF(p.end_date, CURRENT_DATE()) IN (7, 30)"
            );
            $noticeStmt->execute();
            $notices = 0;
            $insertNotice = $this->db->prepare(
                'INSERT IGNORE INTO policy_expiration_notices (policy_id, expiration_date, days_before)
                 VALUES (:policy_id, :expiration_date, :days_before)'
            );
            foreach ($noticeStmt->fetchAll(PDO::FETCH_ASSOC) as $notice) {
                $insertNotice->execute([
                    'policy_id' => $notice['policy_id'],
                    'expiration_date' => $notice['end_date'],
                    'days_before' => $notice['days_before'],
                ]);
                if ($insertNotice->rowCount() === 1) {
                    $notices++;
                    Notification::createForUser(
                        $this->db,
                        (int) $notice['user_id'],
                        'policy_expiration',
                        'Policy expiration reminder',
                        $notice['policy_type'] . ' policy ' . $notice['policy_id']
                            . ' expires in ' . $notice['days_before'] . ' days on ' . $notice['end_date'] . '.',
                        'index.php?page=policies'
                    );
                }
            }

            $this->db->commit();
            return ['renewals_applied' => $applied, 'policies_expired' => $expired, 'notices_sent' => $notices];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function setPolicyNumber(int $policyId, string $startDate): void
    {
        $number = sprintf('POL-%s-%06d', substr($startDate, 0, 4), $policyId);
        $stmt = $this->db->prepare('UPDATE policies SET policy_number = :policy_number WHERE policy_id = :policy_id');
        $stmt->execute(['policy_number' => $number, 'policy_id' => $policyId]);
    }
}
