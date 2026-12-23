<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__ . '/database/budget.php';
require_once __DIR__ . '/auth.php';
function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
try {
    // Require a signed-in user for all budget reads and writes.
    $user = wesCurrentUser();
    if (!$user) respond(401, ['error'=>'Please sign in.']);

    $db = budgetConnection();
    $budgetId = budgetIdForUser($db, (int)$user['id']);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') respond(200, budgetRead($db, $budgetId));
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') respond(405, ['error'=>'Method not allowed.']);
    $body = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($body) || !isset($body['state'], $body['revision']) || !is_array($body['state']) || !is_int($body['revision'])) respond(422, ['error'=>'Invalid budget.']);
    respond(200, ['revision'=>budgetWrite($db, $body['state'], $body['revision'], $budgetId)]);
} catch (DomainException $e) {
    respond(409, ['error'=>'The database changed in another window.']);
} catch (InvalidArgumentException | JsonException $e) {
    respond(422, ['error'=>'The budget contains invalid data.']);
} catch (Throwable $e) {
    respond(503, ['error'=>'Database unavailable. Run setup.php after starting MySQL.']);
}
