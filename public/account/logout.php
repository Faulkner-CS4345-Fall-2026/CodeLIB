<?php
/**
 * Sign out: ends the site session, clears the sign-in cookie, signs the visitor out
 * of Auth0, and returns them to the public home page.
 * The home page address must be listed under "Allowed Logout URLs" in Auth0.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_app();

$next = '/index.html';
if (auth_is_configured()) {
    try {
        // Clears the SDK's session cookie and returns Auth0's logout address,
        // which sends the visitor on to the home page.
        $next = auth0_client()->logout(site_url('/'));
    } catch (Throwable $error) {
        error_log('CodeLIB auth: logout failed: ' . $error->getMessage());
    }
}

destroy_site_session();
redirect($next);
