<?php
/**
 * CodeLIB - sign-in with Auth0.
 *
 * The Auth0 PHP SDK (installed by Composer into the private app folder) does the
 * heavy lifting: Universal Login, the code exchange, and the encrypted session
 * cookie. This file wraps it so the pages only need a few simple functions:
 *
 *   auth_session()        who is signed in? ['id' => ..., 'name' => ...] or null
 *   require_login()       members-only pages: redirect to the sign-in page and stop
 *   safe_return_path()    where to send the visitor after signing in (never off-site)
 *
 * Secrets (client secret, cookie secret) are read from config.php in the private
 * app folder, never from this folder and never from GitHub.
 */

declare(strict_types=1);

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/layout.php';

/** Is config.php filled in and are the Composer packages installed? (Nothing is logged.) */
function auth_is_configured(): bool
{
    static $configured = null;
    if ($configured !== null) {
        return $configured;
    }
    try {
        app_config();
        $configured = is_file(app_dir() . '/vendor/autoload.php');
    } catch (Throwable $error) {
        $configured = false;
    }
    return $configured;
}

/** The Auth0 SDK object, created once per request. Throws if sign-in is not set up. */
function auth0_client(): \Auth0\SDK\Auth0
{
    static $client = null;
    if ($client !== null) {
        return $client;
    }

    $config = app_config();
    $autoload = app_dir() . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Composer packages are missing: vendor/autoload.php was not found in the private app folder.');
    }
    require_once $autoload;

    $auth0 = $config['auth0'];
    $configuration = new \Auth0\SDK\Configuration\SdkConfiguration(
        domain: $auth0['domain'],
        clientId: $auth0['client_id'],
        clientSecret: $auth0['client_secret'],
        cookieSecret: $auth0['cookie_secret'],
        redirectUri: site_url('/account/callback.php'),
        cookieExpires: 86400,                                  // stay signed in for up to a day
        cookieSecure: str_starts_with($config['base_url'], 'https://'),
        cookieSameSite: 'lax',
        persistRefreshToken: false                             // not needed, keeps the cookie small
    );

    $client = new \Auth0\SDK\Auth0($configuration);
    return $client;
}

/** Show a friendly "sign-in is unavailable" page and stop. The real reason goes to the server log. */
function auth_unavailable(string $reason = ''): void
{
    if ($reason !== '') {
        error_log('CodeLIB auth unavailable: ' . $reason);
    }
    http_response_code(503);
    page_start('Sign-in unavailable');
    ?>
    <main id="main-content" tabindex="-1" class="container section form-page">
        <section class="card" aria-labelledby="unavailable-title">
            <h1 id="unavailable-title">Sign-in is unavailable</h1>
            <p>We couldn't reach the sign-in service. Please try again in a few minutes.</p>
            <a class="btn btn-secondary" href="/index.php">Back to the home page</a>
        </section>
    </main>
<?php
    page_end();
    exit;
}

/**
 * A short, public name for the account. Never an email address: if the provider
 * gives an email as the name, a neutral name is used instead.
 */
function user_display_name(array $profile): string
{
    foreach (['name', 'nickname'] as $key) {
        $value = $profile[$key] ?? null;
        if (!is_string($value)) {
            continue;
        }
        $value = trim((string) preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $value));
        if ($value !== '' && !str_contains($value, '@')) {
            return excerpt($value, 60);
        }
    }
    return 'CodeLIB member';
}

/**
 * The signed-in account, or null for a signed-out visitor.
 *
 * 'id' is a 32-character id made from Auth0's user id (the same person always
 * gets the same id, and it cannot be turned back into the Auth0 id).
 */
function auth_session(): ?array
{
    static $resolved = false;
    static $session = null;
    if ($resolved) {
        return $session;
    }
    $resolved = true;

    if (!auth_is_configured()) {
        return null;
    }

    try {
        $credentials = auth0_client()->getCredentials();
    } catch (Throwable $error) {
        error_log('CodeLIB auth: could not read the session: ' . $error->getMessage());
        return null;
    }

    if (!is_object($credentials) || ($credentials->accessTokenExpired ?? null) === true) {
        return null;
    }
    $profile = $credentials->user ?? null;
    $sub = is_array($profile) ? ($profile['sub'] ?? null) : null;
    if (!is_string($sub) || $sub === '') {
        return null;
    }

    $session = [
        'id'   => substr(hash('sha256', $sub), 0, 32),
        'name' => user_display_name($profile),
    ];
    return $session;
}

/**
 * Only allow sending a visitor back to our own members/search pages after sign-in.
 * Anything else (another site, odd characters, a missing value) becomes the default.
 */
function safe_return_path(mixed $raw): string
{
    $default = '/my-entries/my-entries.php';
    if (!is_string($raw) || $raw === '' || strlen($raw) > 300) {
        return $default;
    }
    if ($raw[0] !== '/' || (isset($raw[1]) && ($raw[1] === '/' || $raw[1] === '\\'))) {
        return $default;
    }
    if (preg_match('/[\x00-\x1f\x7f\\\\]/', $raw) === 1) {
        return $default;
    }
    $path = parse_url($raw, PHP_URL_PATH);
    if (!is_string($path)) {
        return $default;
    }
    foreach (RETURN_PATHS as $prefix) {
        if (str_starts_with($path, $prefix)) {
            return $raw;
        }
    }
    return $default;
}

/**
 * The members-only check. Signed in: returns the account.
 * Signed out: sends the visitor to the public sign-in page and STOPS the request,
 * so nothing after this line (and no HTML) is ever produced for them.
 */
function require_login(): array
{
    $user = auth_session();
    if ($user !== null) {
        return $user;
    }

    if (!auth_is_configured()) {
        auth_unavailable('Sign-in is not configured (config.php or vendor/ is missing).');
    }

    $here = (string) ($_SERVER['REQUEST_URI'] ?? '');
    redirect('/account/sign-in.php?returnTo=' . rawurlencode(safe_return_path($here)));
    exit; // redirect() already exits; this keeps the "stop here" obvious
}
