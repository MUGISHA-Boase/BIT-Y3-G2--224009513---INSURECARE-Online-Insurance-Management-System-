<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database update required | InsureCare</title>
    <style>
        :root { color-scheme: light; font-family: "Segoe UI", Arial, sans-serif; color: #173c33; background: #f3f7f4; }
        body { min-height: 100vh; display: grid; place-items: center; margin: 0; padding: 24px; box-sizing: border-box; }
        main { width: min(100%, 620px); padding: 32px; border: 1px solid #dce8e1; border-radius: 16px; background: #fff; box-shadow: 0 16px 40px rgb(18 59 50 / 9%); }
        h1 { margin: 0 0 12px; font-size: 24px; }
        p { color: #526a60; line-height: 1.65; }
        .schema-list { padding: 14px 18px; border-radius: 10px; background: #f3f7f4; color: #34594f; line-height: 1.8; }
        button { min-height: 42px; padding: 9px 16px; border: 1px solid #d5e4dc; border-radius: 7px; color: #34594f; background: #fff; font: inherit; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
<main>
    <h1>Database update required</h1>
    <p>
        InsureCare cannot load the portal because its database is missing updates required by this version.
        No database records were changed. Please contact the system administrator.
    </p>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <p>Missing database requirements:</p>
        <ul class="schema-list">
            <?php foreach ($missingSchemaRequirements as $requirement): ?>
                <li><code><?= htmlspecialchars($requirement, ENT_QUOTES, 'UTF-8') ?></code></li>
            <?php endforeach; ?>
        </ul>
        <p>Back up the existing database, then apply only the needed upgrade scripts in the order documented in <code>README.md</code>.</p>
        <p>Do not import <code>schema.sql</code> into an existing database.</p>
    <?php endif; ?>
    <form action="logout.php" method="POST">
        <?= csrfField() ?>
        <button type="submit">Log out</button>
    </form>
</main>
</body>
</html>
