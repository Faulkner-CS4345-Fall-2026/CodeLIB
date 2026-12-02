<?php
/**
 * CodeLIB - members-only guard.
 *
 * Put this at the very top of any page that needs a signed-in account, before any
 * HTML is sent:
 *
 *     require __DIR__ . '/../includes/auth-guard.php';
 *     // from here on $currentUser is the signed-in account: ['id' => ..., 'name' => ...]
 *
 * A signed-out visitor is redirected to /account/sign-in.php and the page stops
 * running right there.
 */

declare(strict_types=1);

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/auth.php';

start_app();
$currentUser = require_login();
