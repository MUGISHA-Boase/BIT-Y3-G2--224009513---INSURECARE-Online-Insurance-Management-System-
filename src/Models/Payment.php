<?php

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/AuditLog.php';

class Payment
{
    public const METHODS = ['Cash', 'Mobile Money', 'Bank Transfer', 'Card'];
    public const MAX_INSTALLMENTS = 4;

    private PDO $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll(): array
    {
        $sql = "SELECT pay.*,
                       CASE WHEN r.renewal_id IS NULL THEN p.policy_type
                            ELSE CONCAT(r.product_name, ' renewal') END AS policy_type,
                       c.full_name, reviewer.username AS reviewer_name
                FROM payments pay
                INNER JOIN policies p ON p.policy_id = pay.policy_id
                INNER JOIN clients c ON c.client_id = p.client_id
                LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                LEFT JOIN policy_renewals r ON r.renewal_id = pp.renewal_id
                LEFT JOIN users reviewer ON reviewer.user_id = pay.reviewed_by
                ORDER BY pay.payment_date DESC, pay.payment_id DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT pay.*,
                    CASE WHEN r.renewal_id IS NULL THEN p.policy_type
                         ELSE CONCAT(r.product_name, ' renewal') END AS policy_type
             FROM payments pay
             INNER JOIN policies p ON p.policy_id = pay.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
             LEFT JOIN policy_renewals r ON r.renewal_id = pp.renewal_id
             WHERE c.user_id = :user_id
             ORDER BY pay.payment_date DESC, pay.payment_id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getClientPolicies(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.policy_id, p.policy_type, p.premium, p.start_date, p.end_date,
                    COALESCE(SUM(CASE WHEN pay.status = 'paid' THEN pay.amount ELSE 0 END), 0) AS paid_amount
             FROM policies p
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN payment_plans pp ON pp.policy_id = p.policy_id
               AND ((p.current_renewal_id IS NULL AND pp.renewal_id IS NULL)
                    OR pp.renewal_id = p.current_renewal_id)
             LEFT JOIN payments pay ON pay.plan_id = pp.plan_id
               OR (p.current_renewal_id IS NULL AND pay.policy_id = p.policy_id AND pay.plan_id IS NULL)
             WHERE c.user_id = :user_id
               AND (p.status = 'payment_pending'
                    OR (p.status = 'active'
                        AND p.start_date <= CURRENT_DATE()
                        AND p.end_date >= CURRENT_DATE()))
             GROUP BY p.policy_id
             ORDER BY p.policy_id ASC"
        );
        $stmt->execute(['user_id' => $userId]);
        $policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($policies as &$policy) {
            $policy['outstanding_amount'] = max(
                0,
                round((float) $policy['premium'] - (float) $policy['paid_amount'], 2)
            );
        }
        unset($policy);
        return $policies;
    }

    public function getPaymentOverview(?int $userId = null): array
    {
        $sql = "SELECT c.client_id, c.full_name, c.user_id,
                       p.policy_id, p.policy_number, p.policy_type, p.status AS policy_status,
                       p.premium, p.start_date, p.end_date,
                       (p.status = 'payment_pending'
                        OR (p.status = 'active'
                            AND p.start_date <= CURRENT_DATE()
                            AND p.end_date >= CURRENT_DATE())) AS can_submit,
                       pp.plan_id, pp.total_amount AS plan_total,
                       pp.installment_count, pp.start_date AS plan_start_date,
                       pay.payment_id, pay.installment_number,
                       pay.amount AS payment_amount, pay.status AS payment_status,
                       pay.due_date, pay.rejection_reason
                FROM policies p
                INNER JOIN clients c ON c.client_id = p.client_id
                LEFT JOIN payment_plans pp ON pp.policy_id = p.policy_id
                  AND ((p.current_renewal_id IS NULL AND pp.renewal_id IS NULL)
                       OR pp.renewal_id = p.current_renewal_id)
                LEFT JOIN payments pay ON pay.plan_id = pp.plan_id
                  OR (p.current_renewal_id IS NULL
                      AND pay.policy_id = p.policy_id AND pay.plan_id IS NULL)";
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE c.user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $sql .= ' ORDER BY c.full_name, p.policy_id, pay.installment_number';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $clients = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $clientId = (int) $row['client_id'];
            $policyId = (int) $row['policy_id'];
            if (!isset($clients[$clientId])) {
                $clients[$clientId] = [
                    'client_id' => $clientId,
                    'full_name' => $row['full_name'],
                    'total_premium_cents' => 0,
                    'total_paid_cents' => 0,
                    'total_due_cents' => 0,
                    'policies_by_id' => [],
                ];
            }
            if (!isset($clients[$clientId]['policies_by_id'][$policyId])) {
                $clients[$clientId]['policies_by_id'][$policyId] = [
                    'policy_id' => $policyId,
                    'policy_number' => $row['policy_number'],
                    'policy_type' => $row['policy_type'],
                    'policy_status' => $row['policy_status'],
                    'premium_cents' => (int) round((float) $row['premium'] * 100),
                    'can_submit' => (bool) $row['can_submit'],
                    'plan_total' => $row['plan_total'] !== null ? (float) $row['plan_total'] : null,
                    'installment_count' => $row['installment_count'] !== null
                        ? (int) $row['installment_count']
                        : 0,
                    'plan_start_date' => $row['plan_start_date'],
                    'payment_rows' => [],
                    'unplanned_payment_status' => null,
                    'paid_cents' => 0,
                    'seen_payment_ids' => [],
                ];
            }

            $policy = &$clients[$clientId]['policies_by_id'][$policyId];
            if ($row['payment_id'] !== null) {
                $paymentId = (int) $row['payment_id'];
                if (!isset($policy['seen_payment_ids'][$paymentId])) {
                    $policy['seen_payment_ids'][$paymentId] = true;
                    $paymentStatus = (string) $row['payment_status'];
                    if ($paymentStatus === 'paid') {
                        $policy['paid_cents'] += (int) round((float) $row['payment_amount'] * 100);
                    }

                    if ($row['installment_number'] !== null && $policy['installment_count'] > 0) {
                        $policy['payment_rows'][(int) $row['installment_number']] = [
                            'status' => $paymentStatus,
                            'due_date' => $row['due_date'],
                            'rejection_reason' => $row['rejection_reason'],
                        ];
                    } elseif (in_array($paymentStatus, ['pending', 'rejected'], true)) {
                        $policy['unplanned_payment_status'] = $paymentStatus;
                    }
                }
            }
            unset($policy);
        }

