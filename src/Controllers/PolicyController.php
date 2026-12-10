<?php

require_once __DIR__ . '/../Models/Policy.php';

class PolicyController
{
    private Policy $policyModel;

    public function __construct()
    {
        $this->policyModel = new Policy();
    }

    public function purchase(): void
    {
        AuthMiddleware::requireRole(['client']);
        $plans = $this->policyModel->getProducts();
        require __DIR__ . '/../Views/policies/client_purchase.php';
    }

    public function storePurchase(): void
    {
        AuthMiddleware::requireRole(['client']);
        $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1
            || $this->policyModel->getActiveProductById((int) $productId) === false) {
            $_SESSION['policy_error'] = 'Select a valid insurance product.';
            header('Location: index.php?page=purchase-policy');
            exit;
        }

        try {
            $policyId = $this->policyModel->purchase(
                (int) $_SESSION['user_id'],
                (int) $productId
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['policy_error'] = 'Unable to complete the policy purchase. Please try again.';
            header('Location: index.php?page=purchase-policy');
            exit;
        }

        if ($policyId === false) {
            $_SESSION['policy_error'] = 'Unable to purchase policy.';
            header('Location: index.php?page=purchase-policy');
            exit;
        }

        header('Location: index.php?page=make-payment&id=' . $policyId);
        exit;
    }

    public function reviewPurchase(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $decision = $_POST['decision'] ?? '';
        if (!in_array($decision, ['approve', 'reject'], true)) {
            $_SESSION['policy_error'] = 'Choose approve or reject for this request.';
        } else {
            try {
                if ($this->policyModel->reviewPurchase($id, (int) $_SESSION['user_id'], $decision)) {
                    $_SESSION['policy_success'] = $decision === 'approve'
                        ? 'Policy request approved. The client can now submit the first premium installment.'
                        : 'Policy purchase request rejected.';
                } else {
                    $_SESSION['policy_error'] = 'Request not found or already reviewed.';
                }
            } catch (Throwable $e) {
                error_log('Policy review error: ' . $e->getMessage());
                $_SESSION['policy_error'] = 'Unable to review this policy request. Please try again.';
            }
        }
        header('Location: index.php?page=policies');
        exit;
    }

    // Display all policies
    public function index(): void
    {
        if (($_SESSION['role'] ?? '') === 'client') {
            $policies = $this->policyModel->getForUser(
                (int) ($_SESSION['user_id'] ?? 0)
            );
            $renewals = $this->policyModel->getRenewalsForUser((int) $_SESSION['user_id']);
            require __DIR__ . '/../Views/policies/client_index.php';
            return;
        }

        $keyword = trim($_GET['search'] ?? '');
        $policies = $this->policyModel->getAll();
        $initialSearchIds = $keyword === ''
            ? null
            : array_fill_keys(
                array_map('strval', $this->searchIds($keyword)),
                true
            );

        require __DIR__ . '/../Views/policies/index.php';
    }

    public function searchIds(string $keyword): array
    {
        $policies = $keyword === ''
            ? $this->policyModel->getAll()
            : $this->policyModel->search($keyword);

        return array_map(
            static fn(array $policy): int => (int) $policy['policy_id'],
            $policies
        );
    }

    // Display policy registration form
    public function create(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $clients = $this->policyModel->getClients();
        $products = $this->policyModel->getProductsForAdmin();

        require __DIR__ . '/../Views/policies/create.php';
    }

    // Save a new policy
    public function store(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $data = $this->getFormData();
        $errors = $this->validate($data);

        if (!empty($errors)) {
            $_SESSION['policy_errors'] = $errors;
            $_SESSION['policy_old'] = $data;

            $this->redirect('index.php?page=create-policy');
        }

        try {
            $data['admin_user_id'] = (int) $_SESSION['user_id'];
            $this->policyModel->create($data);

            $_SESSION['policy_success'] =
                'Policy created. The client can submit the first installment; coverage starts after verification.';

        } catch (InvalidArgumentException $e) {
            $_SESSION['policy_errors'] = ['product_id' => $e->getMessage()];
            $_SESSION['policy_old'] = $data;
            $this->redirect('index.php?page=create-policy');
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['policy_errors'] = [
                'database' =>
                    'Unable to register policy. Check the policy number and client information.'
            ];

            $_SESSION['policy_old'] = $data;

            $this->redirect('index.php?page=create-policy');
        }

        $this->redirect('index.php?page=policies');
    }

    // Display individual policy
    public function show(int $id): void
    {
        $policy = $this->policyModel->getById($id);

        if (!$policy) {
            $_SESSION['policy_error'] = 'Policy not found.';
            $this->redirect('index.php?page=policies');
        }

        require __DIR__ . '/../Views/policies/show.php';
    }

    
   // Display editing form
public function edit(int $id): void
{
    AuthMiddleware::requireRole(['admin']);
    $policy = $this->policyModel->getById($id);

    if (!$policy) {
        $_SESSION['policy_error'] = 'Policy not found.';
        $this->redirect('index.php?page=policies');
    }
    if (empty($policy['can_edit'])) {
        $_SESSION['policy_error'] = 'Only policies without payment history can be edited.';
        $this->redirect('index.php?page=policies');
    }

    $clients = $this->policyModel->getClients();
    $products = $this->policyModel->getProductsForAdmin();

    require __DIR__ . '/../Views/policies/edit.php';
}
    // Update policy
    public function update(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $policy = $this->policyModel->getById($id);

        if (!$policy) {
            $_SESSION['policy_error'] = 'Policy not found.';
            $this->redirect('index.php?page=policies');
        }
        if (empty($policy['can_edit'])) {
            $_SESSION['policy_error'] = 'Only policies without payment history can be edited.';
            $this->redirect('index.php?page=policies');
        }

        $data = $this->getFormData();
        $errors = $this->validate($data);

        if (!empty($errors)) {
            $_SESSION['policy_errors'] = $errors;
            $_SESSION['policy_old'] = $data;

            $this->redirect(
                'index.php?page=edit-policy&id=' . $id
            );
        }

        try {
            if (!$this->policyModel->update($id, $data)) {
                $_SESSION['policy_error'] = 'Only policies without payment history can be edited.';
                $this->redirect('index.php?page=policies');
            }

            $_SESSION['policy_success'] =
                'Policy updated successfully.';

        } catch (InvalidArgumentException $e) {
            $_SESSION['policy_errors'] = ['product_id' => $e->getMessage()];
            $_SESSION['policy_old'] = $data;
            $this->redirect('index.php?page=edit-policy&id=' . $id);
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['policy_error'] =
                'Unable to update policy. Check the policy number and client information.';

            $this->redirect(
                'index.php?page=edit-policy&id=' . $id
            );
        }

        $this->redirect('index.php?page=policies');
    }

