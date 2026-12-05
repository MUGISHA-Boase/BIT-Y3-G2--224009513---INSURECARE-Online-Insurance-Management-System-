<?php

require_once __DIR__ . '/../Models/Payment.php';

class PaymentController
{
    private Payment $paymentModel;

    public function __construct()
    {
        $this->paymentModel = new Payment();
    }

    public function index(): void
    {
        $role = $_SESSION['role'] ?? '';
        $payments = $role === 'admin'
            ? $this->paymentModel->getAll()
            : $this->paymentModel->getForUser((int) ($_SESSION['user_id'] ?? 0));
        $paymentMethods = Payment::METHODS;
        $paymentOverview = $role === 'admin'
            ? $this->paymentModel->getPaymentOverview()
            : $this->paymentModel->getPaymentOverview((int) ($_SESSION['user_id'] ?? 0));
        require __DIR__ . '/../Views/payments/index.php';
    }

    public function create(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $policies = $this->paymentModel->getPolicies();
        $paymentMethods = Payment::METHODS;
        require __DIR__ . '/../Views/payments/create.php';
    }

    public function createForClient(int $policyId): void
    {
        AuthMiddleware::requireRole(['client']);
        $context = $this->paymentModel->getClientPaymentContext(
            $policyId,
            (int) $_SESSION['user_id']
        );
        if (!$context) {
            http_response_code(404);
            exit('Policy not found.');
        }

        $paymentMethods = Payment::METHODS;
        $maxInstallments = $context['max_installments'] ?? Payment::MAX_INSTALLMENTS;
        $success = $_SESSION['payment_success'] ?? '';
        $error = $_SESSION['client_payment_error'] ?? '';
        $old = $_SESSION['client_payment_old'] ?? [];
        $successPaymentId = (int) ($_SESSION['payment_success_id'] ?? 0);
        unset(
            $_SESSION['payment_success'],
            $_SESSION['client_payment_error'],
            $_SESSION['client_payment_old'],
            $_SESSION['payment_success_id']
        );
        require __DIR__ . '/../Views/payments/client_create.php';
    }

    public function createForRenewal(int $renewalId): void
    {
        AuthMiddleware::requireRole(['client']);
        $context = $this->paymentModel->getClientRenewalPaymentContext(
            $renewalId,
            (int) $_SESSION['user_id']
        );
        if (!$context) {
            http_response_code(404);
            exit('Renewal request not found.');
        }

        $paymentMethods = Payment::METHODS;
        $maxInstallments = $context['max_installments'] ?? Payment::MAX_INSTALLMENTS;
        $success = $_SESSION['payment_success'] ?? '';
        $error = $_SESSION['client_payment_error'] ?? '';
        $old = $_SESSION['client_payment_old'] ?? [];
        $successPaymentId = (int) ($_SESSION['payment_success_id'] ?? 0);
        unset(
            $_SESSION['payment_success'],
            $_SESSION['client_payment_error'],
            $_SESSION['client_payment_old'],
            $_SESSION['payment_success_id']
        );
        require __DIR__ . '/../Views/payments/client_create.php';
    }

    public function submitForClient(): void
    {
        AuthMiddleware::requireRole(['client']);
        $policyId = $this->postInt($_POST, 'policy_id');
        $renewalId = $this->postInt($_POST, 'renewal_id');
        if ($policyId < 1) {
            $_SESSION['payment_error'] = 'Choose a valid policy.';
            header('Location: index.php?page=payments');
            exit;
        }
        if (!verifyCsrfToken()) {
            $_SESSION['payment_error'] = 'Your session expired. Please try again.';
            header('Location: index.php?page=payments');
            exit;
        }

        $proof = null;
        try {
            $proof = $this->storePaymentProof();
            $paymentId = $this->paymentModel->submitClientInstallment(
                (int) $_SESSION['user_id'],
                $policyId,
                $this->postInt($_POST, 'installment_count'),
                $this->postString($_POST, 'method'),
                $this->postString($_POST, 'payment_details'),
                $this->postString($_POST, 'reference'),
                $proof,
                $renewalId > 0 ? $renewalId : null
            );
            $_SESSION['payment_success'] = 'Payment proof received. Your installment is awaiting administrator verification.';
            $_SESSION['payment_success_id'] = $paymentId;
            unset($_SESSION['client_payment_old']);
        } catch (InvalidArgumentException $e) {
            if ($proof !== null) {
                $this->removePaymentProof($proof['stored_name']);
            }
            $_SESSION['client_payment_error'] = $e->getMessage();
            $_SESSION['client_payment_old'] = $this->paymentFormValues($_POST);
        } catch (PDOException $e) {
            if ($proof !== null) {
                $this->removePaymentProof($proof['stored_name']);
            }
            error_log($e->getMessage());
            $_SESSION['client_payment_error'] = 'Unable to submit payment proof. Please try again.';
            $_SESSION['client_payment_old'] = $this->paymentFormValues($_POST);
        } catch (RuntimeException $e) {
            if ($proof !== null) {
                $this->removePaymentProof($proof['stored_name']);
            }
            $_SESSION['client_payment_error'] = $e->getMessage();
            $_SESSION['client_payment_old'] = $this->paymentFormValues($_POST);
        }

        header('Location: index.php?page=' . ($renewalId > 0 ? 'make-renewal-payment&id=' . $renewalId : 'make-payment&id=' . $policyId));
        exit;
    }

