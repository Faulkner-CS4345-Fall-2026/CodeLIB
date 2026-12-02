<?php
/**
 * Tiny JSON endpoint used by the site header (js/script.js) to show "Sign in" or
 * "Sign out". It only reports whether this browser is signed in and the display name.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$user = auth_session();

echo json_encode(
    ['signedIn' => $user !== null, 'name' => $user['name'] ?? null],
    JSON_UNESCAPED_UNICODE
);
