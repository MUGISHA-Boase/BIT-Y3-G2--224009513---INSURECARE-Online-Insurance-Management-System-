<?php

require_once __DIR__ . '/../Models/Claim.php';

class ClaimController
{
    private Claim $claimModel;

    public function __construct()
    {
        $this->claimModel = new Claim();
    }

    // Display all claims
    public function index(): void
    {
        if (($_SESSION['role'] ?? '') === 'client') {
            $claims = $this->claimModel->getForUser(
                (int) ($_SESSION['user_id'] ?? 0)
            );
            require __DIR__ . '/../Views/claims/client_index.php';
            return;
        }

        $search = trim($_GET['search'] ?? '');
        $claims = $this->claimModel->getAll();
        $initialSearchIds = $search === ''
            ? null
            : array_fill_keys(
                array_map('strval', $this->searchIds($search)),
                true
            );

        require __DIR__ . '/../Views/claims/index.php';
    }

    public function searchIds(string $keyword): array
    {
        return $this->claimModel->searchIds($keyword);
    }

    // Show registration form
    public function create(): void
    {
        $isClient = ($_SESSION['role'] ?? '') === 'client';
        $userId = $isClient ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $policies = $this->claimModel->getEligiblePolicies($userId);

        if ($isClient) {
            require __DIR__ . '/../Views/claims/client_create.php';
            return;
        }

        require __DIR__ . '/../Views/claims/create.php';
    }

    // Store new claim
    public function store(): void
    {
        $policyId = (int) ($_POST['policy_id'] ?? 0);
        $claimDate = trim($_POST['claim_date'] ?? date('Y-m-d'));
        $description = trim($_POST['description'] ?? '');
        $claimedAmount = trim($_POST['claimed_amount'] ?? '');
        $isClient = ($_SESSION['role'] ?? '') === 'client';
        $userId = $isClient ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $errors = [];

        $date = DateTime::createFromFormat('Y-m-d', $claimDate);
        $validClaimDate = $date && $date->format('Y-m-d') === $claimDate;
        if (!$validClaimDate) {
            $errors[] = 'Please provide a valid claim date.';
        } elseif ($claimDate > date('Y-m-d')) {
            $errors[] = 'Claim date cannot be in the future.';
        }

        if ($validClaimDate && $claimDate <= date('Y-m-d')) {
            $eligiblePolicy = $this->claimModel->getPolicyCoveringIncident(
                $policyId,
                $claimDate,
                $userId
            );
            if (!$eligiblePolicy) {
                $errors[] = 'The selected policy must cover the incident date and belong to your account.';
            } elseif (is_numeric($claimedAmount)
                && (float) $claimedAmount > (float) $eligiblePolicy['coverage_amount']) {
                $errors[] = 'Claimed amount cannot exceed the policy coverage limit.';
            }
        }

        if ($description === '') {
            $errors[] = 'Claim description is required.';
        }

        if (!is_numeric($claimedAmount) || $claimedAmount <= 0) {
            $errors[] = 'Please enter a valid claimed amount.';
        }

        if (!empty($errors)) {
            $_SESSION['claim_errors'] = $errors;
            $_SESSION['claim_old'] = $_POST;

            header('Location: index.php?page=create-claim');
            exit;
        }

        $data = [
            'policy_id' => $policyId,
            'claim_date' => $claimDate,
            'description' => $description,
            'amount' => $claimedAmount
        ];

        $documents = [];
        try {
            $documents = $this->storeUploadedDocuments();
            $this->claimModel->create(
                $data,
                $documents,
                (int) ($_SESSION['user_id'] ?? 0),
                $userId
            );
        } catch (InvalidArgumentException $e) {
            $this->removeStoredDocuments($documents);
            $_SESSION['claim_errors'] = [$e->getMessage()];
            $_SESSION['claim_old'] = $_POST;
            header('Location: index.php?page=create-claim');
            exit;
        } catch (PDOException $e) {
            $this->removeStoredDocuments($documents);
            error_log($e->getMessage());
            $_SESSION['claim_errors'] = ['Unable to save the claim and its supporting documents.'];
            header('Location: index.php?page=create-claim');
            exit;
        } catch (RuntimeException $e) {
            $this->removeStoredDocuments($documents);
            error_log($e->getMessage());
            $_SESSION['claim_errors'] = ['Unable to store the supporting documents.'];
            header('Location: index.php?page=create-claim');
            exit;
        }

        $_SESSION['claim_success'] = 'Claim submitted and is awaiting review.';
        header('Location: index.php?page=claims');
        exit;
    }

