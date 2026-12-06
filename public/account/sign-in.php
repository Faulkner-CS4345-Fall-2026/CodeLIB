<?php
/**
 * Public sign-in page.
 *
 * The "Sign in" button goes to login.php, which sends the visitor to Auth0's
 * Universal Login (where they can continue with Google). Anyone can open this page.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_app();

$returnTo = safe_return_path($_GET['returnTo'] ?? null);

// Already signed in? Nothing to do here.
if (auth_session() !== null) {
    redirect($returnTo);
}

$flash      = take_flash();
$configured = auth_is_configured();
$cameFromProtectedPage = isset($_GET['returnTo']);
$loginUrl   = '/account/login.php?returnTo=' . rawurlencode($returnTo);

page_start('Sign in', 'Sign in to CodeLIB to save and manage your own code snippets.');
?>
    <main id="main-content" tabindex="-1" class="container section form-page">
        <section class="card sign-in-card" aria-labelledby="sign-in-title">
            <img class="sign-in-logo" src="/assets/CodeLIBImage.svg" alt="" width="72" height="72">
            <h1 id="sign-in-title">Sign in to Code<span class="hero-accent">{LIB}</span></h1>

            <?php render_flash($flash); ?>

            <?php if ($cameFromProtectedPage): ?>
                <p>Please sign in to continue to your entries.</p>
            <?php else: ?>
                <p>Sign in to save your own snippets and manage them in My Entries.</p>
            <?php endif; ?>

<?php if ($configured): ?>
            <p class="sign-in-action">
                <a class="btn btn-primary btn-lg" href="<?= e($loginUrl) ?>">Sign in</a>
            </p>
            <p class="field-hint">You'll continue on Auth0's secure sign-in page, where you can use your Google account. CodeLIB never sees your Google password.</p>
<?php else: ?>
            <div class="alert alert-error" role="alert">Sign-in isn't set up on this server yet, so you can't sign in right now.</div>
<?php endif; ?>

            <ul class="sign-in-notes">
                <li>Searching and reading snippets never needs an account.</li>
                <li>Only you can edit or delete your own entries.</li>
                <li>Your name appears next to snippets you create, and they can be found by everyone in Search.</li>
            </ul>

            <p class="sign-in-browse"><a href="/search/search.php">Browse snippets without signing in</a></p>
        </section>
    </main>
<?php page_end(); ?>
