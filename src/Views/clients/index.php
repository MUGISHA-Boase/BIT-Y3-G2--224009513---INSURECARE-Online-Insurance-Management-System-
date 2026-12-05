
<?php

/**
 * @var array<int, array<string, mixed>>|null $clients
 */

// Ensure the client collection is always an array.
$clients = $clients ?? [];
$initialSearchIds = $initialSearchIds ?? null;
$searchTerm = trim($_GET['search'] ?? '');

 /**
  * Escape output safely.
  *
  * @param mixed $value
  * @return string
  */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$success = $_SESSION['client_success'] ?? '';
$error = $_SESSION['client_error'] ?? '';

unset($_SESSION['client_success'], $_SESSION['client_error']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Client Management | InsureCare</title>

    <link rel="stylesheet" href="assets/css/style.css?v=inline-support-20261204">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=dashboard-polish-20261205">
    <link rel="stylesheet" href="assets/css/clients.css?v=controls-20261204">
</head>

<body>

<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="clients-container">

    <header class="clients-header">
        <div>
            <h1>Client Management</h1>
            <p>Manage clients and their linked portal accounts.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Dashboard
        </a>
    </header>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="clients-toolbar">

        <form method="GET" action="index.php" class="search-form"
              data-search-url="index.php?page=api-search"
              data-search-type="clients"
              data-search-label="clients"
              data-search-empty-message="No clients found.">

            <input type="hidden" name="page" value="clients">

            <input
                type="search"
                name="search"
                placeholder="Search by name, national ID, email or phone..."
                value="<?= e($_GET['search'] ?? '') ?>"
            >

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="index.php?page=clients" class="btn btn-secondary">
                Clear
            </a>
            <span data-search-status role="status" aria-live="polite"></span>

        </form>

        <a href="index.php?page=create-client" class="btn btn-primary">
            + Register New Client
        </a>

    </section>

    <section class="clients-table-section">

        <div class="section-heading">
            <h2>Registered Clients</h2>
            <span>Total: <?= count($clients) ?> | Sorted by name (A-Z)</span>
        </div>

        <div class="table-responsive">

            <table class="clients-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Client Name</th>
                        <th>National ID</th>
                        <th>Login Email</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($clients)): ?>

                    <?php $rowNumber = 1; ?>
                    <?php foreach ($clients as $client): ?>

                        <tr
                            data-search-id="<?= (int) $client['client_id'] ?>"
                            <?= $initialSearchIds !== null && !isset($initialSearchIds[(string) $client['client_id']]) ? 'hidden' : '' ?>
                        >
                            <td><?= $rowNumber++ ?></td>
                            <td><?= e($client['full_name']) ?></td>
                            <td><?= e($client['national_id']) ?></td>
                            <td><?= e($client['email'] ?? 'N/A') ?></td>
                            <td><?= e($client['phone']) ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a
                                        href="index.php?page=view-client&id=<?= (int) $client['client_id'] ?>"
                                        class="btn btn-view action-icon"
                                        aria-label="View client"
                                        title="View client"
                                        data-tooltip="View client">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </a>

                                    <a
                                        href="index.php?page=edit-client&id=<?= (int) $client['client_id'] ?>"
                                        class="btn btn-edit action-icon"
                                        aria-label="Edit client"
                                        title="Edit client"
                                        data-tooltip="Edit client">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
                                        </svg>
                                    </a>

                                    <form
                                        method="POST"
                                        action="index.php?page=delete-client"
                                        class="delete-form"
                                        onsubmit="return confirm('Are you sure you want to delete this client?');">

                                        <?= csrfField() ?>
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $client['client_id'] ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-delete action-icon"
                                            aria-label="Delete client"
                                            title="Delete client"
                                            data-tooltip="Delete client">
                                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"></path>
                                                <path d="M8 6V4h8v2"></path>
                                                <path d="m19 6-1 14H6L5 6"></path>
                                                <path d="M10 11v6M14 11v6"></path>
                                            </svg>
                                        </button>

                                    </form>
                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <tr data-search-empty <?= $initialSearchIds !== null && $initialSearchIds === [] ? '' : 'hidden' ?>>
                        <td colspan="6" class="empty-state">No clients found.</td>
                    </tr>

                <?php else: ?>

                    <tr data-search-empty>
                        <td colspan="6" class="empty-state">
                            No clients found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>
<script src="assets/js/live-search.js?v=20261203-api-search" defer></script>
</body>
</html>
