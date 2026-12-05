<?php

require_once __DIR__ . '/../../config/database.php';

class ReportController
{
    public static function getOutstandingPremiums(PDO $db): float
    {
        return (float) $db->query(
            "SELECT COALESCE(SUM(GREATEST(
                 p.premium - COALESCE((
                     SELECT SUM(pay.amount)
                     FROM payments pay
                     LEFT JOIN payment_plans pp ON pp.plan_id = pay.plan_id
                     WHERE pay.policy_id = p.policy_id AND pay.status = 'paid'
                       AND (
                           (p.current_renewal_id IS NULL
                            AND (pp.plan_id IS NULL OR pp.renewal_id IS NULL))
                           OR pp.renewal_id = p.current_renewal_id
                       )
                 ), 0),
                 0
             )), 0)
             FROM policies p
             WHERE p.status = 'active'"
        )->fetchColumn();
    }

    public function dashboardStatistics(): array
    {
        $db = (new Database())->connect();
        return [
            'clients' => (int) $db->query(
                "SELECT COUNT(*) FROM clients c
                 INNER JOIN users u ON u.user_id = c.user_id
                 WHERE u.role = 'client'"
            )->fetchColumn(),
            'active_policies' => (int) $db->query(
                "SELECT COUNT(*) FROM policies WHERE status = 'active'"
            )->fetchColumn(),
            'pending_policies' => (int) $db->query(
                "SELECT COUNT(*) FROM policies WHERE status = 'pending'"
            )->fetchColumn(),
            'payment_pending_policies' => (int) $db->query(
                "SELECT COUNT(*) FROM policies WHERE status = 'payment_pending'"
            )->fetchColumn(),
            'pending_payments' => (int) $db->query(
                "SELECT COUNT(*) FROM payments WHERE status = 'pending'"
            )->fetchColumn(),
            'open_claims' => (int) $db->query(
                "SELECT COUNT(*) FROM claims WHERE status IN ('pending', 'under_review')"
            )->fetchColumn(),
            'pending_renewals' => (int) $db->query(
                "SELECT COUNT(*) FROM policy_renewals WHERE status = 'pending'"
            )->fetchColumn(),
            'expiring_policies' => (int) $db->query(
                "SELECT COUNT(*) FROM policies
                 WHERE status = 'active' AND end_date BETWEEN CURRENT_DATE()
                   AND DATE_ADD(CURRENT_DATE(), INTERVAL 30 DAY)"
            )->fetchColumn(),
        ];
    }

    public function index(): void
    {
        $reports = $this->getReports();

        require __DIR__ . '/../Views/reports/index.php';
    }

    public function show(string $type): void
    {
        $reports = $this->getReports();

        if (!isset($reports[$type])) {
            header('Location: index.php?page=reports');
            exit;
        }

        $report = $reports[$type];
        require __DIR__ . '/../Views/reports/detail.php';
    }

    private function getReports(): array
    {
        $db = (new Database())->connect();
        $statistics = [
            'total_clients' => (int) $db->query(
                "SELECT COUNT(*)
                 FROM clients c
                 INNER JOIN users u ON u.user_id = c.user_id
                 WHERE u.role = 'client'"
            )->fetchColumn(),
            'total_policies' => (int) $db->query('SELECT COUNT(*) FROM policies')->fetchColumn(),
            'active_policies' => (int) $db->query("SELECT COUNT(*) FROM policies WHERE status = 'active'")->fetchColumn(),
            'total_claims' => (int) $db->query('SELECT COUNT(*) FROM claims')->fetchColumn(),
            'pending_claims' => (int) $db->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn(),
            'under_review_claims' => (int) $db->query("SELECT COUNT(*) FROM claims WHERE status = 'under_review'")->fetchColumn(),
            'approved_claims' => (int) $db->query("SELECT COUNT(*) FROM claims WHERE status = 'approved'")->fetchColumn(),
            'rejected_claims' => (int) $db->query("SELECT COUNT(*) FROM claims WHERE status = 'rejected'")->fetchColumn(),
            'paid_premiums' => (float) $db->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'")->fetchColumn(),
            'outstanding_premiums' => self::getOutstandingPremiums($db),
        ];

        $totalClaims = $statistics['total_claims'];

        return [
            'clients' => [
                'title' => 'Client Reports',
                'description' => 'A summary of registered clients.',
                'icon' => '👥',
                'metrics' => [
                    [
                        'label' => 'Total Clients',
                        'value' => $statistics['total_clients'],
                        'note' => 'Registered clients'
                    ]
                ],
                'records_url' => 'index.php?page=clients',
                'records_label' => 'Open Client Records'
            ],
            'policies' => [
                'title' => 'Policy Reports',
                'description' => 'A summary of insurance policies and their current activity.',
                'icon' => '📄',
                'metrics' => [
                    [
                        'label' => 'Total Policies',
                        'value' => $statistics['total_policies'],
                        'note' => 'All registered policies'
                    ],
                    [
                        'label' => 'Active Policies',
                        'value' => $statistics['active_policies'],
                        'note' => 'Currently active'
                    ],
                    [
                        'label' => 'Other Policies',
                        'value' => $statistics['total_policies'] - $statistics['active_policies'],
                        'note' => 'Not currently active'
                    ]
                ],
                'records_url' => 'index.php?page=policies',
                'records_label' => 'Open Policy Records'
            ],
            'claims' => [
                'title' => 'Claims Reports',
                'description' => 'A breakdown of claims by their current processing status.',
                'icon' => '📋',
                'metrics' => [
                    [
                        'label' => 'Total Claims',
                        'value' => $totalClaims,
                        'note' => 'All registered claims'
                    ],
                    [
                        'label' => 'Approved Claims',
                        'value' => $statistics['approved_claims'],
                        'note' => 'Approved'
                    ],
                    [
                        'label' => 'Pending Claims',
                        'value' => $statistics['pending_claims'],
                        'note' => 'Awaiting processing'
                    ],
                    [
                        'label' => 'Under Review',
                        'value' => $statistics['under_review_claims'],
                        'note' => 'Being assessed'
                    ],
                    [
                        'label' => 'Rejected Claims',
                        'value' => $statistics['rejected_claims'],
                        'note' => 'Rejected'
                    ]
                ],
                'breakdown' => [
                    [
                        'label' => 'Approved',
                        'value' => $statistics['approved_claims'],
                        'class' => 'approved'
                    ],
                    [
                        'label' => 'Pending',
                        'value' => $statistics['pending_claims'],
                        'class' => 'pending'
                    ],
                    [
                        'label' => 'Under Review',
                        'value' => $statistics['under_review_claims'],
                        'class' => 'under-review'
                    ],
                    [
                        'label' => 'Rejected',
                        'value' => $statistics['rejected_claims'],
                        'class' => 'rejected'
                    ]
                ],
                'total' => $totalClaims,
                'records_url' => 'index.php?page=claims',
                'records_label' => 'Open Claims Records'
            ],
            'financials' => [
                'title' => 'Financial Reports',
                'description' => 'Paid premium income and outstanding balances on active policies.',
                'icon' => 'RWF',
                'metrics' => [
                    ['label' => 'Paid Premiums', 'value' => $statistics['paid_premiums'], 'note' => 'Payments approved and recorded', 'currency' => true],
                    ['label' => 'Outstanding Premiums', 'value' => $statistics['outstanding_premiums'], 'note' => 'Active policy balance remaining', 'currency' => true]
                ],
                'records_url' => 'index.php?page=payments',
                'records_label' => 'Open Payment Records'
            ]
        ];
    }
}
