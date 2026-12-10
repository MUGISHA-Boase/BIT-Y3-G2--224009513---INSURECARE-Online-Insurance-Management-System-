<?php

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/AuditLog.php';

class InsuranceProduct
{
    private PDO $db;

    public function __construct()
    {
        $this->db = (new Database())->connect();
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM insurance_products ORDER BY product_name ASC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function active(): array
    {
        return $this->db->query("SELECT * FROM insurance_products WHERE status = 'active' ORDER BY product_name ASC")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM insurance_products WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function save(array $data, ?int $id = null): bool
    {
        $this->db->beginTransaction();
        try {
            if ($id === null) {
                $stmt = $this->db->prepare(
                    'INSERT INTO insurance_products
                        (product_name, description, coverage_limit, base_premium, duration_months, status)
                     VALUES (:product_name, :description, :coverage_limit, :base_premium, :duration_months, :status)'
                );
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE insurance_products SET product_name = :product_name,
                        description = :description, coverage_limit = :coverage_limit,
                        base_premium = :base_premium, duration_months = :duration_months,
                        status = :status WHERE product_id = :id'
                );
            }
            $params = [
                'product_name' => $data['product_name'],
                'description' => $data['description'],
                'coverage_limit' => $data['coverage_limit'],
                'base_premium' => $data['base_premium'],
                'duration_months' => $data['duration_months'],
                'status' => $data['status'],
            ];
            if ($id !== null) {
                $params['id'] = $id;
            }
            $stmt->execute($params);
            $productId = $id ?? (int) $this->db->lastInsertId();
            if ($id === null || $stmt->rowCount() > 0) {
                AuditLog::record($this->db, $id === null ? 'product.created' : 'product.updated', 'product', $productId, [
                    'product_name' => $data['product_name'],
                    'base_premium' => number_format((float) $data['base_premium'], 2, '.', ''),
                    'coverage_limit' => number_format((float) $data['coverage_limit'], 2, '.', ''),
                    'duration_months' => (int) $data['duration_months'],
                    'status' => $data['status'],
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

    public function setStatus(int $id, string $status): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE insurance_products SET status = :status WHERE product_id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            AuditLog::record($this->db, 'product.status_changed', 'product', $id, [
                'status' => $status,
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
}