    // Display individual claim
    public function show(int $id): void
    {
        $isClient = ($_SESSION['role'] ?? '') === 'client';
        $claim = $isClient
            ? $this->claimModel->getByIdForUser(
                $id,
                (int) ($_SESSION['user_id'] ?? 0)
            )
            : $this->claimModel->getById($id);

        if (!$claim) {
            header('Location: index.php?page=claims');
            exit;
        }

        $documents = $this->claimModel->getDocumentsForClaim($id);
        $settlements = $this->claimModel->getSettlementsForClaim($id);
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        $canRecordSettlement = $isAdmin
            && $claim['status'] === 'approved'
            && (float) $claim['remaining_settlement'] > 0;
        require __DIR__ . '/../Views/claims/show.php';
    }

    // Show edit form
    public function edit(int $id): void
    {
        $claim = $this->claimModel->getById($id);

        if (!$claim || $claim['status'] !== 'pending') {
            header('Location: index.php?page=claims');
            exit;
        }

        $policies = $this->claimModel->getEligiblePolicies();

        require __DIR__ . '/../Views/claims/edit.php';
    }

    // Update claim
    public function update(int $id): void
    {
        $claim = $this->claimModel->getById($id);

        if (!$claim || $claim['status'] !== 'pending') {
            header('Location: index.php?page=claims');
            exit;
        }

        $policyId = (int) ($_POST['policy_id'] ?? 0);
        $claimDate = trim($_POST['claim_date'] ?? $claim['claim_date']);
        $description = trim($_POST['description'] ?? '');
        $claimedAmount = trim($_POST['claimed_amount'] ?? '');

        $errors = [];

        $date = DateTime::createFromFormat('Y-m-d', $claimDate);
        $validClaimDate = $date && $date->format('Y-m-d') === $claimDate;
        if (!$validClaimDate) {
            $errors[] = 'Please provide a valid claim date.';
        } elseif ($claimDate > date('Y-m-d')) {
            $errors[] = 'Claim date cannot be in the future.';
        }

        if ($validClaimDate && $claimDate <= date('Y-m-d')) {
            $eligiblePolicy = $this->claimModel->getPolicyCoveringIncident(
                $policyId,
                $claimDate
            );
            if (!$eligiblePolicy) {
                $errors[] = 'The selected policy must cover the incident date.';
            } elseif (is_numeric($claimedAmount)
                && (float) $claimedAmount > (float) $eligiblePolicy['coverage_amount']) {
                $errors[] = 'Claimed amount cannot exceed the policy coverage limit.';
            }
        }

        if ($description === '') {
            $errors[] = 'Claim description is required.';
        }

        if (!is_numeric($claimedAmount) || $claimedAmount <= 0) {
            $errors[] = 'Please enter a valid claimed amount.';
        }

        if (!empty($errors)) {
            $_SESSION['claim_errors'] = $errors;
            $_SESSION['claim_old'] = $_POST;

            header("Location: index.php?page=edit-claim&id=$id");
            exit;
        }

        $data = [
            'policy_id' => $policyId,
            'claim_date' => $claimDate,
            'description' => $description,
            'amount' => $claimedAmount
        ];

        try {
            if ($this->claimModel->update($id, $data)) {
                $_SESSION['claim_success'] = 'Claim updated successfully.';
            } else {
                $_SESSION['claim_error'] = 'Unable to update claim.';
            }
        } catch (InvalidArgumentException $e) {
            $_SESSION['claim_errors'] = [$e->getMessage()];
            $_SESSION['claim_old'] = $_POST;
            header('Location: index.php?page=edit-claim&id=' . $id);
            exit;
        } catch (PDOException $e) {
            error_log('Claim update failed: ' . $e->getMessage());
            $_SESSION['claim_error'] = 'Unable to update claim.';
        }

        header('Location: index.php?page=claims');
        exit;
    }

