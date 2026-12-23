<?php
require_once __DIR__ . '/auth.php';

// Check the session BEFORE sending any of the app.
try {
    $user = wesCurrentUser();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $user = null;
}

if (!$user) {
    header('Location: login.php');
    exit;
}

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=utf-8');
$page = file_get_contents(__DIR__ . '/index.html');
$boot = '<script>window.WES_USER=' . json_encode(
    ['id' => (int)$user['id'], 'name' => $user['display_name'], 'firstName' => $user['first_name'], 'lastName' => $user['last_name']],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) . ';</script>';
echo str_replace('</head>', $boot . '</head>', $page);
