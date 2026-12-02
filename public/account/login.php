<?php
/**
 * Starts the sign-in: sends the visitor to Auth0's Universal Login.
 * Auth0 sends them back to callback.php when they are done.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_app();

$returnTo = safe_return_path($_GET['returnTo'] ?? null);

if (auth_session() !== null) {
    redirect($returnTo);
}

try {
    $auth0 = auth0_client();

    // Remember where to go afterwards (only a checked, on-site path is ever stored).
    $_SESSION['return_to'] = $returnTo;

    // Clear any half-finished earlier attempt, otherwise Auth0 can report "invalid state".
    $auth0->clear();

    redirect($auth0->login(site_url('/account/callback.php')));
} catch (Throwable $error) {
    auth_unavailable($error->getMessage());
}