    // Approve or reject claim
    public function process(int $id): void
    {
        $status = $_POST['status'] ?? '';
        $rejectionReason = trim($_POST['rejection_reason'] ?? '');
        $approvedAmountRaw = trim($_POST['approved_amount'] ?? '');
        $approvedAmount = null;

        // The login session must provide the authenticated user ID.
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            $_SESSION['claim_error'] = 'Unable to identify the processing user.';
            header('Location: index.php?page=claims');
            exit;
        }

        if (!in_array($status, ['under_review', 'approved', 'rejected'], true)) {
            $_SESSION['claim_error'] = 'Invalid claim decision.';
            header('Location: index.php?page=claims');
            exit;
        }

        if ($status === 'rejected' && $rejectionReason === '') {
            $_SESSION['claim_error'] = 'A rejection reason is required.';
            header('Location: index.php?page=view-claim&id=' . $id);
            exit;
        }

        if ($status === 'rejected' && strlen($rejectionReason) > 2000) {
            $_SESSION['claim_error'] = 'The rejection reason cannot exceed 2,000 characters.';
            header('Location: index.php?page=view-claim&id=' . $id);
            exit;
        }

        if ($status === 'approved') {
            $claim = $this->claimModel->getById($id);
            if (!is_numeric($approvedAmountRaw)
                || (float) $approvedAmountRaw <= 0
                || !$claim
                || (float) $approvedAmountRaw > (float) $claim['amount']
                || (float) $approvedAmountRaw > (float) $claim['coverage_amount']) {
                $_SESSION['claim_error'] = 'Approved compensation must be greater than zero and no more than the claimed amount or policy coverage limit.';
                header('Location: index.php?page=view-claim&id=' . $id);
                exit;
            }
            $approvedAmount = (float) $approvedAmountRaw;
        }

        try {
            $processed = $this->claimModel->process(
                $id,
                $status,
                (int) $userId,
                $rejectionReason,
                $approvedAmount
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['claim_error'] = 'Unable to save the decision and notify the client.';
            header('Location: index.php?page=claims');
            exit;
        }

        if ($processed) {
            $_SESSION['claim_success'] = $status === 'under_review'
                ? 'Claim marked as under review.'
                : 'Claim ' . $status . ' successfully.';
        } else {
            $_SESSION['claim_error'] = 'Unable to process this claim. Confirm it is still pending review and its policy covered the incident date.';
        }

        header('Location: index.php?page=claims');
        exit;
    }

    // Delete pending claim
    public function destroy(int $id): void
    {
        $documents = $this->claimModel->getDocumentsForClaim($id);
        try {
            if ($this->claimModel->delete($id)) {
                $this->removeStoredDocuments($documents);
                $_SESSION['claim_success'] = 'Claim deleted successfully.';
            } else {
                $_SESSION['claim_error'] = 'Claim was not deleted. Only pending claims can be deleted.';
            }
        } catch (PDOException $e) {
            error_log('Claim deletion failed: ' . $e->getMessage());
            $_SESSION['claim_error'] = 'Unable to delete claim.';
        }

        header('Location: index.php?page=claims');
        exit;
    }

