<?php

class DatabaseSchema
{
    private const REQUIRED_COLUMNS = [
        'insurance_products' => ['product_id'],
        'users' => ['account_status'],
        'login_rate_limits' => ['bucket_type'],
        'admin_profiles' => ['user_id'],
        'policies' => [
            'product_id',
            'policy_number',
            'coverage_amount',
            'duration_months',
            'requested_at',
            'approved_by',
            'approved_at',
            'activated_at',
            'current_renewal_id',
        ],
        'claims' => ['approved_amount', 'submitted_at', 'decision_at', 'closed_at'],
        'payments' => ['proof_stored_name', 'reviewed_by', 'reviewed_at'],
        'payment_plans' => ['renewal_id'],
        'policy_renewals' => ['renewal_id', 'requested_at', 'applied_at'],
        'policy_expiration_notices' => ['policy_id'],
        'claim_settlements' => ['settlement_id'],
        'audit_logs' => ['audit_id'],
    ];

    public static function missingRequirements(PDO $db): array
    {
        $tableNames = array_keys(self::REQUIRED_COLUMNS);
        $placeholders = [];
        $parameters = [];
        foreach ($tableNames as $index => $tableName) {
            $placeholder = 'table_' . $index;
            $placeholders[] = ':' . $placeholder;
            $parameters[$placeholder] = $tableName;
        }

        $stmt = $db->prepare(
            'SELECT TABLE_NAME, COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute($parameters);

        $available = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $available[$column['TABLE_NAME']][$column['COLUMN_NAME']] = true;
        }

        $missing = [];
        foreach (self::REQUIRED_COLUMNS as $tableName => $columnNames) {
            foreach ($columnNames as $columnName) {
                if (!isset($available[$tableName][$columnName])) {
                    $missing[] = $tableName . '.' . $columnName;
                }
            }
        }

        return $missing;
    }
}
