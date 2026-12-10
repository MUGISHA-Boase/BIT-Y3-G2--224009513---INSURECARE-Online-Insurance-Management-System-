<?php

require_once __DIR__ . '/../Models/InsuranceProduct.php';

class InsuranceProductController
{
    private InsuranceProduct $model;

    public function __construct()
    {
        $this->model = new InsuranceProduct();
    }

    public function index(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $products = $this->model->all();
        $success = $_SESSION['product_success'] ?? '';
        $error = $_SESSION['product_error'] ?? '';
        unset($_SESSION['product_success'], $_SESSION['product_error']);
        require __DIR__ . '/../Views/products/index.php';
    }

    public function form(?int $id = null): void
    {
        AuthMiddleware::requireRole(['admin']);
        $product = $id ? $this->model->find($id) : null;
        if ($id && !$product) {
            $_SESSION['product_error'] = 'Product not found.';
            $this->redirect('index.php?page=products');
        }
        $errors = $_SESSION['product_errors'] ?? [];
        $old = $_SESSION['product_old'] ?? [];
        unset($_SESSION['product_errors'], $_SESSION['product_old']);
        require __DIR__ . '/../Views/products/form.php';
    }

    public function save(?int $id = null): void
    {
        AuthMiddleware::requireRole(['admin']);
        $data = [
            'product_name' => trim($_POST['product_name'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'coverage_limit' => trim($_POST['coverage_limit'] ?? ''),
            'base_premium' => trim($_POST['base_premium'] ?? ''),
            'duration_months' => trim($_POST['duration_months'] ?? ''),
            'status' => trim($_POST['status'] ?? 'active'),
        ];
        $errors = [];
        if ($data['product_name'] === '' || strlen($data['product_name']) > 100) {
            $errors[] = 'Enter a product name of 1 to 100 characters.';
        }
        if ($data['description'] === '') {
            $errors[] = 'Enter a product description.';
        }
        foreach (['coverage_limit' => 'Coverage limit', 'base_premium' => 'Base premium'] as $key => $label) {
            if (!is_numeric($data[$key]) || (float) $data[$key] <= 0) {
                $errors[] = $label . ' must be greater than zero.';
            }
        }
        if (filter_var($data['duration_months'], FILTER_VALIDATE_INT) === false
            || (int) $data['duration_months'] < 1 || (int) $data['duration_months'] > 120) {
            $errors[] = 'Duration must be between 1 and 120 months.';
        }
        if (!in_array($data['status'], ['active', 'inactive'], true)) {
            $errors[] = 'Choose an active or inactive status.';
        }
        if ($errors) {
            $_SESSION['product_errors'] = $errors;
            $_SESSION['product_old'] = $data;
            $this->redirect($id ? 'index.php?page=edit-product&id=' . $id : 'index.php?page=create-product');
        }
        $data['coverage_limit'] = number_format((float) $data['coverage_limit'], 2, '.', '');
        $data['base_premium'] = number_format((float) $data['base_premium'], 2, '.', '');
        $data['duration_months'] = (int) $data['duration_months'];
        try {
            $this->model->save($data, $id);
            $_SESSION['product_success'] = $id ? 'Product updated.' : 'Product created.';
        } catch (PDOException $e) {
            error_log('Product save failed: ' . $e->getMessage());
            $_SESSION['product_errors'] = ['A product with this name may already exist.'];
            $_SESSION['product_old'] = $data;
            $this->redirect($id ? 'index.php?page=edit-product&id=' . $id : 'index.php?page=create-product');
        }
        $this->redirect('index.php?page=products');
    }

    public function setStatus(int $id, string $status): void
    {
        AuthMiddleware::requireRole(['admin']);
        if (!in_array($status, ['active', 'inactive'], true)) {
            $_SESSION['product_error'] = 'Choose a valid product status.';
        } elseif ($this->model->setStatus($id, $status)) {
            $_SESSION['product_success'] = $status === 'active' ? 'Product activated.' : 'Product deactivated.';
        } else {
            $_SESSION['product_error'] = 'Product not found or unchanged.';
        }
        $this->redirect('index.php?page=products');
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