    public function settle(int $id): void
    {
        AuthMiddleware::requireRole(['admin']);
        $amount = $_POST['settlement_amount'] ?? '';
        $paymentDate = $_POST['payment_date'] ?? '';
        $method = $_POST['method'] ?? '';
        $reference = $_POST['reference'] ?? '';
        if (!is_string($amount) || !is_numeric($amount)
            || !is_string($paymentDate) || !is_string($method) || !is_string($reference)) {
            $_SESSION['claim_error'] = 'Enter valid settlement details.';
            $this->redirectToClaim($id);
        }

        try {
            $this->claimModel->recordSettlement(
                $id,
                (int) ($_SESSION['user_id'] ?? 0),
                (float) $amount,
                trim($paymentDate),
                trim($method),
                trim($reference)
            );
            $_SESSION['claim_success'] = 'Claim settlement recorded.';
        } catch (InvalidArgumentException $e) {
            $_SESSION['claim_error'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Claim settlement failed: ' . $e->getMessage());
            $_SESSION['claim_error'] = 'Unable to record the claim settlement.';
        }
        $this->redirectToClaim($id);
    }

    private function redirectToClaim(int $id): void
    {
        header('Location: index.php?page=view-claim&id=' . $id);
        exit;
    }

    public function downloadDocument(int $documentId): void
    {
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['admin', 'client'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        $userId = $role === 'client'
            ? (int) ($_SESSION['user_id'] ?? 0)
            : null;
        $document = $this->claimModel->getDocumentForUser($documentId, $userId);

        if (!$document) {
            http_response_code(404);
            exit('Document not found.');
        }

        $storageDirectory = realpath($this->documentDirectory());
        $storedName = $document['stored_name'];
        if (
            $storageDirectory === false
            || !preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $storedName)
        ) {
            error_log('Claim document has an invalid stored path.');
            http_response_code(404);
            exit('Document not found.');
        }

        $path = realpath($storageDirectory . DIRECTORY_SEPARATOR . $storedName);
        if ($path === false || dirname($path) !== $storageDirectory || !is_file($path)) {
            error_log('Claim document file is missing from private storage.');
            http_response_code(404);
            exit('Document not found.');
        }

        $downloadName = str_replace(
            ["\r", "\n", '"', '\\'],
            ['', '', '_', '_'],
            basename(str_replace('\\', '/', $document['original_name']))
        );
        header('Content-Type: ' . $document['mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header(
            'Content-Disposition: attachment; filename="claim-document"; filename*=UTF-8\'\''
            . rawurlencode($downloadName)
        );
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    private function storeUploadedDocuments(): array
    {
        $uploads = $_FILES['supporting_documents'] ?? null;
        if ($uploads === null) {
            return [];
        }

        foreach (['name', 'tmp_name', 'error', 'size'] as $key) {
            if (!isset($uploads[$key]) || !is_array($uploads[$key])) {
                throw new InvalidArgumentException('The uploaded document data is invalid.');
            }
        }

        if (count($uploads['name']) > 5) {
            throw new InvalidArgumentException('You can attach up to five supporting documents.');
        }

        $extensionsByMime = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png']
        ];
        $storedDocuments = [];

        try {
            foreach ($uploads['name'] as $index => $submittedName) {
                $uploadError = (int) ($uploads['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                if ($uploadError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($uploadError !== UPLOAD_ERR_OK) {
                    throw new InvalidArgumentException('A supporting document could not be uploaded.');
                }

                $temporaryPath = $uploads['tmp_name'][$index] ?? '';
                if (!is_uploaded_file($temporaryPath)) {
                    throw new InvalidArgumentException('A supporting document upload was invalid.');
                }

                $fileSize = filesize($temporaryPath);
                if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Each supporting document must be smaller than 5 MB.');
                }

                $originalName = basename(str_replace('\\', '/', (string) $submittedName));
                $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?? '';
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
                if (
                    $originalName === ''
                    || strlen($originalName) > 255
                    || !isset($extensionsByMime[$mimeType])
                    || !in_array($extension, $extensionsByMime[$mimeType], true)
                ) {
                    throw new InvalidArgumentException('Supporting documents must be PDF, JPG, or PNG files.');
                }

                $storedExtension = $mimeType === 'image/jpeg' ? 'jpg' : $extension;
                $storedName = bin2hex(random_bytes(16)) . '.' . $storedExtension;
                $directory = $this->documentDirectory();
                if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                    throw new RuntimeException('Unable to create private claim document storage.');
                }

                $destination = $directory . DIRECTORY_SEPARATOR . $storedName;
                if (!move_uploaded_file($temporaryPath, $destination)) {
                    throw new RuntimeException('Unable to move an uploaded claim document into storage.');
                }

                $storedDocuments[] = [
                    'original_name' => $originalName,
                    'stored_name' => $storedName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize
                ];
            }
        } catch (Throwable $e) {
            $this->removeStoredDocuments($storedDocuments);
            throw $e;
        }

        return $storedDocuments;
    }

    private function removeStoredDocuments(array $documents): void
    {
        $directory = $this->documentDirectory();
        foreach ($documents as $document) {
            $storedName = $document['stored_name'] ?? '';
            if (!preg_match('/\A[a-f0-9]{32}\.(pdf|jpg|png)\z/', $storedName)) {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $storedName;
            if (is_file($path) && !unlink($path)) {
                error_log('Unable to remove a stored claim document.');
            }
        }
    }

    private function documentDirectory(): string
    {
        return dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'claim-documents';
    }
}
