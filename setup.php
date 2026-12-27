<?php
require __DIR__ . '/database/connection.php';
$message = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $config = require __DIR__ . '/database/config.php';
        $server = budgetConnection(false);
        $server->exec('CREATE DATABASE IF NOT EXISTS `' . $config['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $db = budgetConnection();
        $schema = file_get_contents(__DIR__ . '/database/schema.sql');
        foreach (explode(';', $schema) as $statement) {
            if (trim($statement) !== '') $db->exec($statement);
        }
        require_once __DIR__ . '/database/ownership-migration.php';
        migrateBudgetOwnership($db);
        migrateBudgetDisplayCurrency($db);
        migrateUserEmail($db);
        migrateUserLogin($db);
        $success = true;
        $message = 'Database ready. Open Wes to start saving.';
    } catch (Throwable $e) {
        $message = 'Setup could not connect to MySQL. Check that MySQL is running and review database/config.php.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Wes database setup</title><link rel="stylesheet" href="css/styles.css"></head>
<body><main class="app"><section class="panel quick"><h1>Wes database setup</h1><p>Start MySQL in XAMPP, then create the Wes tables using the settings in <code>database/config.php</code>.</p>
<?php if ($message): ?><p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post"><button class="add" type="submit">Set up database</button></form><p><a href="index.php">Open Wes</a></p></section></main></body></html>