    public function reviewClientPayment(int $paymentId): void
    {
        AuthMiddleware::requireRole(['admin']);
        if (!verifyCsrfToken()) {
            $_SESSION['payment_error'] = 'Your session expired. Please try again.';
            header('Location: index.php?page=payments');
            exit;
        }

        $decision = $this->postString($_POST, 'decision');
        $reason = $this->postString($_POST, 'rejection_reason');
        if ($decision === 'rejected' && $reason === '') {
            $_SESSION['payment_error'] = 'Provide a reason when rejecting a payment.';
        } else {
            try {
                if ($this->paymentModel->review(
                    $paymentId,
                    (int) $_SESSION['user_id'],
                    $decision,
                    $reason
                )) {
                    $_SESSION['payment_success'] = $decision === 'paid'
                        ? 'Payment approved.'
                        : 'Payment rejected.';
                } else {
                    $_SESSION['payment_error'] = 'Payment not found or it has already been reviewed.';
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $_SESSION['payment_error'] = 'Unable to update this payment. Please try again.';
            }
        }

        header('Location: index.php?page=payments');
        exit;
    }

    public function downloadProof(int $paymentId): void
    {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['admin', 'client'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        $userId = $role === 'client' ? (int) $_SESSION['user_id'] : null;
        $payment = $this->paymentModel->getAccessiblePayment($paymentId, $userId);
        if (!$payment || empty($payment['proof_stored_name'])) {
            http_response_code(404);
            exit('Payment proof not found.');
        }

        $path = $this->storedProofPath($payment['proof_stored_name']);
        $downloadName = $this->safeDownloadName($payment['proof_original_name'] ?: 'payment-proof');
        header('Content-Type: ' . $payment['proof_mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="payment-proof"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function downloadReceipt(int $paymentId): void
    {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['admin', 'client'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        $userId = $role === 'client' ? (int) $_SESSION['user_id'] : null;
        $payment = $this->paymentModel->getAccessiblePayment($paymentId, $userId);
        if (!$payment || $payment['status'] !== 'paid') {
            http_response_code(404);
            exit('Approved receipt not found.');
        }

        $lines = [
            'INSURECARE PAYMENT RECEIPT',
            'Receipt: PAY-' . (int) $payment['payment_id'],
            'Status: Approved',
            'Client: ' . $payment['full_name'],
            'Policy: ' . $payment['policy_type'],
            'Amount: RWF ' . number_format((float) $payment['amount'], 2),
            'Payment date: ' . $payment['payment_date'],
            'Payment method: ' . $payment['method'],
            'Reference: ' . ($payment['reference'] ?: 'N/A'),
            'Installment: ' . (!empty($payment['installment_number'])
                ? $payment['installment_number'] . ' of ' . $payment['installments_total']
                : 'N/A'),
            'Reviewed by: ' . ($payment['reviewer_name'] ?: 'Administrator'),
            'Approved at: ' . ($payment['reviewed_at'] ?: 'N/A')
        ];

        header('Content-Type: text/plain; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="payment-receipt-' . (int) $paymentId . '.txt"');
        echo implode("\r\n", $lines);
        exit;
    }

    public function downloadReport(): void
    {
        AuthMiddleware::requireRole(['admin']);
        $rows = $this->paymentModel->getReportRows();
        header('Content-Type: text/csv; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="insurecare-payment-report-' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('Unable to generate the payment report.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, [
            'Payment ID', 'Reference', 'Client', 'Policy', 'Amount RWF',
            'Payment Date', 'Due Date', 'Method', 'Status', 'Installment',
            'Reviewed At', 'Reviewed By'
        ]);
        foreach ($rows as $row) {
            $installment = !empty($row['installment_number'])
                ? $row['installment_number'] . ' of ' . $row['installments_total']
                : '';
            fputcsv($output, array_map([$this, 'safeCsvValue'], [
                $row['payment_id'],
                $row['reference'],
                $row['full_name'],
                $row['policy_type'],
                number_format((float) $row['amount'], 2, '.', ''),
                $row['payment_date'],
                $row['due_date'],
                $row['method'],
                $row['status'],
                $installment,
                $row['reviewed_at'],
                $row['reviewer_name']
            ]));
        }
        fclose($output);
        exit;
    }

    public function store(): void
    {
        AuthMiddleware::requireRole(['admin']);
        if (!verifyCsrfToken()) {
            http_response_code(403);
            exit('Invalid form token. Please reload the page and try again.');
        }

        $data = [
            'policy_id' => $this->postInt($_POST, 'policy_id'),
            'amount' => $this->postString($_POST, 'amount'),
            'payment_date' => $this->postString($_POST, 'payment_date') ?: date('Y-m-d'),
            'method' => $this->postString($_POST, 'method'),
            'status' => 'paid',
            'reference' => $this->postString($_POST, 'reference')
        ];

        $errors = [];
        if ($data['policy_id'] < 1) {
            $errors[] = 'Select a valid policy.';
        }
        if (!is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
            $errors[] = 'Enter a valid payment amount.';
        }
        if (!in_array($data['method'], Payment::METHODS, true)) {
            $errors[] = 'Select a payment method.';
        }
        if ($errors) {
            $_SESSION['payment_errors'] = $errors;
            $_SESSION['payment_old'] = $data;
            header('Location: index.php?page=create-payment');
            exit;
        }

        try {
            $this->paymentModel->create($data);
            $_SESSION['payment_success'] = 'Payment recorded successfully.';
        } catch (InvalidArgumentException $e) {
            $_SESSION['payment_error'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['payment_error'] = 'Unable to record the payment.';
        }

        header('Location: index.php?page=payments');
        exit;
    }

    private function storePaymentProof(): array
    {
        $upload = $_FILES['proof'] ?? null;
        if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Upload proof of payment to continue.');
        }
        if ((int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The payment proof could not be uploaded.');
        }

        $temporaryPath = (string) ($upload['tmp_name'] ?? '');
        if (!is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('The payment proof upload is invalid.');
        }
        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Payment proof must be smaller than 5 MB.');
        }

        $originalName = basename(str_replace('\\', '/', (string) ($upload['name'] ?? '')));
        $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?? '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $allowed = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png']
        ];
        if (
            $originalName === ''
            || strlen($originalName) > 255
            || !isset($allowed[$mimeType])
            || !in_array($extension, $allowed[$mimeType], true)
        ) {
            throw new InvalidArgumentException('Payment proof must be a PDF, JPG, or PNG file.');
        }

        $storedExtension = $mimeType === 'image/jpeg' ? 'jpg' : $extension;
        $storedName = bin2hex(random_bytes(16)) . '.' . $storedExtension;
        $directory = $this->proofDirectory();
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create secure payment proof storage.');
        }
        if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $storedName)) {
            throw new RuntimeException('Unable to store payment proof securely.');
        }

        return [
            'stored_name' => $storedName,
            'original_name' => $originalName,
            'mime_type' => $mimeType
        ];
    }

    private function removePaymentProof(string $storedName): void
    {
        if (!preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $storedName)) {
            return;
        }
        $path = $this->proofDirectory() . DIRECTORY_SEPARATOR . $storedName;
        if (is_file($path) && !unlink($path)) {
            error_log('Unable to remove a payment proof upload after a failed submission.');
        }
    }