    // Delete policy
    public function destroy(int $id): void
    {
        if (($_SESSION['role'] ?? '') === 'client') {
            AuthMiddleware::requireRole(['client']);
            try {
                if ($this->policyModel->deleteForClient(
                    $id,
                    (int) ($_SESSION['user_id'] ?? 0)
                )) {
                    $_SESSION['policy_success'] =
                        'Policy purchase removed. You can now choose a different product.';
                } else {
                    $_SESSION['policy_error'] =
                        'Policy not found or it does not belong to your account.';
                }
            } catch (DomainException $e) {
                $_SESSION['policy_error'] = $e->getMessage();
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $_SESSION['policy_error'] =
                    'Unable to remove this policy purchase. Please try again.';
            }

            $this->redirect('index.php?page=policies');
        }

        AuthMiddleware::requireRole(['admin']);
        $policy = $this->policyModel->getById($id);

        if (!$policy) {
            $_SESSION['policy_error'] = 'Policy not found.';
            $this->redirect('index.php?page=policies');
        }

        try {
            if (!$this->policyModel->delete($id)) {
                $_SESSION['policy_error'] = 'Policy not found.';
                $this->redirect('index.php?page=policies');
            }

            $_SESSION['policy_success'] =
                'Policy deleted successfully.';

        } catch (DomainException $e) {
            $_SESSION['policy_error'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $_SESSION['policy_error'] =
                'Unable to delete this policy because it is linked to other records.';
        }

        $this->redirect('index.php?page=policies');
    }

    // Collect submitted form data
    private function getFormData(): array
    {
        $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
        $product = $productId && $productId > 0
            ? $this->policyModel->getActiveProductById((int) $productId)
            : false;
        return [
            'client_id' => trim($_POST['client_id'] ?? ''),
            'product_id' => $product ? (int) $product['product_id'] : trim($_POST['product_id'] ?? ''),
        ];
    }

    // Validate policy information
    private function validate(array $data): array
    {
        $errors = [];

        if (
            $data['client_id'] === '' ||
            filter_var($data['client_id'], FILTER_VALIDATE_INT) === false ||
            (int) $data['client_id'] < 1
        ) {
            $errors['client_id'] = 'Please select a valid client.';
        } elseif (!$this->policyModel->clientExists((int) $data['client_id'])) {
            $errors['client_id'] = 'The selected client account is not available.';
        }

        if (filter_var($data['product_id'], FILTER_VALIDATE_INT) === false
            || (int) $data['product_id'] < 1
            || $this->policyModel->getActiveProductById((int) $data['product_id']) === false) {
            $errors['product_id'] = 'Choose an active insurance product from the catalogue.';
        }

        return $errors;
    }

    public function requestRenewal(int $policyId): void
    {
        AuthMiddleware::requireRole(['client']);
        try {
            if ($this->policyModel->requestRenewal($this->sessionUserId(), $policyId)) {
                $_SESSION['policy_success'] = 'Renewal request submitted for administrator review.';
            } else {
                $_SESSION['policy_error'] = 'This policy is not eligible for renewal or already has an open renewal request.';
            }
        } catch (Throwable $e) {
            error_log('Policy renewal request error: ' . $e->getMessage());
            $_SESSION['policy_error'] = 'Unable to submit the renewal request. Please try again.';
        }
        $this->redirect('index.php?page=policies');
    }

    public function renewals(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $renewals = $this->policyModel->getRenewalsForAdmin();
        require __DIR__ . '/../Views/policies/renewals.php';
    }

    public function reviewRenewal(int $renewalId): void
    {
        AuthMiddleware::requireRole(['admin']);
        $decision = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
        $reason = is_string($_POST['rejection_reason'] ?? null)
            ? trim($_POST['rejection_reason'])
            : '';
        if (!in_array($decision, ['approve', 'reject'], true)
            || ($decision === 'reject' && $reason === '')) {
            $_SESSION['policy_error'] = 'Choose a decision and provide a reason when rejecting a renewal.';
        } else {
            try {
                if ($this->policyModel->reviewRenewal(
                    $renewalId,
                    $this->sessionUserId(),
                    $decision,
                    $reason
                )) {
                    $_SESSION['policy_success'] = $decision === 'approve'
                        ? 'Renewal approved. The client can submit installments to activate it.'
                        : 'Renewal request rejected.';
                } else {
                    $_SESSION['policy_error'] = 'Renewal not found or already reviewed.';
                }
            } catch (Throwable $e) {
                error_log('Policy renewal review error: ' . $e->getMessage());
                $_SESSION['policy_error'] = 'Unable to review this renewal. Please try again.';
            }
        }
        $this->redirect('index.php?page=renewals');
    }

    private function sessionUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    // Redirect helper
    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
