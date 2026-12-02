<?php
/**
 * Auth0 sends the visitor back here after they sign in.
 *
 * This exchanges the one-time code for the visitor's identity, which the SDK
 * stores in its encrypted session cookie, then sends them on to where they were going.
 * This exact address must be listed under "Allowed Callback URLs" in Auth0.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_app();

// The visitor cancelled, or Auth0 reported a problem. Don't repeat Auth0's text back to them.
if (isset($_GET['error'])) {
    flash('error', 'Sign-in was cancelled or did not complete. Please try again.');
    redirect('/account/sign-in.php');
}

try {
    $auth0 = auth0_client();
    if ($auth0->getExchangeParameters() !== null) {
        $auth0->exchange(site_url('/account/callback.php'));
    }
} catch (Throwable $error) {
    error_log('CodeLIB auth: callback failed: ' . $error->getMessage());
    flash('error', 'We could not finish signing you in. Please try again.');
    redirect('/account/sign-in.php');
}

$user = auth_session();
if ($user === null) {
    flash('error', 'We could not finish signing you in. Please try again.');
    redirect('/account/sign-in.php');
}

// Remember the name shown next to this account's snippets, and start a fresh site session.
save_profile($user['id'], $user['name']);
session_regenerate_id(true);

$returnTo = safe_return_path($_SESSION['return_to'] ?? null);
unset($_SESSION['return_to']);
flash('success', 'You are signed in as ' . $user['name'] . '.');
redirect($returnTo);
