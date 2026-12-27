<?php
require_once __DIR__ . '/connection.php';

function budgetRows(PDO $db, string $sql, array $params = []): array {
    $query = $db->prepare($sql); $query->execute($params); return $query->fetchAll();
}
function budgetRead(PDO $db, int $budgetId = 1): array {
    $db->beginTransaction();
    try {
        $settings = budgetRows($db, 'SELECT currency, display_currency, revision, initialized FROM wb_budgets WHERE id = ?', [$budgetId])[0] ?? false;
        if (!$settings) throw new RuntimeException('Database is not initialized.');
        if (!$settings['initialized']) {
            $db->commit();
            return ['revision' => (int)$settings['revision'], 'state' => null];
        }
        $categories = array_map(fn($r) => ['name'=>$r['name'], 'icon'=>$r['icon'], 'budget'=>(float)$r['budget']],
            budgetRows($db, 'SELECT name, icon, budget FROM wb_categories WHERE budget_id = ? ORDER BY sort_order, name', [$budgetId]));
        $transactions = array_map(function($r) {
            $t = ['id'=>$r['id'], 'type'=>$r['kind'], 'category'=>$r['category'], 'description'=>$r['description'], 'amount'=>(float)$r['amount'], 'date'=>$r['entry_date']];
            if ($r['created_ms'] !== null) $t['created'] = (int)$r['created_ms'];
            if ($r['recurring_id'] !== null) $t['recurringId'] = $r['recurring_id'];
            if ($r['recurring_month'] !== null) $t['recurringMonth'] = $r['recurring_month'];
            return $t;
        }, budgetRows($db, 'SELECT * FROM wb_transactions WHERE budget_id = ? ORDER BY entry_date, created_ms, id', [$budgetId]));
        $bills = array_map(fn($r) => ['id'=>$r['id'], 'name'=>$r['name'], 'amount'=>(float)$r['amount'], 'category'=>$r['category'], 'day'=>(int)$r['due_day']],
            budgetRows($db, 'SELECT * FROM wb_bills WHERE budget_id = ? ORDER BY name, id', [$budgetId]));
        $goals = array_map(fn($r) => ['id'=>$r['id'], 'name'=>$r['name'], 'target'=>(float)$r['target'], 'saved'=>(float)$r['saved'], 'contributions'=>[]],
            budgetRows($db, 'SELECT * FROM wb_goals WHERE budget_id = ? ORDER BY name, id', [$budgetId]));
        $goalIndex = [];
        foreach ($goals as $i => $g) $goalIndex[$g['id']] = $i;
        foreach (budgetRows($db, 'SELECT * FROM wb_contributions WHERE budget_id = ? ORDER BY entry_date, created_ms, id', [$budgetId]) as $r) {
            if (!isset($goalIndex[$r['goal_id']])) continue;
            $c = ['id'=>$r['id'], 'amount'=>(float)$r['amount'], 'date'=>$r['entry_date']];
            if ($r['created_ms'] !== null) $c['created'] = (int)$r['created_ms'];
            $goals[$goalIndex[$r['goal_id']]]['contributions'][] = $c;
        }
        $db->commit();
        return ['revision'=>(int)$settings['revision'], 'state'=>['currency'=>$settings['currency'], 'displayCurrency'=>$settings['display_currency'], 'categories'=>$categories, 'transactions'=>$transactions, 'recurringBills'=>$bills, 'savingsGoals'=>$goals]];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
function budgetText($value, int $limit, bool $required = false): string {
    if (!is_string($value) && !is_numeric($value)) $value = '';
    $value = (string)$value;
    if (($required && trim($value) === '') || strlen($value) > $limit * 4) throw new InvalidArgumentException('Invalid text field.');
    return $value;
}
function budgetAmount($value): float {
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value >= 100000000000000) throw new InvalidArgumentException('Invalid amount.');
    return (float)$value;
}
function budgetDate($value): string {
    $value = (string)$value;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || substr($value, 0, 4) < '1000') throw new InvalidArgumentException('Invalid date.');
    return $value;
}
function budgetId($value): string {
    if ($value === null || $value === '') return bin2hex(random_bytes(16));
    return budgetText($value, 128, true);
}
function budgetCreated($value): ?int {
    return is_numeric($value) && (float)$value > 0 && (float)$value < PHP_INT_MAX ? (int)$value : null;
}
function budgetWrite(PDO $db, array $state, int $revision, int $budgetId = 1): int {
    if (!isset($state['categories'], $state['transactions']) || !is_array($state['categories']) || !is_array($state['transactions'])) throw new InvalidArgumentException('Invalid budget.');
    $currency = $state['currency'] ?? 'AED';
    if (!in_array($currency, ['AED', 'PHP'], true)) throw new InvalidArgumentException('Invalid currency.');
    $displayCurrency = $state['displayCurrency'] ?? $currency;
    if (!in_array($displayCurrency, ['AED', 'PHP'], true)) throw new InvalidArgumentException('Invalid display currency.');
    $db->beginTransaction();
    try {
        $current = budgetRows($db, 'SELECT revision FROM wb_budgets WHERE id = ? FOR UPDATE', [$budgetId])[0] ?? false;
        if (!$current || (int)$current['revision'] !== $revision) throw new DomainException('The database changed in another window.');
        foreach (['wb_contributions','wb_goals','wb_bills','wb_transactions','wb_categories'] as $table) $db->prepare('DELETE FROM ' . $table . ' WHERE budget_id = ?')->execute([$budgetId]);
        $category = $db->prepare('INSERT INTO wb_categories (budget_id, name, icon, budget, sort_order) VALUES (?, ?, ?, ?, ?)');
        foreach (array_values($state['categories']) as $i => $c) $category->execute([$budgetId, budgetText($c['name'] ?? '', 255, true), budgetText($c['icon'] ?? '', 32), budgetAmount($c['budget'] ?? 0), $i]);
        $tx = $db->prepare('INSERT INTO wb_transactions (budget_id, id, kind, category, description, amount, entry_date, created_ms, recurring_id, recurring_month) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($state['transactions'] as $t) {
            $kind = $t['type'] ?? '';
            if (!in_array($kind, ['income','expense'], true)) throw new InvalidArgumentException('Invalid transaction type.');
            $month = $t['recurringMonth'] ?? null;
            if ($month !== null && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$month)) throw new InvalidArgumentException('Invalid recurring month.');
            $tx->execute([$budgetId, budgetId($t['id'] ?? null), $kind, budgetText($t['category'] ?? '', 255), budgetText($t['description'] ?? '', 255), budgetAmount($t['amount'] ?? 0), budgetDate($t['date'] ?? ''), budgetCreated($t['created'] ?? null), isset($t['recurringId']) ? budgetId($t['recurringId']) : null, $month]);
        }
        $bill = $db->prepare('INSERT INTO wb_bills (budget_id, id, name, amount, category, due_day) VALUES (?, ?, ?, ?, ?, ?)');
        foreach (($state['recurringBills'] ?? []) as $b) {
            $day = (int)($b['day'] ?? 1);
            if ($day < 1 || $day > 31) throw new InvalidArgumentException('Invalid bill day.');
            $bill->execute([$budgetId, budgetId($b['id'] ?? null), budgetText($b['name'] ?? '', 255, true), budgetAmount($b['amount'] ?? 0), budgetText($b['category'] ?? '', 255), $day]);
        }
        $goal = $db->prepare('INSERT INTO wb_goals (budget_id, id, name, target, saved) VALUES (?, ?, ?, ?, ?)');
        $contribution = $db->prepare('INSERT INTO wb_contributions (budget_id, id, goal_id, amount, entry_date, created_ms) VALUES (?, ?, ?, ?, ?, ?)');
        foreach (($state['savingsGoals'] ?? []) as $g) {
            $id = budgetId($g['id'] ?? null);
            $goal->execute([$budgetId, $id, budgetText($g['name'] ?? '', 255, true), budgetAmount($g['target'] ?? 0), budgetAmount($g['saved'] ?? 0)]);
            foreach (($g['contributions'] ?? []) as $c) $contribution->execute([$budgetId, budgetId($c['id'] ?? null), $id, budgetAmount($c['amount'] ?? 0), budgetDate($c['date'] ?? ''), budgetCreated($c['created'] ?? null)]);
        }
        $next = $revision + 1;
        $db->prepare('UPDATE wb_budgets SET currency = ?, display_currency = ?, revision = ?, initialized = 1 WHERE id = ?')->execute([$currency, $displayCurrency, $next, $budgetId]);
        $db->commit();
        return $next;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

// Find the signed-in user's budget, creating an empty one on first use.
function budgetIdForUser(PDO $db, int $userId): int {
    $row = budgetRows($db, 'SELECT id FROM wb_budgets WHERE user_id = ? ORDER BY id LIMIT 1', [$userId])[0] ?? false;
    if ($row) return (int)$row['id'];
    $db->prepare('INSERT INTO wb_budgets (user_id, name, currency, revision, initialized) VALUES (?, ?, ?, 0, 0)')
       ->execute([$userId, 'Personal budget', 'AED']);
    return (int)$db->lastInsertId();
}