        $overview = [
            'total_premium_cents' => 0,
            'total_paid_cents' => 0,
            'total_due_cents' => 0,
            'clients' => [],
        ];
        foreach ($clients as &$client) {
            $policies = [];
            foreach ($client['policies_by_id'] as &$policy) {
                $policy['paid_amount'] = $policy['paid_cents'] / 100;
                $policy['outstanding_amount'] = max(
                    0,
                    $policy['premium_cents'] - $policy['paid_cents']
                ) / 100;
                $policy['premium'] = $policy['premium_cents'] / 100;
                $policy['installments'] = [];
                $policy['installments_paid'] = 0;
                $policy['installments_due'] = 0;
                $policy['next_installment'] = null;

                if ($policy['installment_count'] > 0) {
                    for ($number = 1; $number <= $policy['installment_count']; $number++) {
                        $paymentRow = $policy['payment_rows'][$number] ?? null;
                        $status = $paymentRow['status'] ?? 'due';
                        $dueDate = $paymentRow['due_date']
                            ?: $this->installmentDueDate($policy['plan_start_date'], $number - 1);
                        $installment = [
                            'number' => $number,
                            'amount' => $this->installmentAmount(
                                (float) $policy['plan_total'],
                                $policy['installment_count'],
                                $number
                            ),
                            'due_date' => $dueDate,
                            'status' => $status,
                            'rejection_reason' => $paymentRow['rejection_reason'] ?? '',
                        ];
                        $policy['installments'][] = $installment;
                        if ($status === 'paid') {
                            $policy['installments_paid']++;
                        } else {
                            $policy['installments_due']++;
                            if ($policy['next_installment'] === null) {
                                $policy['next_installment'] = $installment;
                            }
                        }
                    }
                } elseif ($policy['unplanned_payment_status'] !== null) {
                    $policy['next_installment'] = [
                        'number' => null,
                        'amount' => $policy['outstanding_amount'],
                        'due_date' => null,
                        'status' => $policy['unplanned_payment_status'],
                        'rejection_reason' => '',
                    ];
                }

                $client['total_premium_cents'] += $policy['premium_cents'];
                $client['total_paid_cents'] += $policy['paid_cents'];
                $client['total_due_cents'] += (int) round($policy['outstanding_amount'] * 100);
                unset(
                    $policy['premium_cents'],
                    $policy['paid_cents'],
                    $policy['plan_total'],
                    $policy['plan_start_date'],
                    $policy['payment_rows'],
                    $policy['unplanned_payment_status'],
                    $policy['seen_payment_ids']
                );
                $policies[] = $policy;
            }
            unset($policy);

            $client['total_premium'] = $client['total_premium_cents'] / 100;
            $client['total_paid'] = $client['total_paid_cents'] / 100;
            $client['total_due'] = $client['total_due_cents'] / 100;
            unset(
                $client['total_premium_cents'],
                $client['total_paid_cents'],
                $client['total_due_cents'],
                $client['policies_by_id']
            );
            $client['policies'] = $policies;

            $overview['total_premium_cents'] += (int) round($client['total_premium'] * 100);
            $overview['total_paid_cents'] += (int) round($client['total_paid'] * 100);
            $overview['total_due_cents'] += (int) round($client['total_due'] * 100);
            $overview['clients'][] = $client;
        }
        unset($client);

        $overview['total_premium'] = $overview['total_premium_cents'] / 100;
        $overview['total_paid'] = $overview['total_paid_cents'] / 100;
        $overview['total_due'] = $overview['total_due_cents'] / 100;
        unset(
            $overview['total_premium_cents'],
            $overview['total_paid_cents'],
            $overview['total_due_cents']
        );