    private function storedProofPath(string $storedName): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $storedName)) {
            error_log('Payment proof has an invalid stored path.');
            http_response_code(404);
            exit('Payment proof not found.');
        }

        $directory = realpath($this->proofDirectory());
        $path = $directory === false ? false : realpath($directory . DIRECTORY_SEPARATOR . $storedName);
        if ($directory === false || $path === false || dirname($path) !== $directory || !is_file($path)) {
            error_log('Payment proof is missing from private storage.');
            http_response_code(404);
            exit('Payment proof not found.');
        }
        return $path;
    }

    private function proofDirectory(): string
    {
        return dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'payment-proofs';
    }

    private function safeDownloadName(string $name): string
    {
        return str_replace(
            ["\r", "\n", '"', '\\'],
            ['', '', '_', '_'],
            basename(str_replace('\\', '/', $name))
        );
    }

    private function safeCsvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');
        if ($value !== '' && preg_match('/\A[=+\-@]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    private function postString(array $data, string $key): string
    {
        return isset($data[$key]) && is_string($data[$key])
            ? trim($data[$key])
            : '';
    }

    private function postInt(array $data, string $key): int
    {
        if (!isset($data[$key]) || !is_scalar($data[$key])) {
            return 0;
        }
        $value = filter_var((string) $data[$key], FILTER_VALIDATE_INT);
        return $value === false ? 0 : $value;
    }

    private function paymentFormValues(array $data): array
    {
        return [
            'installment_count' => $this->postString($data, 'installment_count'),
            'method' => $this->postString($data, 'method'),
            'payment_details' => $this->postString($data, 'payment_details'),
            'reference' => $this->postString($data, 'reference')
        ];
    }
}
