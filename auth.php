<?php
// Shared session + auth helpers for Wes.
require_once __DIR__ . '/database/connection.php';

function wesStartSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Returns the logged-in user row, or null (and clears a stale session).
function wesCurrentUser(): ?array {
    wesStartSession();
    if (empty($_SESSION['user_id'])) return null;
    $pdo  = budgetConnection();
    $stmt = $pdo->prepare('SELECT id, display_name, first_name, last_name, email FROM wb_users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_unset();
        session_destroy();
        return null;
    }
    return $user;
}
