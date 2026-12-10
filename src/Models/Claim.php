<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AuditLog.php';

class Claim
{
    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll(): array
    {
        $sql =         'SELECT cl.*, p.policy_type, c.full_name,
                       COALESCE(settlement_totals.settled_amount, 0) AS settled_amount,
                       GREATEST(COALESCE(cl.approved_amount, 0)
                           - COALESCE(settlement_totals.settled_amount, 0), 0) AS remaining_settlement,
                       CASE
                           WHEN cl.approved_amount IS NULL THEN \'not_approved\'
                           WHEN COALESCE(settlement_totals.settled_amount, 0) >= cl.approved_amount THEN \'settled\'
                           WHEN COALESCE(settlement_totals.settled_amount, 0) > 0 THEN \'partially_settled\'
                           ELSE \'unpaid\'
                       END AS settlement_status,
                       reviewer.username AS reviewer_name
                FROM claims cl
                INNER JOIN policies p ON cl.policy_id = p.policy_id
                INNER JOIN clients c ON p.client_id = c.client_id
            LEFT JOIN (
                       SELECT claim_id, SUM(amount) AS settled_amount
                       FROM claim_settlements GROUP BY claim_id
            ) settlement_totals ON settlement_totals.claim_id = cl.claim_id
                LEFT JOIN users reviewer ON reviewer.user_id = cl.approved_by
                ORDER BY cl.claim_id DESC';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT cl.*, p.policy_type, p.start_date, p.end_date, p.coverage_amount,
                    p.status AS policy_status, c.full_name,
                    COALESCE(settlement_totals.settled_amount, 0) AS settled_amount,
                    GREATEST(COALESCE(cl.approved_amount, 0)
                        - COALESCE(settlement_totals.settled_amount, 0), 0) AS remaining_settlement,
                    CASE
                        WHEN cl.approved_amount IS NULL THEN \'not_approved\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) >= cl.approved_amount THEN \'settled\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) > 0 THEN \'partially_settled\'
                        ELSE \'unpaid\'
                    END AS settlement_status,
                    reviewer.username AS reviewer_name
             FROM claims cl
             INNER JOIN policies p ON cl.policy_id = p.policy_id
             INNER JOIN clients c ON p.client_id = c.client_id
             LEFT JOIN (
                 SELECT claim_id, SUM(amount) AS settled_amount
                 FROM claim_settlements GROUP BY claim_id
             ) settlement_totals ON settlement_totals.claim_id = cl.claim_id
             LEFT JOIN users reviewer ON reviewer.user_id = cl.approved_by
             WHERE cl.claim_id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByIdForUser(int $id, int $userId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT cl.*, p.policy_type, p.start_date, p.end_date, p.coverage_amount,
                    p.status AS policy_status, c.full_name,
                    COALESCE(settlement_totals.settled_amount, 0) AS settled_amount,
                    GREATEST(COALESCE(cl.approved_amount, 0)
                        - COALESCE(settlement_totals.settled_amount, 0), 0) AS remaining_settlement,
                    CASE
                        WHEN cl.approved_amount IS NULL THEN \'not_approved\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) >= cl.approved_amount THEN \'settled\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) > 0 THEN \'partially_settled\'
                        ELSE \'unpaid\'
                    END AS settlement_status,
                    reviewer.username AS reviewer_name
             FROM claims cl
             INNER JOIN policies p ON cl.policy_id = p.policy_id
             INNER JOIN clients c ON p.client_id = c.client_id
             LEFT JOIN (
                 SELECT claim_id, SUM(amount) AS settled_amount
                 FROM claim_settlements GROUP BY claim_id
             ) settlement_totals ON settlement_totals.claim_id = cl.claim_id
             LEFT JOIN users reviewer ON reviewer.user_id = cl.approved_by
             WHERE cl.claim_id = :id AND c.user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create(
        array $data,
        array $documents = [],
        ?int $uploadedBy = null,
        ?int $ownerUserId = null
    ): int
    {
        if (!$this->isValidDate((string) $data['claim_date'])
            || $data['claim_date'] > $this->databaseToday()
            || !is_numeric($data['amount'])
            || (float) $data['amount'] <= 0) {
            throw new InvalidArgumentException('Enter a valid incident date and positive claim amount.');
        }
        $this->db->beginTransaction();

        try {
            $policySql = 'SELECT p.policy_id, p.coverage_amount, c.full_name
                          FROM policies p
                          INNER JOIN clients c ON c.client_id = p.client_id
                          WHERE p.policy_id = :policy_id
                            AND p.status IN (:active, :expired)
                            AND p.start_date <= :coverage_start
                            AND p.end_date >= :coverage_end';
            $policyParams = [
                'policy_id' => $data['policy_id'],
                'active' => 'active',
                'expired' => 'expired',
                'coverage_start' => $data['claim_date'],
                'coverage_end' => $data['claim_date']
            ];
            if ($ownerUserId !== null) {
                $policySql .= ' AND c.user_id = :user_id';
                $policyParams['user_id'] = $ownerUserId;
            }
            $policySql .= ' FOR UPDATE';

            $policyStmt = $this->db->prepare($policySql);
            $policyStmt->execute($policyParams);
            $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$policy) {
                throw new InvalidArgumentException(
                    'The selected policy does not cover this incident date or is not linked to your account.'
                );
            }
            if ((float) $data['amount'] <= 0
                || (float) $data['amount'] > (float) $policy['coverage_amount']) {
                throw new InvalidArgumentException(
                    'The claimed amount must be greater than zero and no more than the policy coverage limit.'
                );
            }

            $stmt = $this->db->prepare(
                'INSERT INTO claims (policy_id, claim_date, amount, description, status)
                 VALUES (:policy_id, :claim_date, :amount, :description, :status)'
            );
            $stmt->execute([
                'policy_id' => $data['policy_id'],
                'claim_date' => $data['claim_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
                'status' => 'pending'
            ]);

            $claimId = (int) $this->db->lastInsertId();
            AuditLog::record($this->db, 'claim.submitted', 'claim', $claimId, [
                'policy_id' => (int) $data['policy_id'],
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'document_count' => count($documents),
            ]);
            $documentStmt = $this->db->prepare(
                'INSERT INTO claim_documents
                    (claim_id, uploaded_by, original_name, stored_name, mime_type, file_size)
                 VALUES
                    (:claim_id, :uploaded_by, :original_name, :stored_name, :mime_type, :file_size)'
            );

            foreach ($documents as $document) {
                $documentStmt->execute([
                    'claim_id' => $claimId,
                    'uploaded_by' => $uploadedBy,
                    'original_name' => $document['original_name'],
                    'stored_name' => $document['stored_name'],
                    'mime_type' => $document['mime_type'],
                    'file_size' => $document['file_size']
                ]);
            }

            if ($ownerUserId !== null) {
                Notification::createForAdmins(
                    $this->db,
                    'claim_submitted',
                    'New claim submitted',
                    $policy['full_name'] . ' submitted claim #' . $claimId . '.',
                    'index.php?page=view-claim&id=' . $claimId
                );
            }

            $this->db->commit();
            return $claimId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        if (!$this->isValidDate((string) $data['claim_date'])
            || $data['claim_date'] > $this->databaseToday()
            || !is_numeric($data['amount'])
            || (float) $data['amount'] <= 0) {
            throw new InvalidArgumentException('Enter a valid incident date and positive claim amount.');
        }
        $this->db->beginTransaction();
        try {
            $claimStmt = $this->db->prepare(
                'SELECT claim_id FROM claims
                 WHERE claim_id = :id AND status = :pending FOR UPDATE'
            );
            $claimStmt->execute(['id' => $id, 'pending' => 'pending']);
            if ($claimStmt->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

            $policyStmt = $this->db->prepare(
                'SELECT policy_id, coverage_amount FROM policies
                 WHERE policy_id = :policy_id AND status IN (:active, :expired)
                   AND start_date <= :claim_date AND end_date >= :claim_date
                 FOR UPDATE'
            );
            $policyStmt->execute([
                'policy_id' => $data['policy_id'],
                'active' => 'active',
                'expired' => 'expired',
                'claim_date' => $data['claim_date'],
            ]);
            $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$policy) {
                throw new InvalidArgumentException(
                    'The selected policy does not cover this incident date.'
                );
            }
            if ((float) $data['amount'] <= 0
                || (float) $data['amount'] > (float) $policy['coverage_amount']) {
                throw new InvalidArgumentException(
                    'The claimed amount must be greater than zero and no more than the policy coverage limit.'
                );
            }

            $stmt = $this->db->prepare(
                'UPDATE claims SET policy_id = :policy_id,
                 claim_date = :claim_date, amount = :amount, description = :description
                 WHERE claim_id = :id AND status = :pending'
            );
            $stmt->execute([
                'policy_id' => $data['policy_id'],
                'claim_date' => $data['claim_date'],
                'amount' => $data['amount'],
                'description' => $data['description'],
                'pending' => 'pending',
                'id' => $id
            ]);
            if ($stmt->rowCount() > 0) {
                AuditLog::record($this->db, 'claim.updated', 'claim', $id, [
                    'policy_id' => (int) $data['policy_id'],
                    'amount' => number_format((float) $data['amount'], 2, '.', ''),
                ]);
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function process(
        int $id,
        string $status,
        int $approvedBy,
        string $rejectionReason = '',
        ?float $approvedAmount = null
    ): bool
    {
        if (!in_array($status, ['under_review', 'approved', 'rejected'], true)) {
            return false;
        }
        if ($status === 'rejected' && trim($rejectionReason) === '') {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $claimStmt = $this->db->prepare(
                'SELECT cl.claim_id, cl.amount, p.coverage_amount, p.policy_type, c.user_id
                 FROM claims cl
                 INNER JOIN policies p ON p.policy_id = cl.policy_id
                 INNER JOIN clients c ON c.client_id = p.client_id
                 WHERE cl.claim_id = :id
                 FOR UPDATE'
            );
            $claimStmt->execute(['id' => $id]);
            $claim = $claimStmt->fetch(PDO::FETCH_ASSOC);
            if (!$claim) {
                $this->db->rollBack();
                return false;
            }
            if ($status === 'approved'
                && ($approvedAmount === null || $approvedAmount <= 0
                    || $approvedAmount > (float) $claim['amount']
                    || $approvedAmount > (float) $claim['coverage_amount'])) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'UPDATE claims cl
                 INNER JOIN policies p ON p.policy_id = cl.policy_id
                 SET cl.status = :status,
                     cl.approved_by = :approved_by,
                     cl.rejection_reason = :rejection_reason,
                     cl.approved_amount = :approved_amount,
                     cl.decision_at = :decision_at
                 WHERE cl.claim_id = :id
                   AND cl.status IN (:pending, :under_review)
                   AND p.status IN (:active, :expired)
                   AND p.start_date <= cl.claim_date
                   AND p.end_date >= cl.claim_date
                   AND cl.amount <= p.coverage_amount'
            );
            $stmt->execute([
                'status' => $status,
                'approved_by' => $status === 'under_review' ? null : $approvedBy,
                'rejection_reason' => $status === 'rejected' ? trim($rejectionReason) : null,
                'approved_amount' => $status === 'approved' ? number_format((float) $approvedAmount, 2, '.', '') : null,
                'decision_at' => in_array($status, ['approved', 'rejected'], true) ? date('Y-m-d H:i:s') : null,
                'pending' => 'pending',
                'under_review' => 'under_review',
                'active' => 'active',
                'expired' => 'expired',
                'id' => $id
            ]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            if ($claim['user_id'] !== null) {
                $statusLabel = ucfirst(str_replace('_', ' ', $status));
                Notification::createForUser(
                    $this->db,
                    (int) $claim['user_id'],
                    'claim_status',
                    'Claim status updated',
                    'Your ' . $claim['policy_type'] . ' claim #' . $id
                        . ' is now ' . $statusLabel . '.',
                    'index.php?page=view-claim&id=' . $id
                );
            }

            AuditLog::record($this->db, 'claim.' . $status, 'claim', $id, [
                'approved_amount' => $status === 'approved'
                    ? number_format((float) $approvedAmount, 2, '.', '')
                    : null,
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
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'DELETE FROM claims WHERE claim_id = :id AND status = :pending'
            );
            $stmt->execute(['id' => $id, 'pending' => 'pending']);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            AuditLog::record($this->db, 'claim.deleted', 'claim', $id);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function recordSettlement(
        int $claimId,
        int $recordedBy,
        float $amount,
        string $paymentDate,
        string $method,
        string $reference
    ): int {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $paymentDate);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$date || ($dateErrors !== false
                && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $paymentDate
            || $paymentDate > $this->databaseToday()) {
            throw new InvalidArgumentException('Choose a valid settlement date that is not in the future.');
        }
        if (!in_array($method, ['Cash', 'Mobile Money', 'Bank Transfer', 'Card'], true)) {
            throw new InvalidArgumentException('Choose a valid settlement method.');
        }
        if ($amount <= 0 || !is_finite($amount) || strlen($reference) > 100) {
            throw new InvalidArgumentException('Enter a valid settlement amount and reference.');
        }

        $this->db->beginTransaction();
        try {
            $claimStmt = $this->db->prepare(
                'SELECT cl.approved_amount, c.user_id
                 FROM claims cl
                 INNER JOIN policies p ON p.policy_id = cl.policy_id
                 INNER JOIN clients c ON c.client_id = p.client_id
                 WHERE cl.claim_id = :claim_id AND cl.status = :approved
                 FOR UPDATE'
            );
            $claimStmt->execute(['claim_id' => $claimId, 'approved' => 'approved']);
            $claim = $claimStmt->fetch(PDO::FETCH_ASSOC);
            if (!$claim || $claim['approved_amount'] === null) {
                throw new InvalidArgumentException('Only approved claims can be settled.');
            }

            $paidStmt = $this->db->prepare(
                'SELECT COALESCE(SUM(amount), 0) FROM claim_settlements
                 WHERE claim_id = :claim_id'
            );
            $paidStmt->execute(['claim_id' => $claimId]);
            $remainingCents = (int) round(
                ((float) $claim['approved_amount'] - (float) $paidStmt->fetchColumn()) * 100
            );
            $amountCents = (int) round($amount * 100);
            if ($amountCents <= 0 || $amountCents > $remainingCents) {
                throw new InvalidArgumentException(
                    'Settlement amount exceeds the remaining approved claim balance.'
                );
            }

            $insert = $this->db->prepare(
                'INSERT INTO claim_settlements
                    (claim_id, amount, payment_date, method, reference, recorded_by)
                 VALUES (:claim_id, :amount, :payment_date, :method, :reference, :recorded_by)'
            );
            $insert->execute([
                'claim_id' => $claimId,
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'payment_date' => $paymentDate,
                'method' => $method,
                'reference' => $reference !== '' ? $reference : null,
                'recorded_by' => $recordedBy,
            ]);
            $settlementId = (int) $this->db->lastInsertId();
            $complete = $amountCents === $remainingCents;
            if ($complete) {
                $close = $this->db->prepare(
                    'UPDATE claims SET closed_at = COALESCE(closed_at, CURRENT_TIMESTAMP)
                     WHERE claim_id = :claim_id'
                );
                $close->execute(['claim_id' => $claimId]);
            }
            AuditLog::record($this->db, 'claim.settlement_recorded', 'claim', $claimId, [
                'settlement_id' => $settlementId,
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'fully_settled' => $complete,
            ]);
            Notification::createForUser(
                $this->db,
                (int) $claim['user_id'],
                'claim_settlement',
                $complete ? 'Claim fully settled' : 'Partial claim settlement recorded',
                'A settlement of RWF ' . number_format($amountCents / 100, 2)
                    . ' was recorded for claim #' . $claimId . '.',
                'index.php?page=view-claim&id=' . $claimId
            );
            $this->db->commit();
            return $settlementId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getSettlementsForClaim(int $claimId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cs.*, u.username AS recorded_by_name
             FROM claim_settlements cs
             INNER JOIN users u ON u.user_id = cs.recorded_by
             WHERE cs.claim_id = :claim_id
             ORDER BY cs.payment_date ASC, cs.settlement_id ASC'
        );
        $stmt->execute(['claim_id' => $claimId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function search(string $keyword): array
    {
        $stmt = $this->db->prepare(
            'SELECT cl.*, p.policy_type, c.full_name
             FROM claims cl
             INNER JOIN policies p ON cl.policy_id = p.policy_id
             INNER JOIN clients c ON p.client_id = c.client_id
             INNER JOIN users u ON u.user_id = c.user_id
             WHERE CAST(cl.claim_id AS CHAR) LIKE :keyword
                OR CAST(cl.policy_id AS CHAR) LIKE :keyword
                OR p.policy_type LIKE :keyword
                OR cl.status LIKE :keyword
                OR c.full_name LIKE :keyword
                OR u.email LIKE :keyword'
        );
        $stmt->execute(['keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchIds(string $keyword): array
    {
        $claims = $keyword === '' ? $this->getAll() : $this->search($keyword);

        return array_map(
            static fn(array $claim): int => (int) $claim['claim_id'],
            $claims
        );
    }

    public function getEligiblePolicies(?int $userId = null): array
    {
        $sql = 'SELECT p.*, c.full_name
                FROM policies p
                INNER JOIN clients c ON p.client_id = c.client_id
                WHERE p.status IN (:active, :expired)';
        $params = ['active' => 'active', 'expired' => 'expired'];

        if ($userId !== null) {
            $sql .= ' AND c.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql .= ' ORDER BY p.policy_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPolicyCoveringIncident(
        int $policyId,
        string $claimDate,
        ?int $userId = null
    ): array|false {
        $sql = 'SELECT p.policy_id, p.coverage_amount
                FROM policies p
                INNER JOIN clients c ON c.client_id = p.client_id
                WHERE p.policy_id = :policy_id
                  AND p.status IN (:active, :expired)
                  AND p.start_date <= :coverage_start
                  AND p.end_date >= :coverage_end
                  AND :claim_date <= CURRENT_DATE()';
        $params = [
            'policy_id' => $policyId,
            'active' => 'active',
            'expired' => 'expired',
            'coverage_start' => $claimDate,
            'coverage_end' => $claimDate,
            'claim_date' => $claimDate,
        ];

        if ($userId !== null) {
            $sql .= ' AND c.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDocumentsForClaim(int $claimId): array
    {
        $stmt = $this->db->prepare(
            'SELECT document_id, claim_id, original_name, stored_name, mime_type, file_size, uploaded_at
             FROM claim_documents
             WHERE claim_id = :claim_id
             ORDER BY document_id ASC'
        );
        $stmt->execute(['claim_id' => $claimId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDocumentForUser(int $documentId, ?int $userId = null): array|false
    {
        $sql = 'SELECT cd.*
                FROM claim_documents cd
                INNER JOIN claims cl ON cl.claim_id = cd.claim_id
                INNER JOIN policies p ON p.policy_id = cl.policy_id
                INNER JOIN clients c ON c.client_id = p.client_id
                WHERE cd.document_id = :document_id';
        $params = ['document_id' => $documentId];

        if ($userId !== null) {
            $sql .= ' AND c.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT cl.*, p.policy_type,
                    COALESCE(settlement_totals.settled_amount, 0) AS settled_amount,
                    GREATEST(COALESCE(cl.approved_amount, 0)
                        - COALESCE(settlement_totals.settled_amount, 0), 0) AS remaining_settlement,
                    CASE
                        WHEN cl.approved_amount IS NULL THEN \'not_approved\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) >= cl.approved_amount THEN \'settled\'
                        WHEN COALESCE(settlement_totals.settled_amount, 0) > 0 THEN \'partially_settled\'
                        ELSE \'unpaid\'
                    END AS settlement_status
             FROM claims cl
             INNER JOIN policies p ON p.policy_id = cl.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN (
                 SELECT claim_id, SUM(amount) AS settled_amount
                 FROM claim_settlements GROUP BY claim_id
             ) settlement_totals ON settlement_totals.claim_id = cl.claim_id
             WHERE c.user_id = :user_id
             ORDER BY cl.claim_id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function databaseToday(): string
    {
        return (string) $this->db->query('SELECT CURRENT_DATE()')->fetchColumn();
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }
}
