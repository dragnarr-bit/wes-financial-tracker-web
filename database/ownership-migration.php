<?php
// Upgrade the original single-budget tables while retaining their records.
function ownershipTableExists(PDO $db, string $table): bool {
    $q = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $q->execute([$table]); return (bool)$q->fetchColumn();
}
function ownershipColumnExists(PDO $db, string $table, string $column): bool {
    $q = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $q->execute([$table, $column]); return (bool)$q->fetchColumn();
}
function ownershipPrimary(PDO $db, string $table): array {
    $q = $db->prepare("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'PRIMARY' ORDER BY SEQ_IN_INDEX");
    $q->execute([$table]); return $q->fetchAll(PDO::FETCH_COLUMN);
}
function ownershipConstraintExists(PDO $db, string $name): bool {
    $q = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?');
    $q->execute([$name]); return (bool)$q->fetchColumn();
}
function migrateBudgetOwnership(PDO $db): void {
    $done = $db->prepare('SELECT 1 FROM wb_migrations WHERE name = ?');
    $done->execute(['personal-budgets-v1']);
    if ($done->fetchColumn()) return;
    if (ownershipTableExists($db, 'wb_settings')) {
        $db->exec('UPDATE wb_budgets b JOIN wb_settings s ON s.id = 1 SET b.currency = s.currency, b.revision = s.revision, b.initialized = s.initialized WHERE b.id = 1');
    }
    // The old contribution relationship references a single goal ID.
    $old = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wb_contributions' AND REFERENCED_TABLE_NAME = 'wb_goals' GROUP BY CONSTRAINT_NAME HAVING COUNT(*) = 1")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($old as $name) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new RuntimeException('Unexpected constraint name.');
        $db->exec('ALTER TABLE wb_contributions DROP FOREIGN KEY `' . $name . '`');
    }
    $tables = ['wb_categories'=>'name', 'wb_transactions'=>'id', 'wb_bills'=>'id', 'wb_goals'=>'id', 'wb_contributions'=>'id'];
    foreach ($tables as $table => $key) {
        if (!ownershipColumnExists($db, $table, 'budget_id')) $db->exec("ALTER TABLE $table ADD COLUMN budget_id INT UNSIGNED NOT NULL DEFAULT 1 FIRST");
        if (ownershipPrimary($db, $table) !== ['budget_id', $key]) $db->exec("ALTER TABLE $table DROP PRIMARY KEY, ADD PRIMARY KEY (budget_id, $key)");
    }
    $links = ['wb_categories'=>'fk_wb_category_budget', 'wb_transactions'=>'fk_wb_transaction_budget', 'wb_bills'=>'fk_wb_bill_budget', 'wb_goals'=>'fk_wb_goal_budget'];
    foreach ($links as $table => $constraint) {
        if (!ownershipConstraintExists($db, $constraint)) $db->exec("ALTER TABLE $table ADD CONSTRAINT $constraint FOREIGN KEY (budget_id) REFERENCES wb_budgets(id)");
    }
    if (!ownershipConstraintExists($db, 'fk_wb_contribution_goal')) $db->exec('ALTER TABLE wb_contributions ADD CONSTRAINT fk_wb_contribution_goal FOREIGN KEY (budget_id, goal_id) REFERENCES wb_goals(budget_id, id) ON DELETE CASCADE');
    $db->prepare('INSERT INTO wb_migrations (name) VALUES (?)')->execute(['personal-budgets-v1']);
}

function migrateUserEmail(PDO $db): void {
    if (!ownershipColumnExists($db, 'wb_users', 'email')) {
        $db->exec('ALTER TABLE wb_users ADD COLUMN email VARCHAR(254) NULL AFTER display_name');
    }
}

function migrateUserLogin(PDO $db): void {
    if (!ownershipColumnExists($db, 'wb_users', 'password')) {
        $db->exec("ALTER TABLE wb_users ADD COLUMN password VARCHAR(255) NOT NULL DEFAULT ''");
    }
    if (!ownershipColumnExists($db, 'wb_users', 'first_name')) {
        $db->exec("ALTER TABLE wb_users ADD COLUMN first_name VARCHAR(100) NOT NULL DEFAULT '' AFTER display_name, ADD COLUMN last_name VARCHAR(100) NOT NULL DEFAULT '' AFTER first_name");
        // Backfill from the existing display name: first word / the rest.
        $db->exec("UPDATE wb_users SET first_name = SUBSTRING_INDEX(TRIM(display_name), ' ', 1), last_name = TRIM(SUBSTRING(TRIM(display_name), CHAR_LENGTH(SUBSTRING_INDEX(TRIM(display_name), ' ', 1)) + 1))");
    }
    $q = $db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'wb_users' AND INDEX_NAME = 'uq_wb_users_email'");
    if (!(int)$q->fetchColumn()) {
        $db->exec('ALTER TABLE wb_users ADD UNIQUE KEY uq_wb_users_email (email)');
    }
}


function migrateBudgetDisplayCurrency(PDO $db): void {
    if (!ownershipColumnExists($db, 'wb_budgets', 'display_currency')) {
        $db->exec('ALTER TABLE wb_budgets ADD COLUMN display_currency VARCHAR(3) NULL DEFAULT NULL AFTER currency');
    }
}