        return $overview;
    }

    public function getClientPaymentContext(int $policyId, int $userId): array|false
    {
        $policyStmt = $this->db->prepare(
            "SELECT p.policy_id, p.policy_type, p.premium, p.start_date, p.end_date,
                    p.status, p.current_renewal_id,
                    (p.status IN ('pending', 'payment_pending') AND p.approved_by IS NULL
                     AND NOT EXISTS (SELECT 1 FROM payments existing_pay WHERE existing_pay.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM payment_plans existing_plan WHERE existing_plan.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM claims existing_claim WHERE existing_claim.policy_id = p.policy_id)
                     AND NOT EXISTS (SELECT 1 FROM policy_renewals existing_renewal WHERE existing_renewal.policy_id = p.policy_id)) AS can_delete
             FROM policies p
             INNER JOIN clients c ON c.client_id = p.client_id
             WHERE p.policy_id = :policy_id AND c.user_id = :user_id
               AND (p.status = 'payment_pending'
                    OR (p.status = 'active'
                        AND p.start_date <= CURRENT_DATE()
                        AND p.end_date >= CURRENT_DATE()))"
        );
        $policyStmt->execute(['policy_id' => $policyId, 'user_id' => $userId]);
        $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
        if (!$policy) {
            return false;
        }

        $renewalId = $policy['current_renewal_id'] !== null
            ? (int) $policy['current_renewal_id']
            : null;
        if ($renewalId === null) {
            $paidStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(pay.amount), 0)
                 FROM payments pay
                 LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                 WHERE pay.policy_id = :policy_id AND pay.status = 'paid'
                   AND (pp.renewal_id IS NULL)"
            );
            $paidStmt->execute(['policy_id' => $policyId]);
            $planStmt = $this->db->prepare(
                'SELECT * FROM payment_plans WHERE policy_id = :policy_id AND renewal_id IS NULL'
            );
            $planStmt->execute(['policy_id' => $policyId]);
        } else {
            $paidStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(pay.amount), 0)
                 FROM payments pay
                 INNER JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                 WHERE pp.renewal_id = :renewal_id AND pay.status = 'paid'"
            );
            $paidStmt->execute(['renewal_id' => $renewalId]);
            $planStmt = $this->db->prepare(
                'SELECT * FROM payment_plans WHERE renewal_id = :renewal_id'
            );
            $planStmt->execute(['renewal_id' => $renewalId]);
        }
        $policy['paid_amount'] = (float) $paidStmt->fetchColumn();
        $policy['outstanding_amount'] = max(
            0,
            round((float) $policy['premium'] - $policy['paid_amount'], 2)
        );

        $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
        if (!$plan) {
            $maxInstallments = min(
                self::MAX_INSTALLMENTS,
                max(1, (int) floor((float) $policy['outstanding_amount'] * 100))
            );
            $pendingStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM payments
                 WHERE policy_id = :policy_id AND status = 'pending' AND plan_id IS NULL"
            );
            $pendingStmt->execute(['policy_id' => $policyId]);
            return [
                'policy' => $policy,
                'plan' => null,
                'max_installments' => $maxInstallments,
                'installment_number' => 1,
                'installment_amount' => $this->installmentAmount(
                    (float) $policy['outstanding_amount'],
                    $maxInstallments,
                    1
                ),
                'due_date' => $this->databaseToday(),
                'can_submit' => (int) $pendingStmt->fetchColumn() === 0
                    && $policy['outstanding_amount'] > 0,
                'pending' => false,
                'completed' => $policy['outstanding_amount'] <= 0,
                'rejection_reason' => ''
            ];
        }

        $paymentsStmt = $this->db->prepare(
            'SELECT payment_id, installment_number, amount, status, rejection_reason
             FROM payments
             WHERE plan_id = :plan_id
             ORDER BY installment_number'
        );
        $paymentsStmt->execute(['plan_id' => $plan['plan_id']]);
        $payments = [];
        foreach ($paymentsStmt->fetchAll(PDO::FETCH_ASSOC) as $payment) {
            $payments[(int) $payment['installment_number']] = $payment;
        }

        $count = (int) $plan['installment_count'];
        $nextNumber = $count + 1;
        for ($number = 1; $number <= $count; $number++) {
            if (($payments[$number]['status'] ?? '') !== 'paid') {
                $nextNumber = $number;
                break;
            }
        }

        $pending = ($payments[$nextNumber]['status'] ?? '') === 'pending';
        $completed = $nextNumber > $count;
        return [
            'policy' => $policy,
            'plan' => $plan,
            'installment_number' => $nextNumber,
            'installment_amount' => $completed ? 0 : $this->installmentAmount(
                (float) $plan['total_amount'],
                $count,
                $nextNumber
            ),
            'due_date' => $completed ? '' : $this->installmentDueDate(
                $plan['start_date'],
                $nextNumber - 1
            ),
            'can_submit' => !$pending && !$completed && $policy['outstanding_amount'] > 0,
            'pending' => $pending,
            'completed' => $completed || $policy['outstanding_amount'] <= 0,
            'rejection_reason' => $payments[$nextNumber]['rejection_reason'] ?? ''
        ];
    }

    public function getClientRenewalPaymentContext(int $renewalId, int $userId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT r.renewal_id, r.policy_id, r.product_name AS policy_type,
                    r.renewal_premium AS premium, r.status AS renewal_status,
                    p.start_date, p.end_date, p.status AS policy_status
             FROM policy_renewals r
             INNER JOIN policies p ON p.policy_id = r.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             WHERE r.renewal_id = :renewal_id AND c.user_id = :user_id
               AND r.status IN ('payment_pending', 'active')"
        );
        $stmt->execute(['renewal_id' => $renewalId, 'user_id' => $userId]);
        $policy = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$policy) {
            return false;
        }

        $planStmt = $this->db->prepare(
            'SELECT * FROM payment_plans WHERE renewal_id = :renewal_id'
        );
        $planStmt->execute(['renewal_id' => $renewalId]);
        $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
        $paidStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM payments
             WHERE plan_id = :plan_id AND status = 'paid'"
        );
        $paidStmt->execute(['plan_id' => $plan ? $plan['plan_id'] : 0]);
        $policy['paid_amount'] = (float) $paidStmt->fetchColumn();
        $policy['outstanding_amount'] = max(
            0,
            round((float) ($plan['total_amount'] ?? $policy['premium']) - $policy['paid_amount'], 2)
        );

        if (!$plan) {
            $maxInstallments = min(
                self::MAX_INSTALLMENTS,
                max(1, (int) floor((float) $policy['outstanding_amount'] * 100))
            );
            return [
                'policy' => $policy,
                'plan' => null,
                'renewal_id' => $renewalId,
                'max_installments' => $maxInstallments,
                'installment_number' => 1,
                'installment_amount' => $this->installmentAmount(
                    (float) $policy['outstanding_amount'],
                    $maxInstallments,
                    1
                ),
                'due_date' => $this->databaseToday(),
                'can_submit' => $policy['outstanding_amount'] > 0,
                'pending' => false,
                'completed' => $policy['outstanding_amount'] <= 0,
                'rejection_reason' => ''
            ];
        }

        $paymentsStmt = $this->db->prepare(
            'SELECT payment_id, installment_number, amount, status, rejection_reason
             FROM payments WHERE plan_id = :plan_id ORDER BY installment_number'
        );
        $paymentsStmt->execute(['plan_id' => $plan['plan_id']]);
        $payments = [];
        foreach ($paymentsStmt->fetchAll(PDO::FETCH_ASSOC) as $payment) {
            $payments[(int) $payment['installment_number']] = $payment;
        }
        $count = (int) $plan['installment_count'];
        $nextNumber = $count + 1;
        for ($number = 1; $number <= $count; $number++) {
            if (($payments[$number]['status'] ?? '') !== 'paid') {
                $nextNumber = $number;
                break;
            }
        }
        $pending = ($payments[$nextNumber]['status'] ?? '') === 'pending';
        $completed = $nextNumber > $count;
        return [
            'policy' => $policy,
            'plan' => $plan,
            'renewal_id' => $renewalId,
            'installment_number' => $nextNumber,
            'installment_amount' => $completed ? 0 : $this->installmentAmount(
                (float) $plan['total_amount'],
                $count,
                $nextNumber
            ),
            'due_date' => $completed ? '' : $this->installmentDueDate($plan['start_date'], $nextNumber - 1),
            'can_submit' => !$pending && !$completed && $policy['outstanding_amount'] > 0,
            'pending' => $pending,
            'completed' => $completed || $policy['outstanding_amount'] <= 0,
            'rejection_reason' => $payments[$nextNumber]['rejection_reason'] ?? ''
        ];
    }

    public function submitClientInstallment(
        int $userId,
        int $policyId,
        int $requestedInstallmentCount,
        string $method,
        string $details,
        string $reference,
        array $proof,
        ?int $renewalId = null
    ): int {
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Choose a valid payment method.');
        }
        if ($details === '' || strlen($details) > 500) {
            throw new InvalidArgumentException('Enter payment details (up to 500 characters).');
        }
        if (strlen($reference) > 100) {
            throw new InvalidArgumentException('Payment reference cannot exceed 100 characters.');
        }
        if (!in_array($requestedInstallmentCount, range(1, self::MAX_INSTALLMENTS), true)) {
            throw new InvalidArgumentException('Choose an installment period from one to four months.');
        }

        $this->db->beginTransaction();
        try {
            if ($renewalId !== null) {
                $policyStmt = $this->db->prepare(
                    "SELECT p.policy_id, r.renewal_premium AS premium, r.renewal_id
                     FROM policy_renewals r
                     INNER JOIN policies p ON p.policy_id = r.policy_id
                     INNER JOIN clients c ON c.client_id = p.client_id
                     WHERE r.renewal_id = :renewal_id AND r.policy_id = :policy_id
                       AND c.user_id = :user_id AND r.status IN ('payment_pending', 'active')
                     FOR UPDATE"
                );
                $policyStmt->execute([
                    'renewal_id' => $renewalId,
                    'policy_id' => $policyId,
                    'user_id' => $userId,
                ]);
            } else {
                $policyStmt = $this->db->prepare(
                    "SELECT p.policy_id, p.premium, p.status, p.current_renewal_id
                     FROM policies p
                     INNER JOIN clients c ON c.client_id = p.client_id
                     WHERE p.policy_id = :policy_id AND c.user_id = :user_id
                       AND (p.status = 'payment_pending'
                            OR (p.status = 'active'
                                AND p.start_date <= CURRENT_DATE()
                                AND p.end_date >= CURRENT_DATE()))
                     FOR UPDATE"
                );
                $policyStmt->execute(['policy_id' => $policyId, 'user_id' => $userId]);
            }
            $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$policy) {
                throw new InvalidArgumentException('The selected policy is not linked to your account.');
            }
            $todayDate = $this->databaseToday();
            $planRenewalId = $renewalId !== null
                ? $renewalId
                : (!empty($policy['current_renewal_id']) ? (int) $policy['current_renewal_id'] : null);

            if ($planRenewalId === null) {
                $planStmt = $this->db->prepare(
                    'SELECT * FROM payment_plans WHERE policy_id = :policy_id AND renewal_id IS NULL FOR UPDATE'
                );
                $planStmt->execute(['policy_id' => $policyId]);
            } else {
                $planStmt = $this->db->prepare(
                    'SELECT * FROM payment_plans WHERE renewal_id = :renewal_id FOR UPDATE'
                );
                $planStmt->execute(['renewal_id' => $planRenewalId]);
            }
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC);

            if (!$plan) {
                if ($planRenewalId === null) {
                    $paidStmt = $this->db->prepare(
                        "SELECT COALESCE(SUM(pay.amount), 0)
                         FROM payments pay
                         LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                         WHERE pay.policy_id = :policy_id AND pay.status = 'paid'
                           AND pp.renewal_id IS NULL"
                    );
                    $paidStmt->execute(['policy_id' => $policyId]);
                } else {
                    $paidStmt = $this->db->prepare('SELECT 0');
                    $paidStmt->execute();
                }
                $remainingCents = (int) round(
                    ((float) $policy['premium'] - (float) $paidStmt->fetchColumn()) * 100
                );
                if ($remainingCents <= 0) {
                    throw new InvalidArgumentException('This policy has no outstanding premium balance.');
                }
                if ($requestedInstallmentCount > $remainingCents) {
                    throw new InvalidArgumentException('The outstanding balance is too small for that many installments.');
                }

                $createPlan = $this->db->prepare(
                    'INSERT INTO payment_plans (policy_id, renewal_id, total_amount, installment_count, start_date)
                     VALUES (:policy_id, :renewal_id, :total_amount, :installment_count, :start_date)'
                );
                $createPlan->execute([
                    'policy_id' => $policyId,
                    'renewal_id' => $planRenewalId,
                    'total_amount' => number_format($remainingCents / 100, 2, '.', ''),
                    'installment_count' => $requestedInstallmentCount,
                    'start_date' => $todayDate
                ]);
                $plan = [
                    'plan_id' => (int) $this->db->lastInsertId(),
                    'policy_id' => $policyId,
                    'renewal_id' => $planRenewalId,
                    'total_amount' => number_format($remainingCents / 100, 2, '.', ''),
                    'installment_count' => $requestedInstallmentCount,
                    'start_date' => $todayDate
                ];
            }

            $count = (int) $plan['installment_count'];
            $paymentsStmt = $this->db->prepare(
                'SELECT payment_id, installment_number, status, proof_stored_name
                 FROM payments WHERE plan_id = :plan_id FOR UPDATE'
            );
            $paymentsStmt->execute(['plan_id' => $plan['plan_id']]);
            $payments = [];
            foreach ($paymentsStmt->fetchAll(PDO::FETCH_ASSOC) as $payment) {
                $payments[(int) $payment['installment_number']] = $payment;
            }

            $nextNumber = $count + 1;
            for ($number = 1; $number <= $count; $number++) {
                if (($payments[$number]['status'] ?? '') !== 'paid') {
                    $nextNumber = $number;
                    break;
                }
            }
            if ($nextNumber > $count) {
                throw new InvalidArgumentException('All installments for this policy are already paid.');
            }
            if (($payments[$nextNumber]['status'] ?? '') === 'pending') {
                throw new InvalidArgumentException('This installment is awaiting admin verification.');
            }

            $amount = $this->installmentAmount(
                (float) $plan['total_amount'],
                $count,
                $nextNumber
            );
            $dueDate = $this->installmentDueDate($plan['start_date'], $nextNumber - 1);
            $existingPaymentId = (int) ($payments[$nextNumber]['payment_id'] ?? 0);
            $oldProofName = $payments[$nextNumber]['proof_stored_name'] ?? '';

            if ($existingPaymentId > 0) {
                $paymentStmt = $this->db->prepare(
                    "UPDATE payments
                     SET amount = :amount, payment_date = :payment_date, method = :method,
                         status = 'pending', reference = :reference, due_date = :due_date,
                         payment_details = :payment_details, proof_stored_name = :proof_stored_name,
                         proof_original_name = :proof_original_name, proof_mime_type = :proof_mime_type,
                         reviewed_by = NULL, reviewed_at = NULL, rejection_reason = NULL
                     WHERE payment_id = :payment_id AND status = 'rejected'"
                );
                $paymentStmt->execute([
                    'amount' => number_format($amount, 2, '.', ''),
                    'payment_date' => $todayDate,
                    'method' => $method,
                    'reference' => $reference !== '' ? $reference : null,
                    'due_date' => $dueDate,
                    'payment_details' => $details,
                    'proof_stored_name' => $proof['stored_name'],
                    'proof_original_name' => $proof['original_name'],
                    'proof_mime_type' => $proof['mime_type'],
                    'payment_id' => $existingPaymentId
                ]);
                $paymentId = $existingPaymentId;
            } else {
                $paymentStmt = $this->db->prepare(
                    "INSERT INTO payments
                        (policy_id, amount, payment_date, method, status, reference, plan_id,
                         installment_number, installments_total, due_date, payment_details,
                         proof_stored_name, proof_original_name, proof_mime_type)
                     VALUES
                        (:policy_id, :amount, :payment_date, :method, 'pending', :reference, :plan_id,
                         :installment_number, :installments_total, :due_date, :payment_details,
                         :proof_stored_name, :proof_original_name, :proof_mime_type)"
                );
                $paymentStmt->execute([
                    'policy_id' => $policyId,
                    'amount' => number_format($amount, 2, '.', ''),
                    'payment_date' => $todayDate,
                    'method' => $method,
                    'reference' => $reference !== '' ? $reference : null,
                    'plan_id' => $plan['plan_id'],
                    'installment_number' => $nextNumber,
                    'installments_total' => $count,
                    'due_date' => $dueDate,
                    'payment_details' => $details,
                    'proof_stored_name' => $proof['stored_name'],
                    'proof_original_name' => $proof['original_name'],
                    'proof_mime_type' => $proof['mime_type']
                ]);
                $paymentId = (int) $this->db->lastInsertId();
            }

            AuditLog::record($this->db, 'payment.proof_submitted', 'payment', $paymentId, [
                'policy_id' => $policyId,
                'renewal_id' => $planRenewalId,
                'installment_number' => $nextNumber,
                'amount' => number_format($amount, 2, '.', ''),
            ]);
            Notification::createForAdmins(
                $this->db,
                'payment_submitted',
                'Payment proof awaiting review',
                'Payment proof for policy #' . $policyId . ', installment ' . $nextNumber . ', was submitted.',
                'index.php?page=payments'
            );
            $this->db->commit();
            if ($existingPaymentId > 0 && $oldProofName !== '') {
                $this->removeStoredProof($oldProofName);
            }
            return $paymentId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function review(int $paymentId, int $reviewerId, string $decision, string $reason = ''): bool
    {
        if (!in_array($decision, ['paid', 'rejected'], true)) {
            return false;
        }
        if ($decision === 'rejected' && trim($reason) === '') {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $paymentStmt = $this->db->prepare(
                "SELECT pay.payment_id, pay.policy_id, pay.installment_number,
                        pp.renewal_id, p.status AS policy_status, p.duration_months,
                        p.policy_type, p.end_date, c.user_id,
                        r.status AS renewal_status, r.requested_by, r.product_name,
                        r.renewal_premium, r.coverage_amount, r.duration_months AS renewal_duration,
                        r.previous_end_date
                 FROM payments pay
                 INNER JOIN policies p ON p.policy_id = pay.policy_id
                 INNER JOIN clients c ON c.client_id = p.client_id
                 LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                 LEFT JOIN policy_renewals r ON r.renewal_id = pp.renewal_id
                 WHERE pay.payment_id = :payment_id AND pay.status = 'pending'
                   AND pay.proof_stored_name IS NOT NULL
                 FOR UPDATE"
            );
            $paymentStmt->execute(['payment_id' => $paymentId]);
            $payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) {
                $this->db->rollBack();
                return false;
            }

            $update = $this->db->prepare(
                'UPDATE payments
                 SET status = :status, reviewed_by = :reviewed_by, reviewed_at = NOW(),
                     rejection_reason = :rejection_reason
                 WHERE payment_id = :payment_id AND status = :pending'
            );
            $update->execute([
                'status' => $decision,
                'reviewed_by' => $reviewerId,
                'rejection_reason' => $decision === 'rejected' ? trim($reason) : null,
                'payment_id' => $paymentId,
                'pending' => 'pending',
            ]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            if ($decision === 'paid' && !empty($payment['renewal_id'])
                && $payment['renewal_status'] === 'payment_pending'
                && (int) $payment['installment_number'] === 1) {
                $today = new DateTimeImmutable($this->databaseToday());
                $previousEnd = new DateTimeImmutable($payment['previous_end_date']);
                $start = $today < $previousEnd
                    ? $previousEnd->modify('+1 day')
                    : $today;
                $end = $start
                    ->modify('+' . (int) $payment['renewal_duration'] . ' months')
                    ->modify('-1 day');
                $startDate = $start->format('Y-m-d');
                $endDate = $end->format('Y-m-d');

                $renewalUpdate = $this->db->prepare(
                    "UPDATE policy_renewals
                     SET status = 'active', new_start_date = :start_date,
                         new_end_date = :end_date, activated_at = NOW()
                     WHERE renewal_id = :renewal_id AND status = 'payment_pending'"
                );
                $renewalUpdate->execute([
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'renewal_id' => $payment['renewal_id'],
                ]);
                if ($renewalUpdate->rowCount() !== 1) {
                    throw new RuntimeException('The renewal could not be activated after payment verification.');
                }

                if ($start <= $today) {
                    $apply = $this->db->prepare(
                        "UPDATE policies
                         SET policy_type = :product_name, premium = :premium,
                             coverage_amount = :coverage_amount, duration_months = :duration_months,
                             start_date = :start_date, end_date = :end_date,
                             status = 'active', current_renewal_id = :renewal_id
                         WHERE policy_id = :policy_id"
                    );
                    $apply->execute([
                        'product_name' => $payment['product_name'],
                        'premium' => $payment['renewal_premium'],
                        'coverage_amount' => $payment['coverage_amount'],
                        'duration_months' => $payment['renewal_duration'],
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'renewal_id' => $payment['renewal_id'],
                        'policy_id' => $payment['policy_id'],
                    ]);
                    $markApplied = $this->db->prepare(
                        'UPDATE policy_renewals SET applied_at = NOW()
                         WHERE renewal_id = :renewal_id AND applied_at IS NULL'
                    );
                    $markApplied->execute(['renewal_id' => $payment['renewal_id']]);
                } else {
                    $extend = $this->db->prepare(
                        "UPDATE policies SET end_date = :end_date
                         WHERE policy_id = :policy_id AND status = 'active'"
                    );
                    $extend->execute([
                        'end_date' => $endDate,
                        'policy_id' => $payment['policy_id'],
                    ]);
                }
                Notification::createForUser(
                    $this->db,
                    (int) $payment['requested_by'],
                    'policy_renewal',
                    'Renewal installment verified',
                    $payment['product_name'] . ' renewal is active from ' . $startDate . ' through ' . $endDate . '.',
                    'index.php?page=policies'
                );
            } elseif ($decision === 'paid'
                && $payment['policy_status'] === 'payment_pending'
                && (int) $payment['installment_number'] === 1
                && empty($payment['renewal_id'])) {
                $start = new DateTimeImmutable($this->databaseToday());
                $end = $start
                    ->modify('+' . (int) $payment['duration_months'] . ' months')
                    ->modify('-1 day');
                $startDate = $start->format('Y-m-d');
                $endDate = $end->format('Y-m-d');
                $activate = $this->db->prepare(
                    "UPDATE policies
                     SET status = 'active', start_date = :start_date, end_date = :end_date,
                         activated_at = NOW()
                     WHERE policy_id = :policy_id AND status = 'payment_pending'"
                );
                $activate->execute([
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'policy_id' => $payment['policy_id'],
                ]);
                if ($activate->rowCount() !== 1) {
                    throw new RuntimeException('The policy could not be activated after payment verification.');
                }
                Notification::createForUser(
                    $this->db,
                    (int) $payment['user_id'],
                    'policy_status',
                    'Policy coverage activated',
                    $payment['policy_type'] . ' policy ' . $payment['policy_id']
                        . ' is active from ' . $startDate . ' through ' . $endDate . '.',
                    'index.php?page=policies'
                );
            }

            AuditLog::record($this->db, 'payment.' . $decision, 'payment', $paymentId, [
                'policy_id' => (int) $payment['policy_id'],
                'renewal_id' => $payment['renewal_id'] !== null
                    ? (int) $payment['renewal_id']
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

    public function getAccessiblePayment(int $paymentId, ?int $userId = null): array|false
    {
        $sql = "SELECT pay.*,
                       CASE WHEN r.renewal_id IS NULL THEN p.policy_type
                            ELSE CONCAT(r.product_name, ' renewal') END AS policy_type,
                       c.full_name, c.user_id,
                       reviewer.username AS reviewer_name
                FROM payments pay
                INNER JOIN policies p ON p.policy_id = pay.policy_id
                INNER JOIN clients c ON c.client_id = p.client_id
                LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                LEFT JOIN policy_renewals r ON r.renewal_id = pp.renewal_id
                LEFT JOIN users reviewer ON reviewer.user_id = pay.reviewed_by
                WHERE pay.payment_id = :payment_id";
        $params = ['payment_id' => $paymentId];
        if ($userId !== null) {
            $sql .= ' AND c.user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getReportRows(): array
    {
        return $this->db->query(
            "SELECT pay.payment_id, pay.reference, c.full_name,
                    CASE WHEN r.renewal_id IS NULL THEN p.policy_type
                         ELSE CONCAT(r.product_name, ' renewal') END AS policy_type,
                    pay.amount, pay.payment_date, pay.due_date, pay.method,
                    pay.status, pay.installment_number, pay.installments_total,
                    pay.reviewed_at, reviewer.username AS reviewer_name
             FROM payments pay
             INNER JOIN policies p ON p.policy_id = pay.policy_id
             INNER JOIN clients c ON c.client_id = p.client_id
             LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
             LEFT JOIN policy_renewals r ON r.renewal_id = pp.renewal_id
             LEFT JOIN users reviewer ON reviewer.user_id = pay.reviewed_by
             ORDER BY pay.payment_date DESC, pay.payment_id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): bool
    {
        if (($data['status'] ?? 'paid') !== 'paid') {
            throw new InvalidArgumentException('Manual records are for verified payments only.');
        }
        $paymentDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['payment_date']);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$paymentDate || ($dateErrors !== false
                && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $paymentDate->format('Y-m-d') !== $data['payment_date']
            || $data['payment_date'] > $this->databaseToday()) {
            throw new InvalidArgumentException('Choose a valid payment date that is not in the future.');
        }
        $amountCents = is_numeric($data['amount'])
            ? (int) round((float) $data['amount'] * 100)
            : 0;
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        $this->db->beginTransaction();
        try {
            $policyStmt = $this->db->prepare(
                "SELECT p.status, p.current_renewal_id, p.premium,
                        p.start_date, p.end_date,
                        EXISTS (
                            SELECT 1 FROM payment_plans pp
                            WHERE pp.policy_id = p.policy_id
                              AND ((p.current_renewal_id IS NULL AND pp.renewal_id IS NULL)
                                   OR pp.renewal_id = p.current_renewal_id)
                        ) AS has_installment_plan
                 FROM policies p WHERE p.policy_id = :policy_id FOR UPDATE"
            );
            $policyStmt->execute(['policy_id' => $data['policy_id']]);
            $policy = $policyStmt->fetch(PDO::FETCH_ASSOC);
            if (!$policy
                || $policy['status'] !== 'active'
                || $policy['current_renewal_id'] !== null
                || $policy['start_date'] > $this->databaseToday()
                || $policy['end_date'] < $this->databaseToday()
                || (bool) $policy['has_installment_plan']) {
                throw new InvalidArgumentException(
                    'Manual payments are available only for currently active initial terms without an installment plan. Use payment proof review for purchases, renewals, and installments.'
                );
            }
            $paidStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(pay.amount), 0)
                 FROM payments pay
                 LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                 WHERE pay.policy_id = :policy_id AND pay.status = 'paid'
                   AND (pp.plan_id IS NULL OR pp.renewal_id IS NULL)"
            );
            $paidStmt->execute(['policy_id' => $data['policy_id']]);
            $remainingCents = (int) round(
                ((float) $policy['premium'] - (float) $paidStmt->fetchColumn()) * 100
            );
            if ($amountCents > $remainingCents) {
                throw new InvalidArgumentException(
                    'Payment amount cannot exceed the remaining policy premium balance.'
                );
            }
            $stmt = $this->db->prepare(
                'INSERT INTO payments
                 (policy_id, amount, payment_date, method, status, reference)
                 VALUES (:policy_id, :amount, :payment_date, :method, :status, :reference)'
            );
            $stmt->execute([
                'policy_id' => $data['policy_id'],
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'payment_date' => $data['payment_date'],
                'method' => $data['method'],
                'status' => $data['status'],
                'reference' => $data['reference'] ?: null
            ]);
            AuditLog::record($this->db, 'payment.manually_recorded', 'payment', (int) $this->db->lastInsertId(), [
                'policy_id' => (int) $data['policy_id'],
                'amount' => number_format($amountCents / 100, 2, '.', ''),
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

    public function getPolicies(): array
    {
        $sql = 'SELECT p.policy_id, p.policy_type, p.premium, c.full_name
                FROM policies p
                INNER JOIN clients c ON c.client_id = p.client_id
                WHERE p.status = \'active\'
                  AND p.current_renewal_id IS NULL
                  AND p.start_date <= CURRENT_DATE()
                  AND p.end_date >= CURRENT_DATE()
                  AND NOT EXISTS (
                    SELECT 1 FROM payment_plans pp
                    WHERE pp.policy_id = p.policy_id
                      AND ((p.current_renewal_id IS NULL AND pp.renewal_id IS NULL)
                           OR pp.renewal_id = p.current_renewal_id)
                  )
                ORDER BY p.policy_id ASC';
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function installmentAmount(float $total, int $count, int $number): float
    {
        $totalCents = (int) round($total * 100);
        $baseCents = intdiv($totalCents, $count);
        $cents = $number === $count
            ? $totalCents - ($baseCents * ($count - 1))
            : $baseCents;
        return $cents / 100;
    }

    private function databaseToday(): string
    {
        return (string) $this->db->query('SELECT CURRENT_DATE()')->fetchColumn();
    }

    private function installmentDueDate(string $startDate, int $monthOffset): string
    {
        $start = new DateTimeImmutable($startDate);
        $day = (int) $start->format('j');
        $month = $start->modify('first day of this month')->modify('+' . $monthOffset . ' months');
        $day = min($day, (int) $month->format('t'));
        return $month->setDate(
            (int) $month->format('Y'),
            (int) $month->format('n'),
            $day
        )->format('Y-m-d');
    }

    private function removeStoredProof(string $storedName): void
    {
        if (!preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $storedName)) {
            return;
        }
        $path = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'payment-proofs'
            . DIRECTORY_SEPARATOR . $storedName;
        if (is_file($path) && !unlink($path)) {
            error_log('Unable to remove a superseded payment proof.');
        }
    }
}
